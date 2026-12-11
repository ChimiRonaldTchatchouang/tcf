import { useTranslation } from 'react-i18next';

// Cameroun d'abord, puis pays voisins et diaspora.
const PREFIXES = [
  '+237',
  '+225',
  '+221',
  '+241',
  '+242',
  '+235',
  '+236',
  '+240',
  '+33',
  '+32',
  '+1',
];

interface Props {
  prefix: string;
  number: string;
  onChange: (prefix: string, number: string) => void;
  error?: string | null;
}

export function fullPhone(prefix: string, number: string): string {
  const n = number.trim();
  return n.startsWith('+') || n.startsWith('00') ? n : `${prefix}${n.replace(/^0+/, '')}`;
}

export function PhoneInput({ prefix, number, onChange, error }: Props) {
  const { t } = useTranslation();
  return (
    <div className="flex flex-col gap-2">
      <label htmlFor="phone" className="text-headline text-ink">
        {t('account.phone')}
      </label>
      <div className="flex gap-2">
        <select
          aria-label={t('account.prefix')}
          value={prefix}
          onChange={(e) => onChange(e.target.value, number)}
          className="min-h-12 rounded-sm border-2 border-line bg-bg px-2 text-body text-ink"
        >
          {PREFIXES.map((p) => (
            <option key={p} value={p}>
              {p}
            </option>
          ))}
        </select>
        <input
          id="phone"
          type="tel"
          inputMode="tel"
          autoComplete="tel-national"
          placeholder="6XX XX XX XX"
          value={number}
          onChange={(e) => onChange(prefix, e.target.value)}
          aria-invalid={Boolean(error)}
          aria-describedby={error ? 'phone-error' : undefined}
          className="min-h-12 flex-1 rounded-sm border-2 border-line bg-bg px-4 text-body text-ink tabular"
        />
      </div>
      {error && (
        <p id="phone-error" className="text-callout text-danger">
          {error}
        </p>
      )}
    </div>
  );
}
