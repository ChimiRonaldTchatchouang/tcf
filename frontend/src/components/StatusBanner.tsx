import { AlertCircle, Lock, WifiOff } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Button } from './Button';

type Kind = 'offline' | 'error' | 'locked' | 'empty';

/** Bandeaux des états d'écran : hors ligne, erreur réseau, verrouillé, vide. */
export function StatusBanner({ kind, onRetry }: { kind: Kind; onRetry?: () => void }) {
  const { t } = useTranslation();
  const Icon = kind === 'offline' ? WifiOff : kind === 'locked' ? Lock : AlertCircle;
  const tone =
    kind === 'error' ? 'text-danger' : kind === 'offline' ? 'text-warning' : 'text-ink-muted';

  return (
    <div
      role={kind === 'error' ? 'alert' : 'status'}
      className="flex flex-col gap-3 rounded-md bg-surface p-4"
    >
      <p className="flex items-start gap-2 text-callout text-ink">
        <Icon size={20} strokeWidth={1.75} className={`shrink-0 ${tone}`} aria-hidden="true" />
        {t(`states.${kind}`)}
      </p>
      {kind === 'error' && onRetry && (
        <Button variant="ghost" onClick={onRetry}>
          {t('states.retry')}
        </Button>
      )}
    </div>
  );
}
