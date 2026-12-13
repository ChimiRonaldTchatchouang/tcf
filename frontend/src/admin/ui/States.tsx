import { AlertCircle, Inbox, WifiOff } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Skeleton } from '../../components/Skeleton';
import { useOnline } from '../../lib/useOnline';
import { NS } from '../i18n';

export function PageSkeleton() {
  const { t } = useTranslation(NS);
  return (
    <div className="flex flex-col gap-6" aria-busy="true" aria-label={t('common.loading')}>
      <Skeleton className="h-12 w-1/3 bg-bg" />
      <div className="grid gap-6 lg:grid-cols-3">
        <Skeleton className="h-40 bg-bg" />
        <Skeleton className="h-40 bg-bg" />
        <Skeleton className="h-40 bg-bg" />
      </div>
      <Skeleton className="h-64 bg-bg" />
    </div>
  );
}

export function ErrorState({ onRetry }: { onRetry: () => void }) {
  const { t } = useTranslation(NS);
  return (
    <div role="alert" className="flex flex-col items-start gap-3 rounded-lg bg-bg p-5">
      <p className="flex items-center gap-2 text-body">
        <AlertCircle size={20} strokeWidth={1.75} className="text-danger" aria-hidden="true" />
        {t('common.error')}
      </p>
      <button
        type="button"
        onClick={onRetry}
        className="min-h-12 rounded-full bg-surface px-5 text-headline text-accent"
      >
        {t('common.retry')}
      </button>
    </div>
  );
}

export function EmptyState({ text }: { text?: string }) {
  const { t } = useTranslation(NS);
  return (
    <p className="flex items-center gap-2 rounded-md bg-surface p-4 text-callout text-ink-muted">
      <Inbox size={20} strokeWidth={1.75} aria-hidden="true" />
      {text ?? t('common.empty')}
    </p>
  );
}

export function OfflineNote() {
  const { t } = useTranslation(NS);
  const online = useOnline();
  if (online) return null;
  return (
    <p role="status" className="flex items-center gap-2 rounded-lg bg-bg p-4 text-callout">
      <WifiOff size={20} strokeWidth={1.75} className="text-warning" aria-hidden="true" />
      {t('common.offline')}
    </p>
  );
}
