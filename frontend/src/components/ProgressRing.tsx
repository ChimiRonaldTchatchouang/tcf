import type { CSSProperties } from 'react';
import { useTranslation } from 'react-i18next';
import { SKILLS, type SkillCode } from '../lib/skills';

interface Props {
  skill: SkillCode;
  value: number;
  goal?: number;
  max?: number;
  size?: number;
  /** Texte affiché au centre à la place de la valeur (ex. « <4 »). */
  label?: string;
}

const STROKE = 10;

/** Motif signature : arc épais aux bouts arrondis qui se remplit vers l'objectif (600 ms, une fois). */
export function ProgressRing({ skill, value, goal = 7, max = 10, size = 96, label }: Props) {
  const { t } = useTranslation();
  const r = (size - STROKE) / 2;
  const circumference = 2 * Math.PI * r;
  const ratio = Math.max(0, Math.min(1, value / max));
  const reached = value >= goal;
  const style = { '--ring-circumference': circumference } as CSSProperties;

  return (
    <figure className="flex flex-col items-center gap-2">
      <svg
        width={size}
        height={size}
        viewBox={`0 0 ${size} ${size}`}
        role="img"
        aria-label={t('ring.label', {
          skill: t(`skills.${skill}.short`),
          value: label ?? value,
          goal,
        })}
      >
        <circle
          cx={size / 2}
          cy={size / 2}
          r={r}
          fill="none"
          strokeWidth={STROKE}
          className="stroke-line"
        />
        <circle
          cx={size / 2}
          cy={size / 2}
          r={r}
          fill="none"
          strokeWidth={STROKE}
          strokeLinecap="round"
          strokeDasharray={circumference}
          strokeDashoffset={circumference * (1 - ratio)}
          transform={`rotate(-90 ${size / 2} ${size / 2})`}
          className={reached ? 'stroke-sun' : SKILLS[skill].strokeClass}
          style={{ ...style, animation: 'cap-ring-fill 600ms ease-out' }}
        />
        <text
          x="50%"
          y="50%"
          dominantBaseline="central"
          textAnchor="middle"
          className="fill-ink text-title-2 tabular"
        >
          {label ?? value}
        </text>
      </svg>
      <figcaption className="text-caption text-ink">{t(`skills.${skill}.short`)}</figcaption>
    </figure>
  );
}
