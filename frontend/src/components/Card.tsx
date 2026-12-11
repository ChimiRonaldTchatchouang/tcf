import type { HTMLAttributes } from 'react';
import { cx } from '../lib/cx';

/** Profondeur par le fond : une carte est une zone `surface`, jamais une ombre. */
export function Card({ className, ...props }: HTMLAttributes<HTMLDivElement>) {
  return <div className={cx('rounded-md bg-surface p-4', className)} {...props} />;
}
