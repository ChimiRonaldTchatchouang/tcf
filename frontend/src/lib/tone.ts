import { cx } from './cx';

/** Tons de la charte (ADR 0010, 0011) : fond doux `*-soft`, fond plein `*-deep` au survol. */
export type Tone = 'accent' | 'sun' | 'co' | 'ce' | 'ee' | 'eo';

const TONES: Record<Tone, string> = {
  accent: 'tone-accent',
  sun: 'tone-sun',
  co: 'tone-co',
  ce: 'tone-ce',
  ee: 'tone-ee',
  eo: 'tone-eo',
};

/**
 * Classes d'un bloc coloré. `hover` : fond plein au survol et au focus clavier.
 * `press` : bloc entièrement cliquable (léger enfoncement au toucher).
 * `row` : ligne d'une liste colorée (pas de soulèvement au survol).
 */
export function toneClass(tone: Tone, { hover = true, press = false, row = false } = {}): string {
  return cx('tone', TONES[tone], hover && 'tone-hover', press && 'tone-press', row && 'tone-row');
}
