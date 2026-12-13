import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Check,
  Image as ImageIcon,
  Inbox,
  KeyRound,
  Mail,
  MessageCircle,
  Phone,
  Wallet,
  X,
  type LucideIcon,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router';
import { ApiError } from '../../lib/api';
import { adminApi, query } from '../api';
import { fmtDate, fmtDateTime, fmtInt } from '../format';
import { NS } from '../i18n';
import type { ContactRequestRow, RequestsPage } from '../types';
import { Dialog } from '../ui/Dialog';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Pills } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

const STATUS = ['new', 'done', 'rejected', 'all'] as const;
const KIND = ['all', 'payment', 'question', 'whatsapp'] as const;
const KIND_ICON: Record<ContactRequestRow['kind'], LucideIcon> = {
  payment: Wallet,
  question: Mail,
  whatsapp: MessageCircle,
};

/**
 * Demandes du site : preuves de paiement Orange Money (activer l'accès en un geste), questions
 * et contacts laissés à l'assistant WhatsApp.
 */
export function RequestsScreen() {
  const { t } = useTranslation(NS);
  const client = useQueryClient();
  const [params, setParams] = useSearchParams();
  const filters = {
    status: params.get('status') ?? 'new',
    kind: params.get('kind') ?? 'all',
    page: Number(params.get('page') ?? 1),
  };
  const set = (k: string, v: string) => {
    const next = new URLSearchParams(params);
    if ((k === 'status' && v === 'new') || (k === 'kind' && v === 'all')) next.delete(k);
    else next.set(k, v);
    if (k !== 'page') next.delete('page');
    setParams(next, { replace: true });
  };

  const q = useQuery({
    queryKey: ['admin', 'requests', filters],
    queryFn: () =>
      adminApi<RequestsPage>(
        `/requests${query({
          status: filters.status,
          kind: filters.kind === 'all' ? null : filters.kind,
          page: filters.page,
        })}`,
      ),
    placeholderData: keepPreviousData,
  });
  const refresh = () => {
    void client.invalidateQueries({ queryKey: ['admin', 'requests'] });
    void client.invalidateQueries({ queryKey: ['admin', 'users'] });
  };
  const pendingPayments = q.data?.counts.payment ?? 0;
  const pendingAll = Object.values(q.data?.counts ?? {}).reduce((a, b) => a + (b ?? 0), 0);

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('requests.title')}>
        {q.data && (
          <>
            <KpiChip
              icon={Wallet}
              value={fmtInt(pendingPayments)}
              label={t('requests.pendingPayments')}
            />
            <KpiChip icon={Inbox} value={fmtInt(pendingAll)} label={t('requests.pending')} />
          </>
        )}
      </PageHeader>

      <div className="flex flex-col gap-3">
        <Pills
          label={t('requests.statusLabel')}
          value={filters.status}
          onChange={(v) => set('status', v)}
          tone="bg"
          options={STATUS.map((v) => ({ value: v, label: t(`requests.statusOptions.${v}`) }))}
        />
        <Pills
          label={t('requests.kindLabel')}
          value={filters.kind}
          onChange={(v) => set('kind', v)}
          tone="bg"
          options={KIND.map((v) => ({
            value: v,
            label: v === 'all' ? t('common.all') : t(`requests.kinds.${v}`),
          }))}
        />
      </div>

      {q.isPending ? (
        <PageSkeleton />
      ) : q.isError ? (
        <ErrorState onRetry={() => void q.refetch()} />
      ) : q.data.data.length === 0 ? (
        <EmptyState
          text={filters.status === 'new' ? t('requests.empty') : t('common.emptyFilter')}
        />
      ) : (
        <>
          <ul className="grid grid-cols-1 gap-4 xl:grid-cols-2 [&>*]:min-w-0">
            {q.data.data.map((r) => (
              <RequestCard key={r.id} request={r} onDone={refresh} />
            ))}
          </ul>
          <Pager
            page={q.data.meta.page}
            pages={q.data.meta.pages}
            onPage={(p) => set('page', String(p))}
          />
        </>
      )}
    </>
  );
}

function RequestCard({ request: r, onDone }: { request: ContactRequestRow; onDone: () => void }) {
  const { t } = useTranslation(NS);
  const [dialog, setDialog] = useState<'approve' | 'reject' | null>(null);
  const [proof, setProof] = useState(false);
  const act = useMutation({
    mutationFn: (kind: 'approve' | 'done' | 'rejected' | 'new') =>
      kind === 'approve'
        ? adminApi(`/requests/${r.id}/approve`, { method: 'POST' })
        : adminApi(`/requests/${r.id}/close`, { method: 'POST', body: { status: kind } }),
    onSuccess: () => {
      setDialog(null);
      onDone();
    },
  });
  const error =
    act.error instanceof ApiError
      ? (act.error.fieldMessage() ?? t('common.error'))
      : act.error
        ? t('common.error')
        : null;
  const Icon = KIND_ICON[r.kind];
  const open = r.status === 'new';

  return (
    <li>
      <Panel className="h-full">
        <header className="flex flex-wrap items-start justify-between gap-3">
          <div className="flex min-w-0 items-center gap-3">
            <span className="flex size-12 shrink-0 items-center justify-center rounded-full bg-surface">
              <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
            </span>
            <div className="flex min-w-0 flex-col">
              <h2 className="truncate text-headline">{r.name}</h2>
              <p className="text-caption text-ink-muted">
                {t(`requests.kinds.${r.kind}`)} · {fmtDateTime(r.created_at)}
              </p>
            </div>
          </div>
          <StatusTag
            status={r.status === 'new' ? 'pending' : r.status === 'done' ? 'done' : 'failed'}
            label={t(`requests.statusOptions.${r.status}`)}
          />
        </header>

        <dl className="grid grid-cols-1 gap-3 text-callout sm:grid-cols-2">
          {r.email && <Field icon={Mail} label={t('requests.email')} value={r.email} />}
          {r.phone && <Field icon={Phone} label={t('requests.phone')} value={r.phone} />}
          {r.payer_phone && (
            <Field icon={Wallet} label={t('requests.payer')} value={r.payer_phone} />
          )}
          {r.transaction_ref && (
            <Field icon={Check} label={t('requests.ref')} value={r.transaction_ref} />
          )}
          {r.amount_xaf !== null && (
            <Field
              icon={Wallet}
              label={t('requests.amount')}
              value={`${fmtInt(r.amount_xaf)} FCFA`}
            />
          )}
        </dl>
        {r.message && (
          <p className="rounded-sm bg-surface p-3 text-body whitespace-pre-line">{r.message}</p>
        )}

        {r.kind === 'payment' && (
          <p className="text-callout">
            {r.user ? (
              <>
                {t('requests.account')}{' '}
                <Link to={`/admin/candidats/${r.user.id}`} className="text-accent underline">
                  {r.user.first_name} ({r.user.email})
                </Link>
                {' · '}
                {t(`access.status.${r.user.access.status}`)}
                {r.user.access.ends_at &&
                  ` · ${t('access.until', { date: fmtDate(r.user.access.ends_at) })}`}
              </>
            ) : (
              <span className="text-warning">{t('requests.noAccount')}</span>
            )}
          </p>
        )}

        <div className="flex flex-wrap gap-2">
          {r.has_proof && (
            <button
              type="button"
              onClick={() => setProof(true)}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-5 text-headline"
            >
              <ImageIcon size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('requests.proof')}
            </button>
          )}
          {open && r.kind === 'payment' && r.user && (
            <button
              type="button"
              onClick={() => setDialog('approve')}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-accent px-5 text-headline text-on-accent"
            >
              <KeyRound size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('requests.approve')}
            </button>
          )}
          {open && r.kind === 'payment' && (
            <button
              type="button"
              onClick={() => setDialog('reject')}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-5 text-headline"
            >
              <X size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('requests.reject')}
            </button>
          )}
          {open && r.kind !== 'payment' && (
            <button
              type="button"
              disabled={act.isPending}
              onClick={() => act.mutate('done')}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-5 text-headline"
            >
              <Check size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('requests.markDone')}
            </button>
          )}
          {!open && (
            <button
              type="button"
              disabled={act.isPending}
              onClick={() => act.mutate('new')}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-5 text-headline"
            >
              {t('requests.reopen')}
            </button>
          )}
        </div>
        {error && !dialog && (
          <p role="alert" className="text-callout text-danger">
            {error}
          </p>
        )}
      </Panel>

      <Dialog
        open={dialog !== null}
        title={t(dialog === 'reject' ? 'requests.rejectTitle' : 'requests.approveTitle', {
          name: r.user?.first_name ?? r.name,
        })}
        confirmLabel={t(dialog === 'reject' ? 'requests.reject' : 'requests.approve')}
        danger={dialog === 'reject'}
        busy={act.isPending}
        onConfirm={() => act.mutate(dialog === 'reject' ? 'rejected' : 'approve')}
        onClose={() => setDialog(null)}
      >
        <p className="text-body">
          {t(dialog === 'reject' ? 'requests.rejectText' : 'requests.approveText')}
        </p>
        {error && (
          <p role="alert" className="text-callout text-danger">
            {error}
          </p>
        )}
      </Dialog>

      {proof && <ProofDialog id={r.id} name={r.name} onClose={() => setProof(false)} />}
    </li>
  );
}

/** Capture du paiement : chargée avec la session admin (jamais servie publiquement), affichée dans une fenêtre. */
function ProofDialog({ id, name, onClose }: { id: number; name: string; onClose: () => void }) {
  const { t } = useTranslation(NS);
  const [src, setSrc] = useState<{ url: string; pdf: boolean } | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    let url: string | null = null;
    fetch(`/api/v1/admin/requests/${id}/proof`, { credentials: 'same-origin' })
      .then((res) => (res.ok ? res.blob() : Promise.reject(new Error(String(res.status)))))
      .then((blob) => {
        url = URL.createObjectURL(blob);
        setSrc({ url, pdf: blob.type === 'application/pdf' });
      })
      .catch(() => setFailed(true));
    return () => {
      if (url) URL.revokeObjectURL(url);
    };
  }, [id]);

  return (
    <Dialog
      open
      title={t('requests.proofTitle', { name })}
      confirmLabel={t('requests.close')}
      onConfirm={onClose}
      onClose={onClose}
    >
      {failed ? (
        <p role="alert" className="text-callout text-danger">
          {t('common.error')}
        </p>
      ) : !src ? (
        <div
          className="h-64 animate-pulse rounded-md bg-surface"
          aria-label={t('common.loading')}
        />
      ) : src.pdf ? (
        <a href={src.url} target="_blank" rel="noopener" className="text-accent underline">
          {t('requests.openPdf')}
        </a>
      ) : (
        <img
          src={src.url}
          alt={t('requests.proofAlt', { name })}
          className="max-h-[60dvh] w-full rounded-md object-contain"
        />
      )}
    </Dialog>
  );
}

function Field({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: string }) {
  return (
    <div className="flex min-w-0 items-start gap-2">
      <Icon
        size={20}
        strokeWidth={1.75}
        className="mt-0.5 shrink-0 text-ink-muted"
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-col">
        <dt className="text-caption text-ink-muted">{label}</dt>
        <dd className="break-words tabular">{value}</dd>
      </div>
    </div>
  );
}
