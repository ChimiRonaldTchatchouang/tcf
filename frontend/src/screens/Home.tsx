import { useQuery } from '@tanstack/react-query';
import { CalendarDays, ChevronRight, ClipboardCheck, Flame, Ticket } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { AppShell } from '../components/AppShell';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { ProgressRing } from '../components/ProgressRing';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { unfinishedSession } from '../features/practice/store';
import { useStartSession } from '../features/practice/useStartSession';
import { api } from '../lib/api';
import type { SkillCode } from '../lib/skills';
import { toneClass } from '../lib/tone';

interface HomeData {
  first_name: string;
  target_nclc: number;
  exam_date: string | null;
  days_left: number | null;
  today: {
    focus: SkillCode[];
    minutes: number;
    phase: string | null;
    week: number | null;
    available: boolean;
    done: boolean;
  };
  skills: Record<'co' | 'ce' | 'ee', { nclc: number | null } | null>;
  ee_pending: boolean;
  streak_days: number;
  next_mock_exam: { skill: SkillCode; session: number; due_on: string } | null;
  plan: { weeks: number; realistic: boolean; suggested_target: number | null } | null;
  pass: { status: 'none' | 'active' | 'expired'; ends_at: string | null };
}

export function Home() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const start = useStartSession();
  const resume = unfinishedSession();
  const home = useQuery({ queryKey: ['home'], queryFn: () => api<HomeData>('/home') });
  const date = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString(i18n.language, {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    });

  if (home.isError) {
    return (
      <AppShell>
        <StatusBanner kind="error" onRetry={() => void home.refetch()} />
      </AppShell>
    );
  }
  if (!home.data) {
    return (
      <AppShell>
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-10 w-2/3" />
          <Skeleton className="h-40 w-full" />
          <Skeleton className="h-32 w-full" />
        </div>
      </AppShell>
    );
  }

  const d = home.data;
  // Compte créé sans test de niveau : on le propose en premier.
  const needsTest = d.plan === null && Object.values(d.skills).every((s) => s === null);
  return (
    <AppShell>
      <header className="flex flex-col gap-1">
        <h1 className="text-title-1 text-ink">{t('home.hello', { name: d.first_name })}</h1>
        {d.days_left !== null && (
          <p className="text-callout text-ink-muted tabular">
            {t('home.days_left', { count: d.days_left })}
          </p>
        )}
      </header>

      {needsTest && (
        <Card tone="sun" className="flex flex-col gap-3">
          <div className="flex items-start gap-3">
            <ClipboardCheck
              size={24}
              strokeWidth={1.75}
              className="shrink-0 text-sun"
              aria-hidden="true"
            />
            <div className="flex flex-col gap-1">
              <h2 className="text-headline text-ink">{t('home.test_title')}</h2>
              <p className="text-callout text-ink-muted">{t('home.test_text')}</p>
            </div>
          </div>
          <Button variant="secondary" className="bg-bg" onClick={() => navigate('/objectif')}>
            {t('home.test_start')}
          </Button>
        </Card>
      )}

      <Card tone="accent" hover={false} className="flex flex-col gap-3">
        <h2 className="text-title-2 text-ink">{t('home.today')}</h2>
        <div className="flex flex-wrap gap-2">
          {d.today.focus.map((s) => (
            <SkillBadge key={s} skill={s} full />
          ))}
        </div>
        <p className="text-callout text-ink-muted">
          {t('home.today_text', { minutes: d.today.minutes })}
          {d.today.week && ` · ${t('home.week', { n: d.today.week })}`}
        </p>
        {resume ? (
          <Button onClick={() => navigate(`/seance/${resume.session.uuid}`)}>
            {t('practice.resume')}
          </Button>
        ) : (
          <Button
            disabled={!d.today.available || start.isPending}
            onClick={() => start.mutate({ kind: 'plan' })}
          >
            {start.isPending
              ? t('common.loading')
              : d.today.done
                ? t('home.again')
                : t('home.start')}
          </Button>
        )}
        {d.today.done && <p className="text-caption text-ink-muted">{t('home.done_today')}</p>}
        {start.isError && (
          <StatusBanner kind="error" onRetry={() => start.mutate({ kind: 'plan' })} />
        )}
      </Card>

      <section className="flex flex-col gap-3">
        <h2 className="text-title-2 text-ink">{t('home.levels', { target: d.target_nclc })}</h2>
        <div className="grid grid-cols-3 gap-2">
          {(['co', 'ce', 'ee'] as const).map((s) => {
            const nclc = d.skills[s]?.nclc;
            const label = d.skills[s] === null ? '?' : nclc === null ? '<4' : undefined;
            return (
              <Card key={s} tone={s} className="flex justify-center px-1 py-3">
                <ProgressRing
                  skill={s}
                  value={nclc ?? 0}
                  label={label}
                  goal={d.target_nclc}
                  size={76}
                />
              </Card>
            );
          })}
        </div>
        {d.ee_pending && <p className="text-caption text-ink-muted">{t('home.ee_pending')}</p>}
      </section>

      <ul className="flex flex-col gap-3">
        <li className={`flex items-center gap-3 rounded-lg p-4 ${toneClass('sun')}`}>
          <Flame size={24} strokeWidth={1.75} className="shrink-0 text-sun" aria-hidden="true" />
          <span className="text-body text-ink tabular">
            {t('home.streak', { count: d.streak_days })}
          </span>
        </li>
        <li className={`flex items-center gap-3 rounded-lg p-4 ${toneClass('ce')}`}>
          <CalendarDays
            size={24}
            strokeWidth={1.75}
            className="shrink-0 text-accent"
            aria-hidden="true"
          />
          <span className="text-body text-ink">
            {d.next_mock_exam
              ? t('home.next_mock', {
                  date: date(d.next_mock_exam.due_on),
                  skill: t(`skills.${d.next_mock_exam.skill}.short`),
                  n: d.next_mock_exam.session,
                })
              : t('home.no_mock')}
          </span>
        </li>
        <li>
          <button
            type="button"
            onClick={() => navigate('/offre')}
            className={`flex min-h-12 w-full items-center gap-3 rounded-lg p-4 text-left ${toneClass('eo', { press: true })}`}
          >
            <Ticket
              size={24}
              strokeWidth={1.75}
              className={`shrink-0 ${d.pass.status === 'active' ? 'text-success' : 'text-ink-muted'}`}
              aria-hidden="true"
            />
            <span className="flex-1 text-body text-ink">
              {d.pass.status === 'active' && d.pass.ends_at
                ? t('home.pass.active_until', {
                    date: new Date(d.pass.ends_at).toLocaleDateString(i18n.language, {
                      day: 'numeric',
                      month: 'long',
                    }),
                  })
                : t(`home.pass.${d.pass.status}`)}
            </span>
            <ChevronRight
              size={20}
              strokeWidth={1.75}
              className="text-ink-muted"
              aria-hidden="true"
            />
          </button>
        </li>
      </ul>
    </AppShell>
  );
}
