import { useTranslation } from 'react-i18next';
import type { EeTask } from './types';

/** Consigne d'une tâche d'écrit et ses documents (tâche 3). Toujours en français. */
export function TaskPrompt({ task }: { task: EeTask }) {
  const { t } = useTranslation();
  return (
    <div className="flex flex-col gap-3">
      <p className="text-caption text-ink-muted">
        {t('writing.task_label', { n: task.task_no })}
        {task.genre ? ` · ${task.genre}` : ''}
      </p>
      <p lang="fr" className="rounded-md bg-surface p-4 text-body text-ink">
        {task.prompt}
      </p>
      {task.documents.map((d, i) => (
        <figure key={i} lang="fr" className="flex flex-col gap-1 rounded-md bg-surface p-4">
          <figcaption className="text-headline text-ink">
            {d.title ?? t('writing.document', { n: i + 1 })}
          </figcaption>
          <p className="text-body text-ink">{d.text}</p>
        </figure>
      ))}
      {task.split_hint && (
        <p lang="fr" className="text-callout text-ink-muted">
          {task.split_hint}
        </p>
      )}
    </div>
  );
}
