import type { HTMLAttributes } from 'react';
import { cx } from '../lib/cx';
import { toneClass, type Tone } from '../lib/tone';

interface Props extends HTMLAttributes<HTMLDivElement> {
  /** Bloc coloré : fond doux, puis fond plein au survol (voir `toneClass`). */
  tone?: Tone;
  /** Avec `tone` : changer de couleur au survol (désactivé pour les cartes qui portent l'action principale). */
  hover?: boolean;
}

/** Profondeur par le fond : une carte est une zone `surface` ou colorée, jamais une ombre. */
export function Card({ className, tone, hover = true, ...props }: Props) {
  return (
    <div
      className={cx(
        'p-4',
        tone ? cx('rounded-lg', toneClass(tone, { hover })) : 'rounded-md bg-surface',
        className,
      )}
      {...props}
    />
  );
}
