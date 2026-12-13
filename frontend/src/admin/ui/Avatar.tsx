import { cx } from '../../lib/cx';

/** Initiale du prénom dans un rond : pas de photo de candidat stockée. */
export function Avatar({ name, size = 'md' }: { name: string; size?: 'md' | 'lg' }) {
  return (
    <span
      aria-hidden="true"
      className={cx(
        'flex shrink-0 items-center justify-center rounded-full bg-accent-soft text-ink',
        size === 'lg' ? 'size-24 text-display' : 'size-12 text-headline',
      )}
    >
      {(name.trim()[0] ?? '?').toUpperCase()}
    </span>
  );
}
