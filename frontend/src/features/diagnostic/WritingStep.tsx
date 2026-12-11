import { useMutation, useQuery } from '@tanstack/react-query';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/Button';
import { Skeleton } from '../../components/Skeleton';
import { StatusBanner } from '../../components/StatusBanner';
import { api } from '../../lib/api';
import { cx } from '../../lib/cx';
import { playFeedback } from '../../lib/feedback';
import { countWords } from '../../lib/words';
import { getDiagnostic, updateDiagnostic, useDiagnostic } from './store';
import type { DiagnosticResult } from './types';

interface WritingTask {
  task: string;
  prompt: string;
  min_words: number;
  max_words: number;
}

/** Mini-expression écrite du diagnostic. Le texte reste dans le navigateur ; il sera corrigé après inscription. */
export function WritingStep({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation();
  const state = useDiagnostic();
  const task = useQuery({
    queryKey: ['diagnostic-writing'],
    queryFn: () => api<WritingTask>('/diagnostic/writing'),
    staleTime: Infinity,
  });

  const words = countWords(state.writing);
  const finish = useMutation({
    mutationFn: (withText: boolean) => {
      const s = getDiagnostic();
      return api<DiagnosticResult>('/diagnostic/result', {
        body: {
          answers: s.answers,
          profile: s.profile,
          writing: { words: withText ? countWords(s.writing) : null },
        },
      });
    },
    onSuccess: (result) => {
      updateDiagnostic({ result, phase: 'done' });
      playFeedback('goal');
      onDone();
    },
  });

  if (task.isError) return <StatusBanner kind="error" onRetry={() => void task.refetch()} />;
  if (!task.data) return <Skeleton className="h-48 w-full" />;

  const { min_words: min, max_words: max } = task.data;
  const inRange = words >= min && words <= max;

  return (
    <div className="flex flex-col gap-4">
      <h1 className="text-title-2 text-ink">{t('diagnostic.writing.title')}</h1>
      <p lang="fr" className="rounded-md bg-surface p-4 text-body text-ink">
        {task.data.prompt}
      </p>
      <label htmlFor="writing" className="text-headline text-ink">
        {t('diagnostic.writing.label', { min, max })}
      </label>
      <textarea
        id="writing"
        lang="fr"
        rows={10}
        value={state.writing}
        onChange={(e) => updateDiagnostic({ writing: e.target.value })}
        className="rounded-sm border-2 border-line bg-bg p-4 text-body text-ink focus:border-accent"
        aria-describedby="word-count"
      />
      <p
        id="word-count"
        aria-live="polite"
        className={cx(
          'text-caption tabular',
          inRange ? 'text-success' : 'text-ink-muted',
          words > max && 'text-warning',
        )}
      >
        {t('diagnostic.writing.count', { count: words, min, max })}
      </p>
      <p className="text-caption text-ink-muted">{t('diagnostic.writing.note')}</p>
      {finish.isError && <StatusBanner kind="error" onRetry={() => finish.mutate(words > 0)} />}
      <div className="sticky bottom-0 -mx-5 flex flex-col gap-2 border-t border-line bg-bg px-5 pt-3 pb-3">
        <Button disabled={words < min || finish.isPending} onClick={() => finish.mutate(true)}>
          {finish.isPending ? t('common.loading') : t('diagnostic.writing.submit')}
        </Button>
        <Button variant="ghost" disabled={finish.isPending} onClick={() => finish.mutate(false)}>
          {t('diagnostic.writing.skip')}
        </Button>
      </div>
    </div>
  );
}
