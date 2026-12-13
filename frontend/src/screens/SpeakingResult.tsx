import { useQuery } from '@tanstack/react-query';
import { Loader2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { useMe } from '../features/account/useMe';
import type { EoSubmission } from '../features/speaking/types';
import { FeedbackView } from '../features/writing/FeedbackView';
import { isFinal } from '../features/writing/types';
import { api } from '../lib/api';
import { toneClass } from '../lib/tone';

/** Correction d'une prise de parole : attente, puis détail (comme l'écrit, avec l'échange transcrit). */
export function SpeakingResult() {
  const { t } = useTranslation();
  const { uuid = '' } = useParams();
  const navigate = useNavigate();
  const me = useMe();
  const result = useQuery({
    queryKey: ['speaking-submission', uuid],
    queryFn: () => api<{ submission: EoSubmission }>(`/eo/submissions/${uuid}`),
    refetchInterval: (q) =>
      q.state.data && isFinal(q.state.data.submission.status) ? false : 4000,
  });
  const s = result.data?.submission;
  const ref = s?.task?.ref;

  return (
    <Screen
      title={s?.task ? t('speaking.result_title', { n: s.task.task_no }) : t('speaking.title')}
      actions={
        <>
          {s && isFinal(s.status) && ref && (
            <Button onClick={() => navigate(`/eo/${ref}`)}>{t('speaking.again')}</Button>
          )}
          <Button
            variant={s && isFinal(s.status) ? 'ghost' : 'primary'}
            onClick={() => navigate('/eo')}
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
          className={`flex flex-col items-center gap-3 rounded-lg p-6 text-center ${toneClass('eo', { hover: false })}`}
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
      {s?.status === 'done' && (
        <FeedbackView submission={s} target={me.data?.target_nclc ?? 7} skill="eo" />
      )}
    </Screen>
  );
}
