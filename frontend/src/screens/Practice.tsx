import { useQuery } from '@tanstack/react-query';
import { History, Mic, PenLine, PlayCircle, RotateCcw } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { AppShell } from '../components/AppShell';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { unfinishedSession } from '../features/practice/store';
import type { PracticeOverview } from '../features/practice/types';
import { useStartSession } from '../features/practice/useStartSession';
import { api } from '../lib/api';

/** Onglet S'entraîner : séance du jour, choix d'une épreuve, révision des erreurs. */
export function Practice() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const start = useStartSession();
  const overview = useQuery({
    queryKey: ['practice'],
    queryFn: () => api<PracticeOverview>('/practice'),
  });
  const resume = unfinishedSession();

  return (
    <AppShell>
      <h1 className="text-title-1 text-ink">{t('tabs.practice')}</h1>

      {resume && (
        <Card tone="accent" hover={false} className="flex flex-col gap-3">
          <p className="text-body text-ink">
            {t('practice.resume_text', {
              answered: resume.answers.length,
              total: resume.questions.length,
            })}
          </p>
          <Button onClick={() => navigate(`/seance/${resume.session.uuid}`)}>
            <History size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('practice.resume')}
          </Button>
        </Card>
      )}

      {overview.isError && <StatusBanner kind="error" onRetry={() => void overview.refetch()} />}
      {!overview.data && !overview.isError && (
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-28 w-full" />
          <Skeleton className="h-28 w-full" />
        </div>
      )}

      {overview.data && (
        <>
          {!resume && (
            <Button disabled={start.isPending} onClick={() => start.mutate({ kind: 'plan' })}>
              <PlayCircle size={20} strokeWidth={1.75} aria-hidden="true" />
              {start.isPending ? t('common.loading') : t('practice.start_today')}
            </Button>
          )}
          {start.isError && (
            <StatusBanner kind="error" onRetry={() => start.mutate({ kind: 'plan' })} />
          )}

          <section className="flex flex-col gap-3">
            <h2 className="text-title-2 text-ink">{t('practice.by_skill')}</h2>
            {overview.data.skills.map((s) => (
              <Card key={s.skill} tone={s.skill} className="flex flex-col gap-3">
                <SkillBadge skill={s.skill} full />
                <p className="text-callout text-ink-muted tabular">
                  {s.accuracy === null
                    ? t('practice.never')
                    : t('practice.stats', { answered: s.answered, accuracy: s.accuracy })}
                </p>
                <Button
                  variant="secondary"
                  className="bg-bg"
                  disabled={start.isPending}
                  onClick={() => start.mutate({ skill: s.skill, kind: 'skill' })}
                >
                  {t('practice.start_skill', { skill: t(`skills.${s.skill}.short`) })}
                </Button>
              </Card>
            ))}
          </section>

          <Card tone="ee" className="flex flex-col gap-3">
            <SkillBadge skill="ee" full />
            <p className="text-callout text-ink-muted">{t('practice.writing_text')}</p>
            <Button variant="secondary" className="bg-bg" onClick={() => navigate('/ee')}>
              <PenLine size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('practice.writing_open')}
            </Button>
          </Card>

          <Card tone="eo" className="flex flex-col gap-3">
            <SkillBadge skill="eo" full />
            <p className="text-callout text-ink-muted">{t('practice.speaking_text')}</p>
            <Button variant="secondary" className="bg-bg" onClick={() => navigate('/eo')}>
              <Mic size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('practice.speaking_open')}
            </Button>
          </Card>

          <Card tone="sun" className="flex flex-col gap-3">
            <h2 className="text-headline text-ink">{t('practice.reviews_title')}</h2>
            <p className="text-callout text-ink-muted">
              {overview.data.reviews_due > 0
                ? t('practice.reviews_due', { count: overview.data.reviews_due })
                : t('practice.reviews_none')}
            </p>
            {overview.data.skills
              .filter((s) => s.due > 0)
              .map((s) => (
                <Button
                  key={s.skill}
                  variant="ghost"
                  disabled={start.isPending}
                  onClick={() => start.mutate({ skill: s.skill, kind: 'review' })}
                >
                  <RotateCcw size={20} strokeWidth={1.75} aria-hidden="true" />
                  {t('practice.review_skill', {
                    skill: t(`skills.${s.skill}.short`),
                    count: s.due,
                  })}
                </Button>
              ))}
          </Card>
        </>
      )}
    </AppShell>
  );
}
