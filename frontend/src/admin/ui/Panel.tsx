import type { ReactNode } from 'react';
import { cx } from '../../lib/cx';

/** Bloc du tableau de bord : fond `bg` posé sur la page `surface`, grands coins, aucune ombre. */
export function Panel({
  title,
  hint,
  actions,
  className,
  children,
  tone = 'bg',
}: {
  title?: ReactNode;
  hint?: ReactNode;
  actions?: ReactNode;
  className?: string;
  children: ReactNode;
  tone?: 'bg' | 'ink' | 'soft';
}) {
  const tones = {
    bg: 'bg-bg text-ink',
    ink: 'bg-ink text-bg',
    soft: 'bg-accent-soft text-ink',
  };
  return (
    <section className={cx('flex flex-col gap-4 rounded-lg p-5', tones[tone], className)}>
      {(title || actions) && (
        <header className="flex flex-wrap items-start justify-between gap-3">
          <div className="flex min-w-0 flex-1 basis-56 flex-col gap-1">
            {title && <h2 className="text-headline">{title}</h2>}
            {hint && (
              <p className={cx('text-callout', tone === 'ink' ? 'opacity-80' : 'text-ink-muted')}>
                {hint}
              </p>
            )}
          </div>
          {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
        </header>
      )}
      {children}
    </section>
  );
}
