import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Progress } from '../components/Progress';
import { Screen } from '../components/Screen';
import type { Feedback, Label } from '../features/diagnostic/types';
import { QuestionCard } from '../features/diagnostic/QuestionCard';
import {
  finishLocal,
  getSession,
  recordAnswer,
  syncPractice,
  uuid,
} from '../features/practice/store';
import { playFeedback } from '../lib/feedback';
import { stopSpeech } from '../lib/speech';

/** Séance d'entraînement : feedback immédiat, réponses gardées en local puis envoyées en lot. */
export function PracticeSession() {
  const { t } = useTranslation();
  const { uuid: id = '' } = useParams();
  const navigate = useNavigate();
  const [local, setLocal] = useState(() => getSession(id));
  const [selected, setSelected] = useState<Label | null>(null);
  const [feedback, setFeedback] = useState<Feedback | null>(null);
  const shownAt = useRef<number | null>(null);
  useEffect(() => {
    shownAt.current ??= Date.now();
  });

  if (!local) return <Navigate to="/entrainement" replace />;
  if (local.finished) return <Navigate to={`/seance/${id}/bilan`} replace />;

  const index = Math.min(local.answers.length, local.questions.length - 1);
  const question = local.questions[feedback ? local.answers.length - 1 : index]!;
  const total = local.questions.length;

  const validate = () => {
    if (!selected) return;
    stopSpeech();
    const correct = selected === question.answer;
    playFeedback(correct ? 'correct' : 'wrong');
    setLocal(
      recordAnswer(id, {
        client_uuid: uuid(),
        item: question.item,
        choice: selected,
        correct,
        time_ms: shownAt.current === null ? 0 : Date.now() - shownAt.current,
        answered_at: new Date().toISOString(),
        session: id,
      }),
    );
    setFeedback({
      item: question.item,
      correct,
      answer: question.answer,
      explanation: question.explanation,
      rule: question.rule,
    });
    // Envoi au fil de l'eau quand le réseau est là ; sinon tout part à la fin ou au retour en ligne.
    void syncPractice();
  };

  const next = () => {
    setFeedback(null);
    setSelected(null);
    shownAt.current = Date.now();
    if (local.answers.length >= total) {
      finishLocal(id);
      void syncPractice();
      navigate(`/seance/${id}/bilan`, { replace: true });
    }
  };

  const answeredCount = local.answers.length;

  return (
    <Screen
      top={
        <div className="flex items-center gap-3">
          <Button
            variant="ghost"
            block={false}
            className="min-w-12 px-0"
            aria-label={t('practice.quit')}
            onClick={() => navigate('/entrainement')}
          >
            <X size={24} strokeWidth={1.75} aria-hidden="true" />
          </Button>
          <div className="flex flex-1 flex-col gap-1">
            <span className="text-caption text-ink-muted tabular">
              {t('practice.position', {
                n: Math.min(answeredCount + (feedback ? 0 : 1), total),
                total,
              })}
            </span>
            <Progress value={answeredCount} max={total} label={t('practice.progress')} />
          </div>
        </div>
      }
      actions={
        feedback ? (
          <Button onClick={next}>
            {answeredCount >= total ? t('practice.see_summary') : t('diagnostic.continue')}
          </Button>
        ) : (
          <Button disabled={selected === null} onClick={validate}>
            {t('diagnostic.validate')}
          </Button>
        )
      }
    >
      <QuestionCard
        key={question.item}
        question={question}
        selected={feedback ? (local.answers[local.answers.length - 1]?.choice ?? null) : selected}
        feedback={feedback}
        onSelect={setSelected}
      />
    </Screen>
  );
}
