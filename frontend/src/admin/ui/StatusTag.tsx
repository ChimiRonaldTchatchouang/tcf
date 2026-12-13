import {
  AlertTriangle,
  CheckCircle2,
  CircleDashed,
  Clock,
  Loader,
  PauseCircle,
  XCircle,
  type LucideIcon,
} from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cx } from '../../lib/cx';
import { NS } from '../i18n';

const MAP: Record<string, { icon: LucideIcon; tone: string }> = {
  active: { icon: CheckCircle2, tone: 'text-success' },
  published: { icon: CheckCircle2, tone: 'text-success' },
  done: { icon: CheckCircle2, tone: 'text-success' },
  suspended: { icon: PauseCircle, tone: 'text-warning' },
  draft: { icon: CircleDashed, tone: 'text-ink-muted' },
  pending: { icon: Clock, tone: 'text-ink-muted' },
  queued: { icon: Clock, tone: 'text-ink-muted' },
  grading: { icon: Loader, tone: 'text-accent' },
  failed: { icon: XCircle, tone: 'text-danger' },
  warning: { icon: AlertTriangle, tone: 'text-warning' },
};

/** Statut : toujours une icône et un mot ; la couleur ne porte jamais seule le sens. */
export function StatusTag({ status, label }: { status: string; label?: string }) {
  const { t } = useTranslation(NS);
  const { icon: Icon, tone } = MAP[status] ?? MAP.pending!;
  return (
    <span className="inline-flex items-center gap-1 text-callout text-ink">
      <Icon size={20} strokeWidth={1.75} className={cx('shrink-0', tone)} aria-hidden="true" />
      {label ?? t(`status.${status}`, { defaultValue: status })}
    </span>
  );
}
