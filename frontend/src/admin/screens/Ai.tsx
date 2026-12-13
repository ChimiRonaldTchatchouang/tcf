import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  AlertTriangle,
  CheckCircle2,
  Coins,
  FileCheck2,
  Mic,
  Receipt,
  RotateCcw,
} from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router';
import { SKILLS } from '../../lib/skills';
import { adminApi, query, reasonOf } from '../api';
import { fmtDateTime, fmtInt, fmtRelative, fmtUsd, fmtXaf } from '../format';
import { NS } from '../i18n';
import type { AiCopy, AiOverview, Paged } from '../types';
import { ColumnChart } from '../ui/charts';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Pills } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

const STATUSES = ['pending', 'queued', 'grading', 'done', 'failed'] as const;

export function AiScreen() {
  const { t } = useTranslation(NS);
  const client = useQueryClient();
  const [kind, setKind] = useState<'ee' | 'eo'>('ee');
  const [status, setStatus] = useState<string>('failed');
  const [page, setPage] = useState(1);
  const [selected, setSelected] = useState<number[]>([]);

  const overview = useQuery({
    queryKey: ['admin', 'ai'],
    queryFn: () => adminApi<AiOverview>('/ai'),
  });
  const copies = useQuery({
    queryKey: ['admin', 'ai', 'copies', kind, status, page],
    queryFn: () =>
      adminApi<Paged<AiCopy>>(
        `/ai/submissions${query({ kind, status: status === 'all' ? null : status, page })}`,
      ),
    placeholderData: keepPreviousData,
  });
  const retry = useMutation({
    mutationFn: (body: { kind: string; ids?: number[]; all_failed?: boolean }) =>
      adminApi<{ retried: number }>('/ai/retry', { body }),
    onSuccess: () => {
      setSelected([]);
      void client.invalidateQueries({ queryKey: ['admin', 'ai'] });
    },
  });

  if (overview.isPending) return <PageSkeleton />;
  if (overview.isError) return <ErrorState onRetry={() => void overview.refetch()} />;
  const d = overview.data;
  const keyMissing = d.provider.driver === 'claude' && !d.provider.key_configured;
  const failedCount = d.queues[kind].failed ?? 0;

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('ai.title')}>
        <KpiChip
          icon={Coins}
          value={fmtUsd(d.cost.month_usd)}
          label={t('ai.monthCost')}
          badge={fmtXaf(d.cost.month_xaf)}
        />
        <KpiChip
          icon={FileCheck2}
          value={fmtInt(d.cost.copies_month)}
          label={t('ai.monthCopies')}
        />
        <KpiChip
          icon={Receipt}
          value={fmtUsd(d.cost.avg_per_copy_usd, 3)}
          label={t('ai.perCopy')}
        />
      </PageHeader>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3 [&>*]:min-w-0">
        <Panel title={t('ai.provider')}>
          {d.provider.driver !== 'claude' ? (
            <StatusTag status="pending" label={t('ai.fake')} />
          ) : d.provider.key_configured ? (
            <p className="flex items-center gap-2 text-callout">
              <CheckCircle2
                size={20}
                strokeWidth={1.75}
                className="text-success"
                aria-hidden="true"
              />
              {t('ai.keyOk')}
            </p>
          ) : (
            <p className="flex items-start gap-2 text-callout">
              <AlertTriangle
                size={20}
                strokeWidth={1.75}
                className="shrink-0 text-warning"
                aria-hidden="true"
              />
              {t('ai.keyMissing')}
            </p>
          )}
          <dl className="flex flex-col gap-2 text-callout">
            <div>
              <dt className="text-caption text-ink-muted">{t('ai.model')}</dt>
              <dd className="tabular">{d.provider.model}</dd>
            </div>
            <div>
              <dt className="text-caption text-ink-muted">{t('ai.lastSuccess')}</dt>
              <dd>{fmtRelative(d.provider.last_success_at)}</dd>
            </div>
          </dl>
          <p className="text-caption text-ink-muted">
            {t('ai.limits', { ee: d.provider.daily_limit_ee, eo: d.provider.daily_limit_eo })}
          </p>
        </Panel>

        <Panel title={t('ai.queue')}>
          {(['ee', 'eo'] as const).map((k) => {
            const Icon = SKILLS[k].icon;
            return (
              <div key={k} className="flex flex-col gap-2">
                <span className="flex items-center gap-2 text-headline">
                  <Icon
                    size={20}
                    strokeWidth={1.75}
                    className={SKILLS[k].colorClass}
                    aria-hidden="true"
                  />
                  {t(`skills.${k}.short`, { ns: 'translation' })}
                </span>
                <ul className="flex flex-wrap gap-2">
                  {STATUSES.map((s) => (
                    <li
                      key={s}
                      className="flex items-center gap-2 rounded-full bg-surface px-3 py-1 text-caption"
                    >
                      {t(`status.${s}`)}{' '}
                      <span className="text-headline tabular">{fmtInt(d.queues[k][s] ?? 0)}</span>
                    </li>
                  ))}
                </ul>
              </div>
            );
          })}
        </Panel>

        <Panel title={t('ai.reasons')}>
          {Object.keys(d.failed_reasons).length === 0 ? (
            <EmptyState text={t('ai.noReasons')} />
          ) : (
            <ul className="flex flex-col gap-2">
              {Object.entries(d.failed_reasons).map(([r, n]) => (
                <li
                  key={r}
                  className="flex items-center justify-between gap-3 rounded-md bg-surface p-3 text-callout"
                >
                  <StatusTag status="failed" label={t(`ai.reason.${r}`, { defaultValue: r })} />
                  <span className="text-headline tabular">{fmtInt(n)}</span>
                </li>
              ))}
            </ul>
          )}
          <div className="flex flex-col gap-1 border-t border-line pt-4">
            <span className="flex items-center gap-2 text-headline">
              <Mic size={20} strokeWidth={1.75} className="text-skill-eo" aria-hidden="true" />
              {t('ai.transcription')}
            </span>
            <span className="text-caption text-ink-muted tabular">
              {d.transcription.avg_confidence === null
                ? t('common.none')
                : t('ai.confidence', { value: d.transcription.avg_confidence })}
              {' · '}
              {t('ai.nearEmpty', {
                count: d.transcription.near_empty,
                total: d.transcription.total,
              })}
            </span>
          </div>
        </Panel>
      </div>

      <Panel title={t('ai.costChart')} hint={t('ai.costNote', { rate: d.cost.usd_to_xaf })}>
        <ColumnChart
          title={t('ai.costChart')}
          points={d.cost.series.map((s) => ({ date: s.date, value: s.usd }))}
          format={(n) => fmtUsd(n)}
        />
      </Panel>

      <Panel
        title={t('ai.copies')}
        actions={
          <Pills
            label={t('ai.copies')}
            value={kind}
            onChange={(v) => {
              setKind(v);
              setPage(1);
              setSelected([]);
            }}
            options={[
              { value: 'ee', label: t('skills.ee.short', { ns: 'translation' }) },
              { value: 'eo', label: t('skills.eo.short', { ns: 'translation' }) },
            ]}
          />
        }
      >
        <Pills
          label={t('ai.col.status')}
          value={status}
          onChange={(v) => {
            setStatus(v);
            setPage(1);
            setSelected([]);
          }}
          options={[
            { value: 'all', label: t('common.all') },
            ...STATUSES.map((s) => ({ value: s, label: t(`status.${s}`) })),
          ]}
        />
        {copies.isPending ? null : copies.isError ? (
          <ErrorState onRetry={() => void copies.refetch()} />
        ) : copies.data.data.length === 0 ? (
          <EmptyState text={t('common.emptyFilter')} />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[640px] text-left text-callout">
              <thead>
                <tr className="text-caption text-ink-muted">
                  <th className="w-12 pb-2" />
                  <th className="pb-2 font-medium">{t('ai.col.copy')}</th>
                  <th className="pb-2 font-medium">{t('ai.col.learner')}</th>
                  <th className="pb-2 font-medium">{t('ai.col.status')}</th>
                  <th className="pb-2 text-right font-medium">{t('ai.col.score')}</th>
                  <th className="pb-2 text-right font-medium">{t('ai.col.cost')}</th>
                  <th className="pb-2 text-right font-medium">{t('ai.col.date')}</th>
                </tr>
              </thead>
              <tbody>
                {copies.data.data.map((c) => (
                  <tr key={c.id} className="border-t border-line">
                    <td className="py-2">
                      {c.status === 'failed' && (
                        <label className="flex size-12 items-center justify-center">
                          <input
                            type="checkbox"
                            className="size-5 accent-accent"
                            aria-label={t('ai.select', { id: c.id })}
                            checked={selected.includes(c.id)}
                            onChange={(e) =>
                              setSelected((s) =>
                                e.target.checked ? [...s, c.id] : s.filter((x) => x !== c.id),
                              )
                            }
                          />
                        </label>
                      )}
                    </td>
                    <td className="py-2 pr-3">
                      <span className="block tabular">#{c.id}</span>
                      <span className="text-caption text-ink-muted">
                        {t(`user.contexts.${c.context}`, { defaultValue: c.context })}
                        {c.task ? ` · ${c.task}` : ''}
                      </span>
                    </td>
                    <td className="py-2 pr-3">
                      {c.user ? (
                        <Link to={`/admin/candidats/${c.user.id}`} className="text-accent">
                          {c.user.email ?? c.user.first_name}
                        </Link>
                      ) : (
                        t('common.none')
                      )}
                    </td>
                    <td className="py-2 pr-3">
                      <StatusTag status={c.status} />
                      {c.error && (
                        <span className="block text-caption text-ink-muted">
                          {t(`ai.reason.${c.error}`, { defaultValue: c.error })}
                        </span>
                      )}
                    </td>
                    <td className="py-2 pr-3 text-right tabular">
                      {c.score_20 === null ? '—' : `${c.score_20}/20`}
                    </td>
                    <td className="py-2 pr-3 text-right tabular">{fmtUsd(c.usd, 3)}</td>
                    <td className="py-2 text-right text-caption text-ink-muted">
                      {fmtDateTime(c.created_at)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {copies.data && (
          <Pager page={copies.data.meta.page} pages={copies.data.meta.pages} onPage={setPage} />
        )}

        <div className="flex flex-col gap-3 border-t border-line pt-4">
          {keyMissing && (
            <p className="flex items-start gap-2 text-callout">
              <AlertTriangle
                size={20}
                strokeWidth={1.75}
                className="shrink-0 text-warning"
                aria-hidden="true"
              />
              {t('ai.retryBlocked')}
            </p>
          )}
          {retry.isSuccess && (
            <p role="status" className="flex items-center gap-2 text-callout">
              <CheckCircle2
                size={20}
                strokeWidth={1.75}
                className="text-success"
                aria-hidden="true"
              />
              {t('ai.retried', { count: retry.data.retried })}
            </p>
          )}
          {retry.isError && (
            <p role="alert" className="text-callout text-danger">
              {reasonOf(retry.error) === 'ai_key_missing'
                ? t('ai.retryBlocked')
                : t('common.error')}
            </p>
          )}
          <div className="flex flex-col gap-3 lg:flex-row lg:justify-end">
            {selected.length > 0 && (
              <button
                type="button"
                disabled={keyMissing || retry.isPending}
                onClick={() => retry.mutate({ kind, ids: selected })}
                className="inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-surface px-5 text-headline disabled:opacity-40"
              >
                <RotateCcw size={20} strokeWidth={1.75} aria-hidden="true" />
                {t('ai.retrySelected', { count: selected.length })}
              </button>
            )}
            <button
              type="button"
              disabled={keyMissing || retry.isPending || failedCount === 0}
              onClick={() => retry.mutate({ kind, all_failed: true })}
              className="inline-flex min-h-13 items-center justify-center gap-2 rounded-full bg-accent px-6 text-headline text-on-accent disabled:cursor-not-allowed disabled:opacity-40"
            >
              <RotateCcw size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('ai.retryAll')}
            </button>
          </div>
        </div>
      </Panel>
    </>
  );
}
