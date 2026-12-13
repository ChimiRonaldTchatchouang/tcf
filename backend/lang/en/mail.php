<?php

return [
    'skills' => ['co' => 'listening', 'ce' => 'reading', 'ee' => 'writing', 'eo' => 'speaking'],
    'phases' => [
        'foundations' => 'the basics',
        'consolidation' => 'consolidation',
        'simulation' => 'mock exams',
        'final' => 'the final stretch',
    ],
    'footer' => 'You get this email because you are preparing the TCF Canada with Cap7.',
    'unsubscribe' => 'Stop these emails',
    'open_app' => 'Open Cap7',
    'hello' => 'Hello :name,',
    'tip_title' => 'Tip of the day',

    'otp' => [
        'subject' => 'Your Cap7 code: :code',
        'intro' => 'Here is your code to create your Cap7 account:',
        'intro_admin' => 'Here is your code to open the Cap7 admin area:',
        'expires' => 'It expires in 10 minutes. Never share it.',
        'ignore' => 'If you did not ask for it, just ignore this email.',
    ],

    'plan' => [
        'subject_welcome' => 'Your plan until :date',
        'subject_updated' => 'Your plan has been recalculated',
        'intro_welcome' => 'Welcome to Cap7. Here is your plan to reach NCLC :target on :date.',
        'intro_updated' => 'You changed your goal or date: here is your new plan to reach NCLC :target on :date.',
        'scores' => 'Your estimated NCLC from the diagnostic',
        'below4' => 'below 4',
        'unknown' => 'to be measured',
        'ee_pending' => 'Your diagnostic text will be corrected soon: you will get your mark by email.',
        'unrealistic' => 'Your goal is ambitious for the time left. Aim for NCLC :suggested first, then go higher.',
        'weeks' => ':count weeks, :minutes minutes a day.',
        'week_line' => 'Week :n (from :date): :phase, :skills',
        'mock_line' => ':skill mock exam on :date',
        'calendar_title' => 'Put your plan in your calendar',
        'calendar_text' => 'One click: Google Calendar will remind you of every session.',
        'calendar_daily' => 'Add my daily sessions',
        'calendar_exam' => 'Add the exam day',
        'calendar_ics' => 'Other calendar (Apple, Outlook): open the programme-cap7.ics file attached to this email.',
    ],

    'daily' => [
        'subject' => 'Today’s session: :skills',
        'intro' => 'Today, :minutes minutes of :skills (week :week, :phase).',
        'days_left' => '{1} :count day left before your exam.|[2,*] :count days left before your exam.',
        'next_mock' => 'Next mock exam: :skill on :date.',
        'cta' => 'Start my session',
    ],

    'reminder' => [
        'subject_2' => ':name, your session is waiting',
        'subject_5' => 'Still heading for NCLC :target?',
        'intro_2' => 'You have not practised for 2 days. Even 10 minutes today keeps your progress.',
        'intro_5' => 'It has been 5 days. Your exam is in :days days: restart with a short session, your plan adapts.',
        'cta' => 'Restart now',
    ],

    'score' => [
        'subject' => ':skill mock exam: estimated NCLC :nclc',
        'intro' => 'Here is your mark for the :skill mock exam.',
        'score' => 'Score',
        'nclc' => 'Estimated NCLC',
        'reached' => 'NCLC :target goal reached in this skill. Confirm it at the next mock exam.',
        'gap' => '{1} You are :count level away from NCLC :target.|[2,*] You are :count levels away from NCLC :target.',
        'below' => 'You are still below NCLC 4: your plan focuses on the basics of this skill.',
        'correct' => ':correct right answers out of :total',
        'cta' => 'Review my answers',
        'disclaimer' => 'Cap7 estimate on an approximate scale: only the real TCF Canada gives an official score.',
    ],

    'ee' => [
        'subject' => 'Your writing has been marked: :score/20',
        'intro' => 'Your writing has been marked.',
        'intro_task' => 'Your writing (task :task) has been marked.',
        'steps' => 'To improve',
        'cta' => 'See the detailed feedback',
        'empty' => 'Your text was empty: write at least the required number of words to get a mark.',
        'disclaimer' => 'Automatic AI marking on the TCF Canada grid: only the real test gives an official mark.',
    ],

    'eo' => [
        'subject' => 'Your speaking has been marked: :score/20',
        'intro' => 'Your speaking has been marked.',
        'intro_task' => 'Your speaking (task :task) has been marked.',
        'empty' => 'We heard nothing: check your microphone and speak for the whole time.',
        'disclaimer' => 'Automatic AI marking from the transcript of your voice: only the real test gives an official mark.',
    ],

    'calendar' => [
        'daily_title' => 'Cap7: TCF session (:minutes min)',
        'daily_details' => 'Your daily session on Cap7: :url',
        'mock_title' => 'Cap7: :skill mock exam',
        'mock_details' => 'Real conditions: official timer, no pause. :url',
        'exam_title' => ':exam exam',
        'exam_details' => 'ID, notice of attendance, arrive early. Good luck!',
    ],

    'test' => ['subject' => 'Cap7: test email sent', 'body' => 'If you read this, Cap7 emails are leaving tcfacile.com correctly.'],

    'unsubscribed' => [
        'title' => 'Done',
        'daily' => 'You will no longer get the daily email. You can turn it back on in your profile.',
        'reminders' => 'You will no longer get reminders. You can turn them back on in your profile.',
    ],
];
