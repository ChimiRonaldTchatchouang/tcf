import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Timer } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import { clearExam, getExam, moveExam, secondsLeft, writeExam } from '../features/exam/store';
import { Editor } from '../features/writing/Editor';
import { TaskPrompt } from '../features/writing/TaskPrompt';
import { api } from '../lib/api';
import { cx } from '../lib/cx';
import { playFeedback } from '../lib/feedback';
import { countWords } from '../lib/words';

function clock(seconds: number): string {
  const m = Math.floor(seconds / 60);
  const s = seconds % 60;
  return `${m}:${String(s).padStart(2, '0')}`;
}

/**
 * Examen blanc d'expression écrite : 3 tâches en 60 minutes, navigation libre entre les tâches,
 * textes gardés sur le téléphone, remise automatique à la fin du temps, aucune aide.
 */
export function ExamWriting() {
  const { t } = useTranslation();
  const { uuid = '' } = useParams();
  const navigate = useNavigate();
  const client = useQueryClient();
  const [exam, setExam] = useState(() => getExam(uuid));
  const [left, setLeft] = useState(() => (exam ? secondsLeft(exam) : 0));
  const [confirm, setConfirm] = useState(false);
  const warned = useRef(false);

  const submit = useMutation({
    mutationFn: () => {
      const e = getExam(uuid)!;
      return api(`/exams/attempts/${uuid}/submit`, {
        body: {
          texts: (e.tasks ?? []).map((task) => ({
            task: task.ref,
            text: e.texts?.[task.ref] ?? '',
          })),
        },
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
  const send = useCallback(() => {
    if (!submit.isPending && !submit.isSuccess) submit.mutate();
  }, [submit]);

  useEffect(() => {
    if (!exam) return;
    const id = window.setInterval(() => {
      const s = secondsLeft(exam);
      setLeft(s);
      if (s <= 300 && !warned.current) {
        warned.current = true;
        playFeedback('neutral');
      }
      if (s === 0) send();
    }, 1000);
    return () => window.clearInterval(id);
  }, [exam, send]);

  useEffect(() => {
    const retry = () => submit.isError && send();
    window.addEventListener('online', retry);
    return () => window.removeEventListener('online', retry);
  }, [submit.isError, send]);

  if (!exam?.tasks?.length) return <Navigate to="/examens" replace />;

  const tasks = exam.tasks;
  const index = Math.min(exam.current, tasks.length - 1);
  const task = tasks[index]!;
  const text = exam.texts?.[task.ref] ?? '';
  const empty = tasks.filter((x) => countWords(exam.texts?.[x.ref] ?? '') === 0).length;

  const go = (i: number) => {
    setConfirm(false);
    setExam(moveExam(uuid, i));
    window.scrollTo({ top: 0 });
  };

  return (
    <Screen
      top={
        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between">
            <span className="text-callout text-ink-muted">{t('exam.writing_title')}</span>
            <span
              role="timer"
              aria-label={t('exam.time_left', { time: clock(left) })}
              className={cx(
                'flex items-center gap-1 text-headline tabular',
                left <= 300 ? 'text-danger' : 'text-ink',
              )}
            >
              <Timer size={20} strokeWidth={1.75} aria-hidden="true" />
              {clock(left)}
            </span>
          </div>
          <nav aria-label={t('exam.tasks_nav')} className="grid grid-cols-3 gap-2">
            {tasks.map((x, i) => (
              <button
                key={x.ref}
                type="button"
                aria-current={i === index ? 'step' : undefined}
                onClick={() => go(i)}
                className={cx(
                  'min-h-12 rounded-sm text-callout tabular',
                  i === index
                    ? 'bg-accent text-on-accent'
                    : countWords(exam.texts?.[x.ref] ?? '') > 0
                      ? 'bg-accent-soft text-ink'
                      : 'bg-surface text-ink-muted',
                )}
              >
                {t('writing.task_label', { n: x.task_no })}
              </button>
            ))}
          </nav>
        </div>
      }
      actions={
        confirm || left === 0 ? (
          <>
            <p className="text-callout text-ink">
              {left === 0 ? t('exam.time_up') : t('exam.confirm_writing', { count: empty })}
            </p>
            <Button disabled={submit.isPending} onClick={send}>
              {submit.isPending ? t('common.loading') : t('exam.submit')}
            </Button>
            {left > 0 && (
              <Button variant="ghost" onClick={() => setConfirm(false)}>
                {t('exam.back_to_exam')}
              </Button>
            )}
          </>
        ) : index < tasks.length - 1 ? (
          <Button onClick={() => go(index + 1)}>{t('exam.next_task')}</Button>
        ) : (
          <Button onClick={() => setConfirm(true)}>{t('exam.finish')}</Button>
        )
      }
    >
      {submit.isError && (
        <StatusBanner kind={navigator.onLine ? 'error' : 'offline'} onRetry={send} />
      )}
      <TaskPrompt task={task} />
      <Editor
        key={task.ref}
        id={`exam-${task.ref}`}
        value={text}
        min={task.min_words}
        max={task.max_words}
        rows={14}
        onChange={(value) => setExam(writeExam(uuid, task.ref, value))}
      />
    </Screen>
  );
}
