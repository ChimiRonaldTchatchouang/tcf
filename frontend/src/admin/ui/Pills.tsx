import { cx } from '../../lib/cx';

/** Commande segmentée (maquette « Weighted / Total ») : un seul choix actif, fond accent-soft. */
export function Pills<T extends string>({
  label,
  value,
  options,
  onChange,
  tone = 'surface',
}: {
  label: string;
  value: T;
  options: Array<{ value: T; label: string }>;
  onChange: (v: T) => void;
  tone?: 'surface' | 'bg' | 'ink';
}) {
  return (
    <div
      role="radiogroup"
      aria-label={label}
      className={cx(
        'inline-flex max-w-full gap-1 overflow-x-auto rounded-full p-1',
        tone === 'surface' ? 'bg-surface' : tone === 'bg' ? 'bg-bg' : 'bg-bg/15',
      )}
    >
      {options.map((o) => {
        const active = o.value === value;
        return (
          <button
            key={o.value}
            type="button"
            role="radio"
            aria-checked={active}
            onClick={() => onChange(o.value)}
            className={cx(
              'min-h-12 shrink-0 rounded-full px-4 text-callout whitespace-nowrap transition-colors duration-[120ms]',
              tone === 'ink'
                ? active
                  ? 'bg-bg text-ink'
                  : 'text-bg'
                : active
                  ? 'bg-accent-soft text-ink'
                  : 'text-ink-muted',
            )}
          >
            {o.label}
          </button>
        );
      })}
    </div>
  );
}

/** Liste déroulante sobre, pour les filtres à nombreux choix. */
export function Select<T extends string>({
  label,
  value,
  options,
  onChange,
}: {
  label: string;
  value: T;
  options: Array<{ value: T; label: string }>;
  onChange: (v: T) => void;
}) {
  return (
    <label className="flex flex-col gap-1 text-caption text-ink-muted">
      {label}
      <select
        value={value}
        onChange={(e) => onChange(e.target.value as T)}
        className="min-h-12 rounded-full bg-bg px-4 text-callout text-ink"
      >
        {options.map((o) => (
          <option key={o.value} value={o.value}>
            {o.label}
          </option>
        ))}
      </select>
    </label>
  );
}
