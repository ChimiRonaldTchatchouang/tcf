import { ArrowBigUp } from 'lucide-react';
import { useState, type MouseEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from '../../lib/cx';

const LETTERS = ['à', 'â', 'æ', 'ç', 'é', 'è', 'ê', 'ë', 'î', 'ï', 'ô', 'œ', 'ù', 'û', 'ü', 'ÿ'];
const SIGNS = ['«', '»', '’', '…', '€'];

interface Props {
  /** Identifiant de la zone de texte servie par la palette. */
  controls: string;
  onInsert: (char: string) => void;
}

/**
 * Palette des caractères spéciaux du français, à côté de la zone de rédaction (comme à l'examen sur ordinateur).
 * Le bouton Majuscules bascule les lettres. Le focus reste dans la zone de texte.
 */
export function SpecialChars({ controls, onInsert }: Props) {
  const { t } = useTranslation();
  const [upper, setUpper] = useState(false);
  const letters = upper ? LETTERS.map((c) => c.toLocaleUpperCase('fr')) : LETTERS;
  const key = cx(
    'flex h-12 min-w-12 shrink-0 items-center justify-center rounded-sm bg-surface text-body text-ink',
    'transition-transform duration-[120ms] active:scale-[0.96]',
  );
  // Empêche le bouton de prendre le focus : le curseur reste dans le texte.
  const keepFocus = (e: MouseEvent) => e.preventDefault();

  return (
    <div
      role="toolbar"
      aria-label={t('writing.chars.label')}
      aria-controls={controls}
      className={cx(
        'flex gap-2 overflow-x-auto pb-1',
        'md:grid md:w-40 md:shrink-0 md:grid-cols-3 md:content-start md:overflow-visible md:pb-0',
      )}
    >
      <button
        type="button"
        aria-pressed={upper}
        aria-label={t('writing.chars.upper')}
        title={t('writing.chars.upper')}
        onMouseDown={keepFocus}
        onClick={() => setUpper((u) => !u)}
        className={cx(key, upper && 'bg-accent text-on-accent')}
      >
        <ArrowBigUp size={20} strokeWidth={1.75} aria-hidden="true" />
      </button>
      {[...letters, ...SIGNS].map((c) => (
        <button
          key={c}
          type="button"
          lang="fr"
          aria-label={t('writing.chars.insert', { char: c })}
          onMouseDown={keepFocus}
          onClick={() => onInsert(c)}
          className={key}
        >
          {c}
        </button>
      ))}
    </div>
  );
}
