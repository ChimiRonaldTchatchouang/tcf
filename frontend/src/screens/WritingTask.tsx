import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { clearDraft, getDraft, saveDraft } from '../features/writing/drafts';
import { Editor } from '../features/writing/Editor';
import { TaskPrompt } from '../features/writing/TaskPrompt';
import type { EeSubmission, EeTask } from '../features/writing/types';
import { api, ApiError } from '../lib/api';
import { playFeedback } from '../lib/feedback';
import { countWords } from '../lib/words';

/** Rédaction d'une tâche d'entraînement : brouillon gardé, compteur de mots, remise pour correction. */
export function WritingTask() {
  const { t } = useTranslation();
  const { ref = '' } = useParams();
  const navigate = useNavigate();
  const client = useQueryClient();
  const [draft, setDraft] = useState(() => getDraft(ref));
  const task = useQuery({
    queryKey: ['writing-task', ref],
    queryFn: () => api<{ task: EeTask }>(`/ee/tasks/${ref}`).then((r) => r.task),
    staleTime: Infinity,
  });

  const submit = useMutation({
    mutationFn: () =>
      api<{ submission: EeSubmission }>('/ee/submissions', {
        body: { client_uuid: draft.clientUuid, task: ref, text: draft.text },
      }),
    onSuccess: ({ submission }) => {
      clearDraft(ref);
      playFeedback('neutral');
      client.setQueryData(['writing-submission', submission.uuid], { submission });
      void client.invalidateQueries({ queryKey: ['writing'] });
      navigate(`/ee/correction/${submission.uuid}`, { replace: true });
    },
  });

  const update = (text: string) => {
    const next = { ...draft, text };
    setDraft(next);
    saveDraft(ref, next);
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
          <Skeleton className="h-64 w-full" />
        </div>
      </Screen>
    );
  }

  const words = countWords(draft.text);
  const limited = submit.error instanceof ApiError && submit.error.status === 429;

  return (
    <Screen
      actions={
        <>
          <Button disabled={words === 0 || submit.isPending} onClick={() => submit.mutate()}>
            {submit.isPending ? t('common.loading') : t('writing.submit')}
          </Button>
          <Button variant="ghost" onClick={() => navigate('/ee')}>
            {t('writing.save_later')}
          </Button>
        </>
      }
    >
      <TaskPrompt task={task.data} />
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
      <Editor
        id="ee-text"
        value={draft.text}
        min={task.data.min_words}
        max={task.data.max_words}
        onChange={update}
      />
      <p className="text-caption text-ink-muted">{t('writing.draft_saved')}</p>
      {limited && (
        <p className="rounded-md bg-danger-soft p-4 text-callout text-ink">
          {t('writing.daily_limit')}
        </p>
      )}
      {submit.isError && !limited && (
        <StatusBanner
          kind={navigator.onLine ? 'error' : 'offline'}
          onRetry={() => submit.mutate()}
        />
      )}
    </Screen>
  );
}
