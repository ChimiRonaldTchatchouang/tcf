import { cx } from '../lib/cx';

export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      aria-hidden="true"
      className={cx('rounded-sm bg-surface', className)}
      style={{ animation: 'cap-pulse 1.5s ease-in-out infinite' }}
    />
  );
}
