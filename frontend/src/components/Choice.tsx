import type { ReactNode } from 'react';
import { cx } from '../lib/cx';

interface Props {
  selected: boolean;
  disabled?: boolean;
  onSelect: () => void;
  children: ReactNode;
  hint?: ReactNode;
}

/** Option de formulaire (puce ou carte) : sélection signalée par la bordure, le fond et aria-pressed. */
export function Choice({ selected, disabled, onSelect, children, hint }: Props) {
  return (
    <button
      type="button"
      aria-pressed={selected}
      disabled={disabled}
      onClick={onSelect}
      className={cx(
        'flex min-h-12 flex-1 flex-col items-start justify-center rounded-sm border-2 px-4 py-2 text-left',
        selected ? 'border-accent bg-accent-soft' : 'border-line bg-bg',
        disabled && 'cursor-not-allowed opacity-50',
      )}
    >
      <span className="text-headline text-ink">{children}</span>
      {hint && <span className="text-caption text-ink-muted">{hint}</span>}
    </button>
  );
}
