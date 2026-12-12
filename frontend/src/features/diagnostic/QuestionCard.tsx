import { CheckCircle2, Image as ImageIcon, XCircle } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { AnswerOption, type AnswerState } from '../../components/AnswerOption';
import { AudioPlayer } from './AudioPlayer';
import type { Feedback, Label, Question } from './types';

interface Props {
  question: Question;
  selected: Label | null;
  feedback: Feedback | null;
  onSelect: (label: Label) => void;
  /** Examen blanc : une seule écoute, lancée automatiquement. */
  exam?: boolean;
}

export function QuestionCard({ question, selected, feedback, onSelect, exam = false }: Props) {
  const { t } = useTranslation();

  const stateFor = (label: Label): AnswerState => {
    if (feedback) {
      if (label === feedback.answer) return 'correct';
      if (label === selected) return 'wrong';
      return 'idle';
    }
    return label === selected ? 'selected' : 'idle';
  };

  return (
    <div className="flex flex-col gap-4">
      {question.document?.image &&
        (question.document.image.url ? (
          <img
            src={question.document.image.url}
            alt={question.document.image.description ?? ''}
            width={800}
            height={560}
            className="h-auto w-full rounded-md bg-surface"
          />
        ) : (
          // Illustration pas encore produite : sa description tient lieu d'image.
          <figure className="flex items-start gap-3 rounded-md bg-surface p-4 text-body text-ink">
            <ImageIcon
              size={24}
              strokeWidth={1.75}
              aria-hidden="true"
              className="shrink-0 text-ink-muted"
            />
            <figcaption lang="fr">
              <span className="sr-only">{t('exam.image')} </span>
              {question.document.image.description}
            </figcaption>
          </figure>
        ))}
      {question.audio && (
        <AudioPlayer
          key={question.item}
          audio={question.audio}
          maxPlays={exam ? 1 : 2}
          autoPlay={exam}
        />
      )}
      {question.document?.text && (
        <article
          lang="fr"
          className="rounded-md bg-surface p-4 text-body whitespace-pre-line text-ink"
        >
          {question.document.title && (
            <h3 className="mb-2 text-headline">{question.document.title}</h3>
          )}
          {question.document.text}
        </article>
      )}
      <p lang="fr" className="text-headline text-ink">
        {question.stem}
      </p>
      <div className="flex flex-col gap-3" role="group" aria-label={question.stem}>
        {question.choices.map((c) => (
          <AnswerOption
            key={c.label}
            letter={c.label}
            text={c.text ?? t('exam.spoken_choice', { label: c.label })}
            state={stateFor(c.label)}
            disabled={feedback !== null}
            onSelect={() => onSelect(c.label)}
          />
        ))}
      </div>
      {feedback && (
        <section
          aria-live="polite"
          className={`flex flex-col gap-2 rounded-md p-4 ${feedback.correct ? 'bg-success-soft' : 'bg-danger-soft'}`}
        >
          <p
            className={`flex items-center gap-2 text-headline ${feedback.correct ? 'text-success' : 'text-danger'}`}
          >
            {feedback.correct ? (
              <CheckCircle2 size={24} strokeWidth={1.75} aria-hidden="true" />
            ) : (
              <XCircle size={24} strokeWidth={1.75} aria-hidden="true" />
            )}
            {feedback.correct
              ? t('answer.correct')
              : t('diagnostic.feedback.wrong', { answer: feedback.answer })}
          </p>
          {feedback.explanation && <p className="text-callout text-ink">{feedback.explanation}</p>}
          {feedback.rule && (
            <p className="text-callout text-ink-muted">
              <span className="text-ink">{t('diagnostic.feedback.rule')} </span>
              {feedback.rule}
            </p>
          )}
        </section>
      )}
    </div>
  );
}
