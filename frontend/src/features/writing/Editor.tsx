import { useLayoutEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from '../../lib/cx';
import { countWords, limitWords } from '../../lib/words';
import { SpecialChars } from './SpecialChars';

interface Props {
  id: string;
  value: string;
  min: number;
  max: number;
  onChange: (text: string) => void;
  rows?: number;
  /** Libellé de la zone ; par défaut « Ton texte (min à max mots) ». */
  label?: string;
}

/**
 * Zone de rédaction : palette de caractères spéciaux à côté, compteur de mots en direct,
 * et saisie bloquée au-delà du nombre de mots autorisé. Correcteur du navigateur coupé (comme à l'examen).
 */
export function Editor({ id, value, min, max, onChange, rows = 12, label }: Props) {
  const { t } = useTranslation();
  const ref = useRef<HTMLTextAreaElement>(null);
  const caret = useRef(-1);
  const [blocked, setBlocked] = useState(false);
  const [, rerender] = useState(0);
  const words = countWords(value);
  const inRange = words >= min && words <= max;

  // Replace le curseur après une insertion ou une saisie refusée.
  useLayoutEffect(() => {
    const box = ref.current;
    if (box && caret.current >= 0) {
      box.setSelectionRange(caret.current, caret.current);
      caret.current = -1;
    }
  });

  function apply(next: string, at: number) {
    const res = limitWords(value, next, max);
    setBlocked(res.blocked);
    caret.current = res.blocked ? res.caret : at;
    if (res.text !== value) onChange(res.text);
    else rerender((n) => n + 1);
  }

  function insert(char: string) {
    const box = ref.current;
    const start = box?.selectionStart ?? value.length;
    const end = box?.selectionEnd ?? value.length;
    apply(value.slice(0, start) + char + value.slice(end), start + char.length);
    box?.focus();
  }

  return (
    <div className="flex flex-col gap-2">
      <label htmlFor={id} className="text-headline text-ink">
        {label ?? t('writing.your_text', { min, max })}
      </label>
      <div className="flex flex-col gap-2 md:flex-row-reverse md:items-stretch">
        <SpecialChars controls={id} onInsert={insert} />
        <textarea
          ref={ref}
          id={id}
          lang="fr"
          rows={rows}
          spellCheck={false}
          autoCorrect="off"
          autoCapitalize="sentences"
          value={value}
          onChange={(e) => apply(e.target.value, e.target.selectionStart)}
          className="min-w-0 flex-1 rounded-sm border-2 border-line bg-bg p-4 text-body text-ink focus:border-accent"
          aria-describedby={`${id}-count`}
        />
      </div>
      <p
        id={`${id}-count`}
        aria-live="polite"
        className={cx(
          'text-caption tabular',
          inRange ? 'text-success' : 'text-ink-muted',
          (words > max || blocked) && 'text-warning',
        )}
      >
        {t('writing.count', { count: words, min, max })}
        {words > max ? ` · ${t('writing.too_long')}` : ''}
        {blocked && words <= max ? ` · ${t('writing.limit_reached', { max })}` : ''}
      </p>
    </div>
  );
}
