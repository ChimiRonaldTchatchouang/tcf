import { useQuery } from '@tanstack/react-query';
import { CalendarClock, CheckCircle2, Lock, Timer } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { AppShell } from '../components/AppShell';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import type { ExamList, ExamListItem } from '../features/exam/types';
import { toneClass } from '../lib/tone';
import { api } from '../lib/api';

/** Onglet Examens : sessions d'examen blanc par épreuve, avec la prochaine prévue par le plan. */
export function Exams() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const list = useQuery({ queryKey: ['exams'], queryFn: () => api<ExamList>('/exams') });
  const date = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString(i18n.language, {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    });

  const locked = list.data?.access.locked ?? false;
  const open = (s: ExamListItem) => {
    if (locked) navigate('/offre');
    else if (s.in_progress) navigate(`/examen/${s.in_progress}`);
    else navigate(`/examens/${s.id}/consignes`);
  };

  return (
    <AppShell>
      <h1 className="text-title-1 text-ink">{t('tabs.exams')}</h1>
      <p className="text-body text-ink-muted">{t('exam.intro')}</p>

      {list.isError && <StatusBanner kind="error" onRetry={() => void list.refetch()} />}
      {!list.data && !list.isError && (
        <div className="flex flex-col gap-3" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-24 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      )}

      {list.data && (
        <>
          {locked && (
            <Card tone="sun" hover={false} className="flex flex-col gap-3">
              <div className="flex items-start gap-3">
                <Lock
                  size={24}
                  strokeWidth={1.75}
                  aria-hidden="true"
                  className="shrink-0 text-ink-muted"
                />
                <div className="flex flex-col gap-1">
                  <h2 className="text-headline text-ink">{t('exam.locked_title')}</h2>
                  <p className="text-callout text-ink-muted">
                    {t('exam.locked_text', {
                      price: list.data.access.price_xaf.toLocaleString(i18n.language),
                    })}
                  </p>
                </div>
              </div>
              <Button onClick={() => navigate('/offre')}>{t('exam.unlock')}</Button>
            </Card>
          )}
          {list.data.next && !locked && (
            <Card tone="accent" className="flex items-start gap-3">
              <CalendarClock
                size={24}
                strokeWidth={1.75}
                aria-hidden="true"
                className="shrink-0 text-accent"
              />
              <p className="text-body text-ink">
                {t('exam.next', {
                  skill: t(`skills.${list.data.next.skill}.name`),
                  n: list.data.next.session,
                  date: date(list.data.next.due_on),
                })}
              </p>
            </Card>
          )}
          {(['co', 'ce', 'ee', 'eo'] as const).map((skill) => {
            const sessions = list.data.sessions.filter((s) => s.skill === skill);
            if (sessions.length === 0) return null;
            return (
              <section key={skill} className="flex flex-col gap-2">
                <SkillBadge skill={skill} full />
                <ul
                  className={`flex flex-col divide-y divide-line rounded-lg ${toneClass(skill, { hover: false })}`}
                >
                  {sessions.map((s) => (
                    <li key={s.id} className="flex items-center gap-3 px-4 py-2">
                      <div className="flex flex-1 flex-col">
                        <span className="text-headline text-ink">
                          {t('exam.session', { n: s.number })}
                        </span>
                        <span className="text-caption text-ink-muted tabular">
                          {s.best ? (
                            <>
                              <CheckCircle2
                                size={14}
                                strokeWidth={1.75}
                                aria-hidden="true"
                                className="mr-1 inline text-success"
                              />
                              {t(
                                s.skill === 'ee' || s.skill === 'eo' ? 'exam.best_ee' : 'exam.best',
                                {
                                  score: s.best.score,
                                  nclc: s.best.nclc ?? '<4',
                                },
                              )}
                            </>
                          ) : s.in_progress ? (
                            t('exam.in_progress')
                          ) : s.planned_on ? (
                            t('exam.planned', { date: date(s.planned_on) })
                          ) : (
                            t('exam.minutes', { count: Math.round(s.duration_seconds / 60) })
                          )}
                        </span>
                      </div>
                      {s.best && (
                        <Button
                          variant="ghost"
                          block={false}
                          onClick={() => navigate(`/examens/resultat/${s.best!.uuid}`)}
                        >
                          {t('exam.see')}
                        </Button>
                      )}
                      <Button
                        variant="secondary"
                        className="bg-bg"
                        block={false}
                        onClick={() => open(s)}
                        aria-label={
                          locked
                            ? `${t('exam.session', { n: s.number })} · ${t('exam.locked')}`
                            : undefined
                        }
                      >
                        {locked ? (
                          <Lock size={20} strokeWidth={1.75} aria-hidden="true" />
                        ) : (
                          <Timer size={20} strokeWidth={1.75} aria-hidden="true" />
                        )}
                        {locked
                          ? t('exam.locked')
                          : s.in_progress
                            ? t('exam.resume')
                            : s.best
                              ? t('exam.retake')
                              : t('exam.take')}
                      </Button>
                    </li>
                  ))}
                </ul>
              </section>
            );
          })}
        </>
      )}
    </AppShell>
  );
}
