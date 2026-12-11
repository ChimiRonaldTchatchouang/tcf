import type { ButtonHTMLAttributes } from 'react';
import { cx } from '../lib/cx';

type Variant = 'primary' | 'secondary' | 'ghost';

interface Props extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: Variant;
  block?: boolean;
}

const variants: Record<Variant, string> = {
  primary: 'min-h-13 py-2 bg-accent text-on-accent',
  secondary: 'min-h-12 py-2 bg-surface text-ink',
  ghost: 'min-h-12 py-2 bg-transparent text-accent',
};

/** Une seule action `primary` par écran (charte). */
export function Button({ variant = 'primary', block = true, className, ...props }: Props) {
  return (
    <button
      type="button"
      className={cx(
        'inline-flex items-center justify-center gap-2 rounded-sm px-5 text-headline',
        'transition-opacity duration-[120ms] active:opacity-70',
        'disabled:cursor-not-allowed disabled:opacity-40',
        block && 'w-full',
        variants[variant],
        className,
      )}
      {...props}
    />
  );
}
