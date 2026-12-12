import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import { clearExam, getExam, recordExam } from '../features/exam/store';
import { askExaminer } from '../features/speaking/api';
import { SpeakingStage } from '../features/speaking/SpeakingStage';
import type { Recording } from '../features/speaking/types';
import { api } from '../lib/api';
import { playFeedback } from '../lib/feedback';

/**
 * Examen blanc d'expression orale : les 3 tâches à la suite, chacune avec son temps officiel,
 * sans retour en arrière ni transcription affichée. Remise à la fin de la tâche 3.
 */
export function ExamSpeaking() {
  const { t } = useTranslation();
  const { uuid = '' } = useParams();
  const navigate = useNavigate();
  const client = useQueryClient();
  const [exam, setExam] = useState(() => getExam(uuid));

  const submit = useMutation({
    mutationFn: () => {
      const e = getExam(uuid)!;
      return api(`/exams/attempts/${uuid}/submit`, {
        body: { recordings: Object.values(e.recordings ?? {}) },
      });
    },
    onSuccess: (data) => {
      playFeedback('goal');
      clearExam();
      client.setQueryData(['exam-result', uuid], data);
      void client.invalidateQueries({ queryKey: ['exams'] });
      navigate(`/examens/resultat/${uuid}`, { replace: true });
    },
  });

  const tasks = exam?.speakingTasks ?? [];
  const index = exam?.current ?? 0;

  const onDone = useCallback(
    (recording: Recording) => {
      const next = recordExam(uuid, recording, index + 1);
      setExam(next);
      if (index + 1 >= tasks.length) submit.mutate();
    },
    [uuid, index, tasks.length, submit],
  );

  if (!exam || tasks.length === 0) return <Navigate to="/examens" replace />;
  const task = tasks[Math.min(index, tasks.length - 1)]!;
  const over = index >= tasks.length;

  return (
    <Screen
      top={
        <p className="text-callout text-ink-muted tabular">
          {t('speaking.exam_progress', {
            n: Math.min(index + 1, tasks.length),
            total: tasks.length,
          })}
        </p>
      }
    >
      {over ? (
        <>
          {submit.isError ? (
            <StatusBanner
              kind={navigator.onLine ? 'error' : 'offline'}
              onRetry={() => submit.mutate()}
            />
          ) : (
            <p role="status" className="text-body text-ink">
              {t('common.loading')}
            </p>
          )}
          {submit.isError && <Button onClick={() => submit.mutate()}>{t('exam.submit')}</Button>}
        </>
      ) : (
        <>
          <h1 className="text-title-2 text-ink">
            {t('writing.task_label', { n: task.task_no })}
            {task.name ? ` · ${task.name}` : ''}
          </h1>
          <p lang="fr" className="rounded-md bg-surface p-4 text-body text-ink">
            {task.prompt}
          </p>
          <SpeakingStage
            key={task.ref}
            task={task}
            exam
            askExaminer={askExaminer}
            onDone={onDone}
          />
        </>
      )}
    </Screen>
  );
}
