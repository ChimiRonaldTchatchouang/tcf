import { useQuery } from '@tanstack/react-query';
import { Loader2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { useMe } from '../features/account/useMe';
import { FeedbackView } from '../features/writing/FeedbackView';
import { isFinal, type EeSubmission } from '../features/writing/types';
import { api } from '../lib/api';
import { toneClass } from '../lib/tone';

/** Correction d'une production : attente (la correction prend en général moins d'une minute), puis détail. */
export function WritingResult() {
  const { t } = useTranslation();
  const { uuid = '' } = useParams();
  const navigate = useNavigate();
  const me = useMe();
  const result = useQuery({
    queryKey: ['writing-submission', uuid],
    queryFn: () => api<{ submission: EeSubmission }>(`/ee/submissions/${uuid}`),
    // Sondage toutes les 4 s tant que la correction n'est pas finie.
    refetchInterval: (q) =>
      q.state.data && isFinal(q.state.data.submission.status) ? false : 4000,
  });

  const s = result.data?.submission;
  const ref = s?.task?.ref;

  return (
    <Screen
      title={s?.task ? t('writing.result_title', { n: s.task.task_no }) : t('writing.title')}
      actions={
        <>
          {s?.status === 'failed' && ref && (
            <Button onClick={() => navigate(`/ee/${ref}`)}>{t('writing.retry')}</Button>
          )}
          {s?.status === 'done' && ref && (
            <Button onClick={() => navigate(`/ee/${ref}`)}>{t('writing.rewrite')}</Button>
          )}
          <Button
            variant={s?.status === 'done' || s?.status === 'failed' ? 'ghost' : 'primary'}
            onClick={() => navigate('/ee')}
          >
            {t('writing.back')}
          </Button>
        </>
      }
    >
      {result.isError && <StatusBanner kind="error" onRetry={() => void result.refetch()} />}
      {!s && !result.isError && (
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-32 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      )}
      {s && !isFinal(s.status) && (
        <div
          role="status"
          className={`flex flex-col items-center gap-3 rounded-lg p-6 text-center ${toneClass('ee', { hover: false })}`}
        >
          <Loader2
            size={24}
            strokeWidth={1.75}
            aria-hidden="true"
            className="animate-spin text-accent motion-reduce:animate-none"
          />
          <p className="text-headline text-ink">{t('writing.grading')}</p>
          <p className="text-callout text-ink-muted">{t('writing.grading_hint')}</p>
        </div>
      )}
      {s?.status === 'failed' && (
        <p role="alert" className="rounded-md bg-danger-soft p-4 text-body text-ink">
          {t(`writing.errors.${s.error ?? 'unavailable'}`, {
            defaultValue: t('writing.errors.unavailable'),
          })}
        </p>
      )}
      {s?.status === 'done' && <FeedbackView submission={s} target={me.data?.target_nclc ?? 7} />}
    </Screen>
  );
}
