import type { LucideIcon } from 'lucide-react';
import type { ButtonHTMLAttributes } from 'react';
import { Link } from 'react-router';
import { cx } from '../../lib/cx';

const base =
  'inline-flex size-12 shrink-0 items-center justify-center rounded-full transition-opacity duration-[120ms] active:opacity-70 disabled:cursor-not-allowed disabled:opacity-40';

const tones = {
  surface: 'bg-surface text-ink',
  bg: 'bg-bg text-ink',
  ink: 'bg-bg/15 text-bg',
  danger: 'bg-danger-soft text-danger',
};

type Tone = keyof typeof tones;

/** Bouton rond à icône (maquette) : l'intitulé est porté par aria-label et l'infobulle. */
export function CircleButton({
  icon: Icon,
  label,
  tone = 'surface',
  className,
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { icon: LucideIcon; label: string; tone?: Tone }) {
  return (
    <button
      type="button"
      aria-label={label}
      title={label}
      className={cx(base, tones[tone], className)}
      {...props}
    >
      <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
    </button>
  );
}

export function CircleLink({
  icon: Icon,
  label,
  to,
  tone = 'surface',
}: {
  icon: LucideIcon;
  label: string;
  to: string;
  tone?: Tone;
}) {
  return (
    <Link to={to} aria-label={label} title={label} className={cx(base, tones[tone])}>
      <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
    </Link>
  );
}
