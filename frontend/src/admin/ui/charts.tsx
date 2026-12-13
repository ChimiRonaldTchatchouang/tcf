import { useEffect, useRef, useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { cx } from '../../lib/cx';
import { fmtDayShort, fmtInt } from '../format';
import { NS } from '../i18n';

/**
 * Graphiques faits main (aucune bibliothèque) : une série par graphique, un seul axe,
 * traits fins, grille discrète, info-bulle au survol et vue en tableau. Couleur = token de la charte.
 */

type Point = {
  date: string;
  value: number;
  /** Libellé affiché à la place de la date (ex. un mois). */ label?: string;
};
type Tone = 'accent' | 'skill-co' | 'skill-ce' | 'skill-ee' | 'skill-eo';

const STROKE: Record<Tone, string> = {
  accent: 'stroke-accent',
  'skill-co': 'stroke-skill-co',
  'skill-ce': 'stroke-skill-ce',
  'skill-ee': 'stroke-skill-ee',
  'skill-eo': 'stroke-skill-eo',
};
const FILL: Record<Tone, string> = {
  accent: 'fill-accent',
  'skill-co': 'fill-skill-co',
  'skill-ce': 'fill-skill-ce',
  'skill-ee': 'fill-skill-ee',
  'skill-eo': 'fill-skill-eo',
};

const PAD = { top: 24, right: 12, bottom: 28, left: 8 };

function useWidth() {
  const ref = useRef<HTMLDivElement>(null);
  const [width, setWidth] = useState(600);
  useEffect(() => {
    const el = ref.current;
    if (!el || typeof ResizeObserver === 'undefined') return;
    const ro = new ResizeObserver(
      ([entry]) => entry && setWidth(Math.max(240, entry.contentRect.width)),
    );
    ro.observe(el);
    return () => ro.disconnect();
  }, []);
  return [ref, width] as const;
}

/** Bornes « propres » de l'axe : 0 à un multiple lisible du maximum. */
function niceMax(max: number): number {
  if (max <= 0) return 4;
  const pow = 10 ** Math.floor(Math.log10(max / 4));
  const step = [1, 2, 2.5, 5, 10].find((s) => s * pow * 4 >= max) ?? 10;
  const nice = step * pow * 4;
  // Les comptes (entiers) gardent au moins 0, 2, 4 ; les montants peuvent descendre sous 1.
  return max >= 1 ? Math.max(4, nice) : nice;
}

function Frame({
  title,
  points,
  format,
  children,
}: {
  title: string;
  points: Point[];
  format: (n: number) => string;
  children: ReactNode;
}) {
  const { t } = useTranslation(NS);
  return (
    <figure className="flex flex-col gap-2">
      <figcaption className="sr-only">{title}</figcaption>
      {children}
      <details className="text-callout">
        <summary className="min-h-12 cursor-pointer content-center text-accent">
          {t('common.showData')}
        </summary>
        <div className="max-h-64 overflow-auto">
          <table className="w-full text-left tabular">
            <thead>
              <tr className="text-caption text-ink-muted">
                <th className="py-1">{t('common.date')}</th>
                <th className="py-1 text-right">{title}</th>
              </tr>
            </thead>
            <tbody>
              {points.map((p) => (
                <tr key={p.date} className="border-t border-line">
                  <td className="py-1">{p.label ?? fmtDayShort(p.date)}</td>
                  <td className="py-1 text-right">{format(p.value)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </details>
    </figure>
  );
}

function Axes({
  width,
  max,
  format,
  H,
}: {
  width: number;
  max: number;
  format: (n: number) => string;
  H: number;
}) {
  const ticks = [0, max / 2, max];
  const y = (v: number) => PAD.top + (H - PAD.top - PAD.bottom) * (1 - v / max);
  return (
    <g aria-hidden="true">
      {ticks.map((v) => (
        <g key={v}>
          <line
            x1={PAD.left}
            x2={width - PAD.right}
            y1={y(v)}
            y2={y(v)}
            className="stroke-line"
            strokeWidth={1}
          />
          <text
            x={PAD.left}
            y={y(v) - 6}
            textAnchor="start"
            className="fill-ink-muted text-caption tabular"
          >
            {format(v)}
          </text>
        </g>
      ))}
    </g>
  );
}

function XLabels({ points, x, H }: { points: Point[]; x: (i: number) => number; H: number }) {
  if (points.length === 0) return null;
  const idx = [...new Set([0, Math.floor((points.length - 1) / 2), points.length - 1])];
  return (
    <g aria-hidden="true">
      {idx.map((i) => (
        <text
          key={i}
          x={x(i)}
          y={H - 8}
          textAnchor={i === 0 ? 'start' : i === points.length - 1 ? 'end' : 'middle'}
          className="fill-ink-muted text-caption"
        >
          {points[i]!.label ?? fmtDayShort(points[i]!.date)}
        </text>
      ))}
    </g>
  );
}

function Tooltip({
  left,
  point,
  format,
}: {
  left: number;
  point: Point;
  format: (n: number) => string;
}) {
  return (
    <div
      role="status"
      className="pointer-events-none absolute top-0 -translate-x-1/2 rounded-sm bg-ink px-3 py-2 text-caption text-bg shadow-float"
      style={{ left }}
    >
      <span className="block">{point.label ?? fmtDayShort(point.date)}</span>
      <span className="block text-headline tabular">{format(point.value)}</span>
    </div>
  );
}

export function LineChart({
  title,
  points,
  tone = 'accent',
  format = fmtInt,
  height: H = 220,
}: {
  title: string;
  points: Point[];
  tone?: Tone;
  format?: (n: number) => string;
  height?: number;
}) {
  const [ref, width] = useWidth();
  const [hover, setHover] = useState<number | null>(null);
  const max = niceMax(Math.max(0, ...points.map((p) => p.value)));
  const inner = width - PAD.left - PAD.right;
  const x = (i: number) =>
    PAD.left + (points.length <= 1 ? inner / 2 : (inner * i) / (points.length - 1));
  const y = (v: number) => PAD.top + (H - PAD.top - PAD.bottom) * (1 - v / max);
  const path = points.map((p, i) => `${i ? 'L' : 'M'}${x(i)},${y(p.value)}`).join(' ');
  const area = points.length ? `${path} L${x(points.length - 1)},${y(0)} L${x(0)},${y(0)} Z` : '';
  const last = points.length - 1;

  return (
    <Frame title={title} points={points} format={format}>
      <div ref={ref} className="relative">
        <svg
          width={width}
          height={H}
          role="img"
          aria-label={title}
          onPointerMove={(e) => {
            const box = e.currentTarget.getBoundingClientRect();
            const i = Math.round(((e.clientX - box.left - PAD.left) / inner) * last);
            setHover(Math.max(0, Math.min(last, i)));
          }}
          onPointerLeave={() => setHover(null)}
        >
          <Axes width={width} max={max} format={format} H={H} />
          <path d={area} className={FILL[tone]} opacity={0.1} />
          <path
            d={path}
            fill="none"
            className={STROKE[tone]}
            strokeWidth={2}
            strokeLinejoin="round"
            strokeLinecap="round"
          />
          {hover !== null && (
            <line
              x1={x(hover)}
              x2={x(hover)}
              y1={PAD.top}
              y2={H - PAD.bottom}
              className="stroke-ink-muted"
              strokeWidth={1}
            />
          )}
          {last >= 0 && (
            <circle
              cx={x(hover ?? last)}
              cy={y(points[hover ?? last]!.value)}
              r={5}
              className={cx(FILL[tone], 'stroke-bg')}
              strokeWidth={2}
            />
          )}
          <XLabels points={points} x={x} H={H} />
        </svg>
        {hover !== null && <Tooltip left={x(hover)} point={points[hover]!} format={format} />}
      </div>
    </Frame>
  );
}

export function ColumnChart({
  title,
  points,
  tone = 'accent',
  format = fmtInt,
  height: H = 220,
}: {
  title: string;
  points: Point[];
  tone?: Tone;
  format?: (n: number) => string;
  height?: number;
}) {
  const [ref, width] = useWidth();
  const [hover, setHover] = useState<number | null>(null);
  const max = niceMax(Math.max(0, ...points.map((p) => p.value)));
  const inner = width - PAD.left - PAD.right;
  const slot = inner / Math.max(1, points.length);
  const bar = Math.max(2, Math.min(24, slot - 2));
  const x = (i: number) => PAD.left + slot * i + slot / 2;
  const y = (v: number) => PAD.top + (H - PAD.top - PAD.bottom) * (1 - v / max);
  const base = y(0);

  return (
    <Frame title={title} points={points} format={format}>
      <div ref={ref} className="relative">
        <svg
          width={width}
          height={H}
          role="img"
          aria-label={title}
          onPointerLeave={() => setHover(null)}
        >
          <Axes width={width} max={max} format={format} H={H} />
          {points.map((p, i) => {
            const top = y(p.value);
            const h = base - top;
            const r = Math.min(4, h, bar / 2);
            const left = x(i) - bar / 2;
            // Bout arrondi côté donnée, carré sur la ligne de base.
            const d =
              h <= 0
                ? ''
                : `M${left},${base} V${top + r} Q${left},${top} ${left + r},${top} H${left + bar - r} Q${left + bar},${top} ${left + bar},${top + r} V${base} Z`;
            return (
              <g key={p.date} onPointerEnter={() => setHover(i)}>
                <rect
                  x={x(i) - slot / 2}
                  y={PAD.top}
                  width={slot}
                  height={base - PAD.top}
                  fill="transparent"
                />
                <path
                  d={d}
                  className={FILL[tone]}
                  opacity={hover === null || hover === i ? 1 : 0.5}
                />
              </g>
            );
          })}
          <XLabels points={points} x={x} H={H} />
        </svg>
        {hover !== null && <Tooltip left={x(hover)} point={points[hover]!} format={format} />}
      </div>
    </Frame>
  );
}

/** Barre de progression fine (part atteinte), toujours accompagnée de son libellé chiffré. */
export function Meter({
  ratio,
  tone = 'accent',
  label,
}: {
  ratio: number;
  tone?: Tone;
  label: string;
}) {
  const bg: Record<Tone, string> = {
    accent: 'bg-accent',
    'skill-co': 'bg-skill-co',
    'skill-ce': 'bg-skill-ce',
    'skill-ee': 'bg-skill-ee',
    'skill-eo': 'bg-skill-eo',
  };
  const pct = Math.round(Math.max(0, Math.min(1, ratio)) * 100);
  return (
    <div className="flex flex-col gap-2">
      <div
        role="meter"
        aria-valuemin={0}
        aria-valuemax={100}
        aria-valuenow={pct}
        aria-label={label}
        className="h-2 overflow-hidden rounded-full bg-surface"
      >
        <div className={cx('h-full rounded-full', bg[tone])} style={{ width: `${pct}%` }} />
      </div>
      <span className="text-caption text-ink-muted tabular">{label}</span>
    </div>
  );
}
