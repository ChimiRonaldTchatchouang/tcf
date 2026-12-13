import i18n from '../i18n';

const locale = () => (i18n.language === 'en' ? 'en-GB' : 'fr-FR');

export const fmtInt = (n: number) => new Intl.NumberFormat(locale()).format(n);

export const fmtPct = (ratio: number | null) =>
  ratio === null
    ? '—'
    : new Intl.NumberFormat(locale(), { style: 'percent', maximumFractionDigits: 0 }).format(ratio);

export const fmtUsd = (n: number | null, digits = 2) =>
  n === null
    ? '—'
    : new Intl.NumberFormat(locale(), {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: digits,
      }).format(n);

export const fmtXaf = (n: number) =>
  `${new Intl.NumberFormat(locale(), { maximumFractionDigits: 0 }).format(n)} FCFA`;

export const fmtDate = (iso: string | null) =>
  iso
    ? new Intl.DateTimeFormat(locale(), { day: 'numeric', month: 'short', year: 'numeric' }).format(
        new Date(iso),
      )
    : '—';

export const fmtDayShort = (iso: string) =>
  new Intl.DateTimeFormat(locale(), { day: 'numeric', month: 'short' }).format(
    new Date(`${iso.slice(0, 10)}T12:00:00`),
  );

export const fmtDateTime = (iso: string | null) =>
  iso
    ? new Intl.DateTimeFormat(locale(), { dateStyle: 'medium', timeStyle: 'short' }).format(
        new Date(iso),
      )
    : '—';

/** « il y a 3 h », « dans 2 j » : arrondi à l'unité la plus parlante. */
export function fmtRelative(iso: string | null): string {
  if (!iso) return '—';
  const diff = (new Date(iso).getTime() - Date.now()) / 1000;
  const rtf = new Intl.RelativeTimeFormat(locale(), { numeric: 'auto' });
  const abs = Math.abs(diff);
  if (abs < 60) return rtf.format(Math.round(diff), 'second');
  if (abs < 3600) return rtf.format(Math.round(diff / 60), 'minute');
  if (abs < 86400) return rtf.format(Math.round(diff / 3600), 'hour');
  if (abs < 86400 * 30) return rtf.format(Math.round(diff / 86400), 'day');
  return fmtDate(iso);
}

export const daysUntil = (date: string) =>
  Math.round((new Date(`${date}T12:00:00`).getTime() - Date.now()) / 86400000);

export const nclcLabel = (n: number | null | undefined) =>
  n === null || n === undefined ? '<4' : String(n);

/** Mois court avec année (« déc. 2026 ») : axes et tableaux de la comptabilité. */
export const fmtMonth = (iso: string) =>
  new Intl.DateTimeFormat(locale(), { month: 'short', year: 'numeric' }).format(new Date(iso));
