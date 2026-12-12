import { useTranslation } from 'react-i18next';
import { cx } from '../../lib/cx';
import { countWords } from '../../lib/words';

interface Props {
  id: string;
  value: string;
  min: number;
  max: number;
  onChange: (text: string) => void;
  rows?: number;
}

/** Zone de rédaction avec compteur de mots et bornes de la tâche. Correcteur du navigateur coupé (comme à l'examen). */
export function Editor({ id, value, min, max, onChange, rows = 12 }: Props) {
  const { t } = useTranslation();
  const words = countWords(value);
  const inRange = words >= min && words <= max;
  return (
    <div className="flex flex-col gap-2">
      <label htmlFor={id} className="text-headline text-ink">
        {t('writing.your_text', { min, max })}
      </label>
      <textarea
        id={id}
        lang="fr"
        rows={rows}
        spellCheck={false}
        autoCorrect="off"
        autoCapitalize="sentences"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="rounded-sm border-2 border-line bg-bg p-4 text-body text-ink focus:border-accent"
        aria-describedby={`${id}-count`}
      />
      <p
        id={`${id}-count`}
        aria-live="polite"
        className={cx(
          'text-caption tabular',
          inRange ? 'text-success' : 'text-ink-muted',
          words > max && 'text-warning',
        )}
      >
        {t('writing.count', { count: words, min, max })}
        {words > max ? ` · ${t('writing.too_long')}` : ''}
      </p>
    </div>
  );
}
