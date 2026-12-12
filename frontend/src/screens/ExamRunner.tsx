import { useMutation, useQueryClient } from '@tanstack/react-query';
import { ChevronLeft, ChevronRight, Timer } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Progress } from '../components/Progress';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import { QuestionCard } from '../features/diagnostic/QuestionCard';
import { answerExam, clearExam, getExam, moveExam, secondsLeft } from '../features/exam/store';
import { api } from '../lib/api';
import { playFeedback } from '../lib/feedback';
import { stopSpeech } from '../lib/speech';
import { cx } from '../lib/cx';

function clock(seconds: number): string {
  const m = Math.floor(seconds / 60);
  const s = seconds % 60;
  return `${m}:${String(s).padStart(2, '0')}`;
}

/**
 * Examen blanc en conditions authentiques : chrono officiel, pas de pause, pas de feedback.
 * En CO on avance sans retour en arrière (audio joué une fois) ; en CE on peut naviguer.
 */
export function ExamRunner() {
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
          answers: e.questions.map((q) => ({ item: q.item, choice: e.answers[q.item] ?? null })),
        },
      });
    },
    onSuccess: (data) => {
      stopSpeech();
      playFeedback('goal');
      clearExam();
      client.setQueryData(['exam-result', uuid], data);
      void client.invalidateQueries({ queryKey: ['exams'] });
      void client.invalidateQueries({ queryKey: ['home'] });
      navigate(`/examens/resultat/${uuid}`, { replace: true });
    },
  });
  const send = useCallback(() => {
    if (!submit.isPending && !submit.isSuccess) submit.mutate();
  }, [submit]);

  // Chrono : à zéro, la copie part toute seule ; signal sonore à 5 minutes de la fin.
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

  // Copie gardée : remise dès le retour du réseau si l'envoi a échoué.
  useEffect(() => {
    const retry = () => submit.isError && send();
    window.addEventListener('online', retry);
    return () => window.removeEventListener('online', retry);
  }, [submit.isError, send]);

  if (!exam) return <Navigate to="/examens" replace />;

  const total = exam.questions.length;
  const index = Math.min(exam.current, total - 1);
  const question = exam.questions[index]!;
  const linear = exam.attempt.skill === 'co';
  const answered = Object.keys(exam.answers).length;
  const last = index === total - 1;

  const go = (i: number) => {
    stopSpeech();
    setConfirm(false);
    setExam(moveExam(uuid, Math.max(0, Math.min(total - 1, i))));
  };

  return (
    <Screen
      top={
        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between">
            <span className="text-callout text-ink-muted tabular">
              {t('practice.position', { n: index + 1, total })}
            </span>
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
          <Progress value={answered} max={total} label={t('exam.answered', { answered, total })} />
        </div>
      }
      actions={
        confirm || left === 0 ? (
          <>
            <p className="text-callout text-ink">
              {left === 0 ? t('exam.time_up') : t('exam.confirm', { count: total - answered })}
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
        ) : (
          <div className="flex gap-2">
            {!linear && (
              <Button
                variant="secondary"
                block={false}
                aria-label={t('exam.previous')}
                disabled={index === 0}
                onClick={() => go(index - 1)}
              >
                <ChevronLeft size={24} strokeWidth={1.75} aria-hidden="true" />
              </Button>
            )}
            <Button className="flex-1" onClick={() => (last ? setConfirm(true) : go(index + 1))}>
              {last ? t('exam.finish') : t('exam.next_question')}
              {!last && <ChevronRight size={20} strokeWidth={1.75} aria-hidden="true" />}
            </Button>
          </div>
        )
      }
    >
      {submit.isError && (
        <StatusBanner kind={navigator.onLine ? 'error' : 'offline'} onRetry={send} />
      )}
      <QuestionCard
        key={question.item}
        question={question}
        exam
        selected={exam.answers[question.item] ?? null}
        feedback={null}
        onSelect={(label) => setExam(answerExam(uuid, question.item, label))}
      />
      {!linear && (
        <nav aria-label={t('exam.grid')} className="grid grid-cols-8 gap-2">
          {exam.questions.map((q, i) => (
            <button
              key={q.item}
              type="button"
              aria-current={i === index ? 'step' : undefined}
              aria-label={t('exam.goto', { n: i + 1 })}
              onClick={() => go(i)}
              className={cx(
                'min-h-12 rounded-sm text-callout tabular',
                i === index
                  ? 'bg-accent text-on-accent'
                  : exam.answers[q.item]
                    ? 'bg-accent-soft text-ink'
                    : 'bg-surface text-ink-muted',
              )}
            >
              {i + 1}
            </button>
          ))}
        </nav>
      )}
    </Screen>
  );
}
