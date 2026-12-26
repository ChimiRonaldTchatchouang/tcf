<?php

namespace App\Support;

use App\Models\StudyPlan;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Programme de l'apprenant dans son agenda : liens « Ajouter à Google Agenda » (un clic) et fichier .ics
 * (Apple, Outlook, et Google par import). Heures en UTC dans le fichier, fuseau de l'apprenant dans les liens.
 */
class Calendar
{
    /**
     * Événements du plan : séance quotidienne récurrente jusqu'à la veille de l'examen, examens blancs, jour J.
     *
     * @return list<array{key: string, title: string, details: string, start: CarbonImmutable, minutes: int, all_day: bool, until: ?CarbonImmutable}>
     */
    public static function events(User $user, StudyPlan $plan): array
    {
        $tz = $user->timezone ?: 'Africa/Douala';
        $locale = $user->locale;
        [$h, $m] = array_map('intval', explode(':', $user->study_time ?: '19:00'));
        $now = CarbonImmutable::now($tz);
        $first = $now->setTime($h, $m);
        if ($first->lessThanOrEqualTo($now)) {
            $first = $first->addDay();
        }
        $exam = CarbonImmutable::parse($plan->exam_date->toDateString(), $tz);
        $app = rtrim((string) config('app.url'), '/').'/app/';

        $events = [];
        if ($first->lessThan($exam)) {
            $events[] = [
                'key' => 'daily',
                'title' => __('mail.calendar.daily_title', ['minutes' => $user->minutes_per_day], $locale),
                'details' => __('mail.calendar.daily_details', ['url' => $app], $locale),
                'start' => $first,
                'minutes' => $user->minutes_per_day,
                'all_day' => false,
                'until' => $exam->subDay()->setTime(23, 59),
            ];
        }
        foreach ($plan->mockExams() as $mock) {
            $start = CarbonImmutable::parse($mock['due_on'], $tz)->setTime($h, $m);
            if ($start->lessThanOrEqualTo($now)) {
                continue;
            }
            $events[] = [
                'key' => 'mock-'.$mock['skill'].'-'.$mock['session'],
                'title' => __('mail.calendar.mock_title', ['skill' => __('mail.skills.'.$mock['skill'], [], $locale)], $locale),
                'details' => __('mail.calendar.mock_details', ['url' => $app], $locale),
                'start' => $start,
                'minutes' => ['co' => 35, 'ce' => 60, 'ee' => 60, 'eo' => 12][$mock['skill']] ?? 60, // durées officielles
                'all_day' => false,
                'until' => null,
            ];
        }
        $events[] = [
            'key' => 'exam',
            'title' => __('mail.calendar.exam_title', ['exam' => 'TCF Canada'], $locale),
            'details' => __('mail.calendar.exam_details', [], $locale),
            'start' => $exam,
            'minutes' => 0,
            'all_day' => true,
            'until' => null,
        ];

        return $events;
    }

    /** Lien « Ajouter à Google Agenda » pour un événement. @param  array<string, mixed>  $event */
    public static function googleUrl(array $event, string $tz): string
    {
        $start = $event['start'];
        $dates = $event['all_day']
            ? $start->format('Ymd').'/'.$start->addDay()->format('Ymd')
            : $start->format('Ymd\THis').'/'.$start->addMinutes($event['minutes'])->format('Ymd\THis');

        $params = [
            'action' => 'TEMPLATE',
            'text' => $event['title'],
            'dates' => $dates,
            'details' => $event['details'],
            'ctz' => $tz,
        ];
        if ($event['until']) {
            $params['recur'] = 'RRULE:FREQ=DAILY;UNTIL='.$event['until']->utc()->format('Ymd\THis\Z');
        }

        return 'https://calendar.google.com/calendar/render?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /** Fichier iCalendar (RFC 5545) avec tous les événements du plan. @param  list<array<string, mixed>>  $events */
    public static function ics(User $user, array $events): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'tcfacile.com';
        $stamp = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Trust Learning//Programme//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];

        foreach ($events as $e) {
            $lines[] = 'BEGIN:VEVENT';
            // UID stable : réimporter le fichier met à jour les événements au lieu de les dupliquer.
            $lines[] = 'UID:'.$e['key'].'-u'.$user->id.'@'.$host;
            $lines[] = 'DTSTAMP:'.$stamp;
            if ($e['all_day']) {
                $lines[] = 'DTSTART;VALUE=DATE:'.$e['start']->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:'.$e['start']->addDay()->format('Ymd');
            } else {
                $lines[] = 'DTSTART:'.$e['start']->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTEND:'.$e['start']->addMinutes($e['minutes'])->utc()->format('Ymd\THis\Z');
            }
            if ($e['until']) {
                $lines[] = 'RRULE:FREQ=DAILY;UNTIL='.$e['until']->utc()->format('Ymd\THis\Z');
            }
            $lines[] = 'SUMMARY:'.self::escape($e['title']);
            $lines[] = 'DESCRIPTION:'.self::escape($e['details']);
            if (! $e['all_day']) {
                $lines = [...$lines, 'BEGIN:VALARM', 'ACTION:DISPLAY', 'TRIGGER:-PT10M', 'DESCRIPTION:'.self::escape($e['title']), 'END:VALARM'];
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\\,', '\\n'], $text);
    }

    /** Lignes de 75 octets au plus (RFC 5545 §3.1), sans couper un caractère UTF-8. */
    private static function fold(string $line): string
    {
        $out = '';
        $current = '';
        foreach (mb_str_split($line) as $char) {
            if (strlen($current) + strlen($char) > 74) {
                $out .= $current."\r\n ";
                $current = '';
            }
            $current .= $char;
        }

        return $out.$current;
    }
}
