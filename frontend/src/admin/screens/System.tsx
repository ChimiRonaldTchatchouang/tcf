import { useMutation, useQuery } from '@tanstack/react-query';
import {
  AlertTriangle,
  CheckCircle2,
  Clock,
  GitCommit,
  Layers,
  RotateCcw,
  Trash2,
  XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { adminApi } from '../api';
import { fmtDateTime, fmtInt } from '../format';
import { NS } from '../i18n';
import type { SystemData } from '../types';
import { CircleButton } from '../ui/CircleButton';
import { Dialog } from '../ui/Dialog';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';

export function SystemScreen() {
  const { t } = useTranslation(NS);
  const q = useQuery({
    queryKey: ['admin', 'system'],
    queryFn: () => adminApi<SystemData>('/system'),
    refetchInterval: 60_000,
  });
  const [toDelete, setToDelete] = useState<string | null>(null);
  const job = useMutation({
    mutationFn: ({ uuid, action }: { uuid: string; action: 'retry' | 'delete' }) =>
      action === 'retry'
        ? adminApi(`/system/failed-jobs/${uuid}/retry`, { method: 'POST' })
        : adminApi(`/system/failed-jobs/${uuid}`, { method: 'DELETE' }),
    onSuccess: () => {
      setToDelete(null);
      void q.refetch();
    },
  });

  if (q.isPending) return <PageSkeleton />;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;
  const d = q.data;
  const hb = d.heartbeat;

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('system.title')}>
        <KpiChip icon={Clock} value={fmtInt(d.queue.pending)} label={t('system.queue')} />
        <KpiChip icon={XCircle} value={fmtInt(d.queue.failed)} label={t('system.failed')} />
      </PageHeader>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2 [&>*]:min-w-0">
        <Panel title={t('system.cron')} hint={t('system.cronHint')}>
          {hb.minutes_ago === null ? (
            <p className="flex items-center gap-2 text-body">
              <AlertTriangle
                size={20}
                strokeWidth={1.75}
                className="text-warning"
                aria-hidden="true"
              />
              {t('system.cronNever')}
            </p>
          ) : hb.stale ? (
            <p className="flex items-center gap-2 text-body">
              <XCircle size={20} strokeWidth={1.75} className="text-danger" aria-hidden="true" />
              {t('system.cronStale', { count: hb.minutes_ago })}
            </p>
          ) : (
            <p className="flex items-center gap-2 text-body">
              <CheckCircle2
                size={20}
                strokeWidth={1.75}
                className="text-success"
                aria-hidden="true"
              />
              {t('system.cronOk', { count: hb.minutes_ago })}
            </p>
          )}
          <p className="text-caption text-ink-muted tabular">
            {t('system.pending', { count: d.queue.pending })}
            {d.queue.oldest_minutes !== null &&
              ` · ${t('system.oldest', { count: d.queue.oldest_minutes })}`}
          </p>
        </Panel>

        <Panel tone="ink" title={t('system.version')}>
          <p className="flex items-center gap-2 text-body">
            <GitCommit size={20} strokeWidth={1.75} aria-hidden="true" />
            {d.version.revision
              ? t('system.revision', { sha: d.version.revision.slice(0, 7) })
              : t('system.noRevision')}
          </p>
          {d.version.deployed_at && (
            <p className="text-callout opacity-80">
              {t('system.deployed', { date: fmtDateTime(d.version.deployed_at) })}
            </p>
          )}
          <p className="text-caption opacity-80">
            {t('system.env', {
              env: d.version.env,
              php: d.version.php,
              laravel: d.version.laravel,
            })}
          </p>
        </Panel>
      </div>

      <Panel title={t('system.content')}>
        <p className="flex items-center gap-2 text-body">
          <Layers size={20} strokeWidth={1.75} className="text-ink-muted" aria-hidden="true" />
          {t('system.contentValue', {
            sessions: d.content.sessions,
            questions: d.content.questions,
            version: d.content.version,
          })}
        </p>
        {d.content.last_import && (
          <p className="text-caption text-ink-muted">
            {t('system.lastImport', { date: fmtDateTime(d.content.last_import) })}
          </p>
        )}
      </Panel>

      <Panel title={t('system.failed')}>
        {d.failed_jobs.length === 0 ? (
          <EmptyState text={t('system.noFailed')} />
        ) : (
          <ul className="flex flex-col">
            {d.failed_jobs.map((j) => (
              <li
                key={j.uuid}
                className="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-t-0"
              >
                <XCircle
                  size={20}
                  strokeWidth={1.75}
                  className="shrink-0 text-danger"
                  aria-hidden="true"
                />
                <span className="flex min-w-48 flex-1 flex-col">
                  <span className="text-headline">{j.name?.split('\\').pop() ?? j.queue}</span>
                  <span className="text-caption break-all text-ink-muted">{j.error}</span>
                  <span className="text-caption text-ink-muted">{fmtDateTime(j.failed_at)}</span>
                </span>
                <CircleButton
                  icon={RotateCcw}
                  label={t('system.retry')}
                  disabled={job.isPending}
                  onClick={() => job.mutate({ uuid: j.uuid, action: 'retry' })}
                />
                <CircleButton
                  icon={Trash2}
                  label={t('system.delete')}
                  tone="danger"
                  onClick={() => setToDelete(j.uuid)}
                />
              </li>
            ))}
          </ul>
        )}
      </Panel>

      <Dialog
        open={toDelete !== null}
        title={t('system.deleteTitle')}
        confirmLabel={t('system.delete')}
        danger
        busy={job.isPending}
        onConfirm={() => toDelete && job.mutate({ uuid: toDelete, action: 'delete' })}
        onClose={() => setToDelete(null)}
      >
        <p className="text-body">{t('system.deleteText')}</p>
      </Dialog>
    </>
  );
}
