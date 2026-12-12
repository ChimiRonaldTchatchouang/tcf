import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { uuid } from '../features/practice/store';
import { askExaminer } from '../features/speaking/api';
import { SpeakingStage } from '../features/speaking/SpeakingStage';
import type { EoSubmission, EoTask, Recording } from '../features/speaking/types';
import { api, ApiError } from '../lib/api';
import { sttAvailable } from '../lib/stt';
import { useOnline } from '../lib/useOnline';

/** Une tâche d'oral en entraînement : consigne, échange avec l'examinateur, envoi pour correction. */
export function SpeakingTask() {
  const { t } = useTranslation();
  const { ref = '' } = useParams();
  const navigate = useNavigate();
  const client = useQueryClient();
  const online = useOnline();
  const [clientUuid] = useState(() => uuid());
  const [recording, setRecording] = useState<Recording | null>(null);
  const task = useQuery({
    queryKey: ['speaking-task', ref],
    queryFn: () => api<{ task: EoTask }>(`/eo/tasks/${ref}`).then((r) => r.task),
    staleTime: Infinity,
  });

  const submit = useMutation({
    mutationFn: (r: Recording) =>
      api<{ submission: EoSubmission }>('/eo/submissions', {
        body: { client_uuid: clientUuid, ...r },
      }),
    onSuccess: ({ submission }) => {
      client.setQueryData(['speaking-submission', submission.uuid], { submission });
      void client.invalidateQueries({ queryKey: ['speaking'] });
      navigate(`/eo/correction/${submission.uuid}`, { replace: true });
    },
  });
  const send = (r: Recording) => {
    setRecording(r);
    submit.mutate(r);
  };

  if (task.isError) {
    return (
      <Screen>
        <StatusBanner kind="error" onRetry={() => void task.refetch()} />
      </Screen>
    );
  }
  if (!task.data) {
    return (
      <Screen>
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-32 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      </Screen>
    );
  }
  const limited = submit.error instanceof ApiError && submit.error.status === 429;

  return (
    <Screen title={task.data.name ?? t('speaking.title')}>
      <p lang="fr" className="rounded-md bg-surface p-4 text-body text-ink">
        {task.data.prompt}
      </p>
      {task.data.useful_expressions.length > 0 && (
        <details className="rounded-md bg-surface p-4">
          <summary className="flex min-h-12 cursor-pointer items-center text-headline text-ink">
            {t('writing.expressions')}
          </summary>
          <ul lang="fr" className="mt-2 flex list-disc flex-col gap-1 pl-5 text-body text-ink">
            {task.data.useful_expressions.map((x) => (
              <li key={x}>{x}</li>
            ))}
          </ul>
        </details>
      )}
      {!sttAvailable() ? (
        <p className="rounded-md bg-danger-soft p-4 text-callout text-ink">
          {t('speaking.no_stt')}
        </p>
      ) : !online ? (
        <StatusBanner kind="offline" />
      ) : submit.isPending || submit.isSuccess ? (
        <p role="status" className="text-body text-ink">
          {t('common.loading')}
        </p>
      ) : recording ? (
        <>
          {limited ? (
            <p className="rounded-md bg-danger-soft p-4 text-callout text-ink">
              {t('writing.daily_limit')}
            </p>
          ) : (
            <StatusBanner
              kind={navigator.onLine ? 'error' : 'offline'}
              onRetry={() => submit.mutate(recording)}
            />
          )}
          <Button variant="ghost" onClick={() => navigate('/eo')}>
            {t('writing.back')}
          </Button>
        </>
      ) : (
        <SpeakingStage task={task.data} askExaminer={askExaminer} onDone={send} />
      )}
    </Screen>
  );
}
