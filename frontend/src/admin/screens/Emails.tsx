import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { BellOff, CalendarDays, CheckCircle2, PenLine, Send } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router';
import { adminApi, query } from '../api';
import { fmtDateTime, fmtInt } from '../format';
import { NS } from '../i18n';
import type { EmailsData, MessagesPage } from '../types';
import { ColumnChart } from '../ui/charts';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Pills } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';

export function EmailsScreen() {
  const { t } = useTranslation(NS);
  const [kind, setKind] = useState('all');
  const [page, setPage] = useState(1);
  const [params] = useSearchParams();
  const sent = params.get('envoye');
  const q = useQuery({
    queryKey: ['admin', 'emails', kind, page],
    queryFn: () =>
      adminApi<EmailsData>(`/emails${query({ kind: kind === 'all' ? null : kind, page })}`),
    placeholderData: keepPreviousData,
  });

  if (q.isPending) return <PageSkeleton />;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;
  const d = q.data;
  const kindLabel = (k: string) => t(`emails.kinds.${k}`, { defaultValue: k });

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('emails.title')}>
        <KpiChip icon={Send} value={fmtInt(d.summary.today)} label={t('emails.today')} />
        <KpiChip icon={CalendarDays} value={fmtInt(d.summary.week)} label={t('emails.week')} />
      </PageHeader>

      {sent !== null && (
        <p
          role="status"
          className="flex items-center gap-2 rounded-md bg-success-soft p-4 text-callout"
        >
          <CheckCircle2 size={20} strokeWidth={1.75} className="text-success" aria-hidden="true" />
          {t('emails.queued', { count: Number(sent) })}
        </p>
      )}

      <Link
        to="/admin/emails/ecrire"
        className="inline-flex min-h-13 items-center justify-center gap-2 self-start rounded-full bg-accent px-6 text-headline text-on-accent max-sm:w-full"
      >
        <PenLine size={20} strokeWidth={1.75} aria-hidden="true" />
        {t('emails.write')}
      </Link>

      <History />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <Panel title={t('emails.chart')} className="lg:col-span-8">
          <ColumnChart
            title={t('emails.chart')}
            points={d.series.map((s) => ({ date: s.date, value: s.total }))}
          />
        </Panel>
        <Panel title={t('emails.optOut')} className="lg:col-span-4 lg:self-start">
          <p className="flex items-start gap-2 text-callout">
            <BellOff
              size={20}
              strokeWidth={1.75}
              className="shrink-0 text-ink-muted"
              aria-hidden="true"
            />
            {t('emails.optOutValue', {
              daily: d.summary.opted_out_daily,
              reminders: d.summary.opted_out_reminders,
              total: d.summary.recipients,
            })}
          </p>
        </Panel>
      </div>

      <Panel title={t('emails.journal')}>
        <Pills
          label={t('emails.kind')}
          value={kind}
          onChange={(v) => {
            setKind(v);
            setPage(1);
          }}
          options={[
            { value: 'all', label: t('common.all') },
            ...d.summary.kinds.map((k) => ({ value: k, label: kindLabel(k) })),
          ]}
        />
        {d.data.length === 0 ? (
          <EmptyState />
        ) : (
          <table className="w-full text-left text-callout">
            <thead>
              <tr className="text-caption text-ink-muted">
                <th className="pb-2 font-medium">{t('emails.col.date')}</th>
                <th className="pb-2 font-medium">{t('emails.col.kind')}</th>
                <th className="pb-2 font-medium">{t('emails.col.learner')}</th>
              </tr>
            </thead>
            <tbody>
              {d.data.map((r) => (
                <tr key={r.id} className="border-t border-line">
                  <td className="py-3 pr-3 text-caption text-ink-muted">
                    {fmtDateTime(r.created_at ?? r.sent_on)}
                  </td>
                  <td className="py-3 pr-3">{kindLabel(r.kind)}</td>
                  <td className="py-3 break-all">
                    {r.user ? (
                      <Link to={`/admin/candidats/${r.user.id}`} className="text-accent">
                        {r.user.email ?? r.user.first_name}
                      </Link>
                    ) : (
                      t('common.none')
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
        <Pager page={d.meta.page} pages={d.meta.pages} onPage={setPage} />
      </Panel>
    </>
  );
}

/** Historique des e-mails écrits par l'équipe. */
function History() {
  const { t } = useTranslation(NS);
  const [page, setPage] = useState(1);
  const q = useQuery({
    queryKey: ['admin', 'messages', page],
    queryFn: () => adminApi<MessagesPage>(`/messages${query({ page })}`),
    placeholderData: keepPreviousData,
  });
  if (q.isPending) return null;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;

  return (
    <Panel title={t('emails.history')} hint={t('emails.historyHint')}>
      {q.data.data.length === 0 ? (
        <EmptyState text={t('emails.historyEmpty')} />
      ) : (
        <ul className="flex flex-col gap-2">
          {q.data.data.map((m) => (
            <li
              key={m.id}
              className="flex flex-wrap items-center gap-3 rounded-md bg-surface p-4 transition-colors duration-[120ms] hover:bg-accent-soft"
            >
              <span className="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-bg text-accent">
                <Send size={20} strokeWidth={1.75} aria-hidden="true" />
              </span>
              <span className="flex min-w-0 flex-1 flex-col">
                <span className="truncate text-headline">{m.subject}</span>
                <span className="text-caption text-ink-muted">
                  {m.user ? m.user.email : t(`compose.groups.${m.audience}`)}
                  {' · '}
                  {t('emails.recipients', { count: m.recipients })}
                </span>
              </span>
              <span className="text-caption text-ink-muted">{fmtDateTime(m.created_at)}</span>
            </li>
          ))}
        </ul>
      )}
      <Pager page={q.data.meta.page} pages={q.data.meta.pages} onPage={setPage} />
    </Panel>
  );
}
