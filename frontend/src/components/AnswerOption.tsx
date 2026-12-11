import { CheckCircle2, XCircle } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cx } from '../lib/cx';

export type AnswerState = 'idle' | 'selected' | 'correct' | 'wrong';

interface Props {
  letter: string;
  text: string;
  state?: AnswerState;
  disabled?: boolean;
  onSelect?: () => void;
}

const styles: Record<AnswerState, string> = {
  idle: 'border-line bg-bg',
  selected: 'border-accent bg-accent-soft',
  correct: 'border-success bg-success-soft',
  wrong: 'border-danger bg-danger-soft',
};

/** La couleur ne porte jamais seule le sens : icône + mot pour juste / faux. */
export function AnswerOption({ letter, text, state = 'idle', disabled, onSelect }: Props) {
  const { t } = useTranslation();
  return (
    <button
      type="button"
      aria-pressed={state === 'selected'}
      disabled={disabled}
      onClick={onSelect}
      className={cx(
        'flex min-h-12 w-full items-center gap-3 rounded-sm border-2 px-4 py-3 text-left text-body text-ink',
        'transition-colors duration-[120ms]',
        styles[state],
      )}
    >
      <span className="text-headline text-ink-muted" aria-hidden="true">
        {letter}
      </span>
      <span className="flex-1">{text}</span>
      {state === 'correct' && (
        <span className="flex items-center gap-1 text-caption text-success">
          <CheckCircle2 size={20} strokeWidth={1.75} aria-hidden="true" />
          {t('answer.correct')}
        </span>
      )}
      {state === 'wrong' && (
        <span className="flex items-center gap-1 text-caption text-danger">
          <XCircle size={20} strokeWidth={1.75} aria-hidden="true" />
          {t('answer.wrong')}
        </span>
      )}
    </button>
  );
}
