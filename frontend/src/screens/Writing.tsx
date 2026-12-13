import { useQuery } from '@tanstack/react-query';
import { ChevronRight, Clock } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router';
import { AppShell } from '../components/AppShell';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import type { WritingOverview } from '../features/writing/types';
import { api } from '../lib/api';
import { toneClass } from '../lib/tone';

/** Expression écrite en entraînement : tâches 1, 2 et 3, corrigées par IA. */
export function Writing() {
  const { t } = useTranslation();
  const overview = useQuery({
    queryKey: ['writing'],
    queryFn: () => api<WritingOverview>('/ee/tasks'),
  });

  return (
    <AppShell>
      <SkillBadge skill="ee" full />
      <h1 className="text-title-1 text-ink">{t('writing.title')}</h1>
      <p className="text-body text-ink-muted">{t('writing.intro')}</p>

      {overview.isError && <StatusBanner kind="error" onRetry={() => void overview.refetch()} />}
      {!overview.data && !overview.isError && (
        <div className="flex flex-col gap-3" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-20 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      )}

      {overview.data && (
        <>
          <p className="text-callout text-ink-muted tabular">
            {t('writing.remaining', {
              count: overview.data.remaining_today,
              limit: overview.data.daily_limit,
            })}
          </p>
          {overview.data.groups.map((g) => (
            <section key={g.task_no} className="flex flex-col gap-2">
              <h2 className="text-title-2 text-ink">{t(`writing.groups.t${g.task_no}`)}</h2>
              <p className="text-callout text-ink-muted">
                {t(`writing.groups.t${g.task_no}_hint`)}
              </p>
              {g.tasks.length === 0 ? (
                <p
                  className={`rounded-lg p-4 text-callout text-ink-muted ${toneClass('ee', { hover: false })}`}
                >
                  {t('writing.none')}
                </p>
              ) : (
                <ul
                  className={`flex flex-col divide-y divide-line overflow-hidden rounded-lg ${toneClass('ee', { hover: false })}`}
                >
                  {g.tasks.map((task) => (
                    <li key={task.ref}>
                      <Link
                        to={
                          task.last && task.last.status !== 'failed'
                            ? `/ee/correction/${task.last.uuid}`
                            : `/ee/${task.ref}`
                        }
                        className={`flex min-h-12 items-center gap-3 px-4 py-3 ${toneClass('ee', { row: true, press: true })}`}
                      >
                        <span className="flex flex-1 flex-col gap-1">
                          <span lang="fr" className="line-clamp-2 text-body text-ink">
                            {task.prompt}
                          </span>
                          <span className="text-caption text-ink-muted tabular">
                            {task.last?.score_20 != null
                              ? t('writing.last_score', { score: task.last.score_20 })
                              : task.last && task.last.status !== 'failed'
                                ? t('writing.grading_short')
                                : t('writing.bounds', { min: task.min_words, max: task.max_words })}
                          </span>
                        </span>
                        {task.last &&
                        task.last.status !== 'done' &&
                        task.last.status !== 'failed' ? (
                          <Clock
                            size={20}
                            strokeWidth={1.75}
                            aria-hidden="true"
                            className="text-ink-muted"
                          />
                        ) : (
                          <ChevronRight
                            size={20}
                            strokeWidth={1.75}
                            aria-hidden="true"
                            className="text-ink-muted"
                          />
                        )}
                      </Link>
                    </li>
                  ))}
                </ul>
              )}
            </section>
          ))}
        </>
      )}
    </AppShell>
  );
}
