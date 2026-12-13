import { keepPreviousData, useMutation, useQuery } from '@tanstack/react-query';
import { CheckCircle2, ShieldCheck, UserMinus } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Field } from '../../components/Field';
import { ApiError } from '../../lib/api';
import { adminApi, query } from '../api';
import { fmtDateTime, fmtRelative } from '../format';
import { NS } from '../i18n';
import type { AdminRow, AuditData } from '../types';
import { Avatar } from '../ui/Avatar';
import { CircleButton } from '../ui/CircleButton';
import { Dialog } from '../ui/Dialog';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Select } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';

export function AdminsScreen({ selfEmail }: { selfEmail: string }) {
  const { t } = useTranslation(NS);
  const [email, setEmail] = useState('');
  const [revoke, setRevoke] = useState<AdminRow | null>(null);
  const [action, setAction] = useState('all');
  const [page, setPage] = useState(1);

  const admins = useQuery({
    queryKey: ['admin', 'admins'],
    queryFn: () => adminApi<{ data: AdminRow[] }>('/admins'),
  });
  const audit = useQuery({
    queryKey: ['admin', 'audit', action, page],
    queryFn: () =>
      adminApi<AuditData>(`/audit${query({ action: action === 'all' ? null : action, page })}`),
    placeholderData: keepPreviousData,
  });
  const refresh = () => {
    void admins.refetch();
    void audit.refetch();
  };
  const add = useMutation({
    mutationFn: () => adminApi('/admins', { body: { email } }),
    onSuccess: () => {
      setEmail('');
      refresh();
    },
  });
  const remove = useMutation({
    mutationFn: (id: number) => adminApi(`/admins/${id}`, { method: 'DELETE' }),
    onSuccess: () => {
      setRevoke(null);
      refresh();
    },
  });

  if (admins.isPending) return <PageSkeleton />;
  if (admins.isError) return <ErrorState onRetry={() => void admins.refetch()} />;

  const submit = (e: FormEvent) => {
    e.preventDefault();
    add.mutate();
  };
  const label = (a: string) => t(`admins.actions.${a}`, { defaultValue: a });

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('admins.title')}>
        <KpiChip icon={ShieldCheck} value={admins.data.data.length} label={t('admins.list')} />
      </PageHeader>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <Panel title={t('admins.list')} className="lg:col-span-7">
          <ul className="flex flex-col">
            {admins.data.data.map((a) => (
              <li
                key={a.id}
                className="flex items-center gap-3 border-t border-line py-3 first:border-t-0"
              >
                <Avatar name={a.first_name} />
                <span className="flex min-w-0 flex-1 flex-col">
                  <span className="text-headline">
                    {a.first_name}
                    {a.email === selfEmail && (
                      <span className="ml-2 text-caption text-ink-muted">({t('admins.you')})</span>
                    )}
                  </span>
                  <span className="truncate text-caption text-ink-muted">{a.email}</span>
                  <span className="text-caption text-ink-muted">
                    {fmtRelative(a.last_active_at)}
                  </span>
                </span>
                {a.email !== selfEmail && (
                  <CircleButton
                    icon={UserMinus}
                    tone="danger"
                    label={t('admins.revoke', { email: a.email })}
                    onClick={() => setRevoke(a)}
                  />
                )}
              </li>
            ))}
          </ul>
        </Panel>

        <Panel
          title={t('admins.add')}
          hint={t('admins.addHint')}
          className="lg:col-span-5 lg:self-start"
        >
          <form onSubmit={submit} className="flex flex-col gap-4">
            <Field
              id="admin-add-email"
              type="email"
              label={t('admins.addEmail')}
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              error={
                add.error instanceof ApiError
                  ? add.error.fieldMessage('email')
                  : add.error
                    ? t('common.error')
                    : null
              }
              required
            />
            {add.isSuccess && (
              <p role="status" className="flex items-center gap-2 text-callout">
                <CheckCircle2
                  size={20}
                  strokeWidth={1.75}
                  className="text-success"
                  aria-hidden="true"
                />
                {t('admins.added')}
              </p>
            )}
            <button
              type="submit"
              disabled={add.isPending}
              className="min-h-13 w-full rounded-full bg-accent px-6 text-headline text-on-accent disabled:opacity-40"
            >
              {t('admins.addButton')}
            </button>
          </form>
        </Panel>
      </div>

      <Panel
        title={t('admins.audit')}
        hint={t('admins.auditHint')}
        actions={
          audit.data && (
            <Select
              label={t('admins.action')}
              value={action}
              onChange={(v) => {
                setAction(v);
                setPage(1);
              }}
              options={[
                { value: 'all', label: t('admins.allActions') },
                ...audit.data.actions.map((a) => ({ value: a, label: label(a) })),
              ]}
            />
          )
        }
      >
        {audit.isPending ? null : audit.isError ? (
          <ErrorState onRetry={() => void audit.refetch()} />
        ) : audit.data.data.length === 0 ? (
          <EmptyState />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[560px] text-left text-callout">
              <thead>
                <tr className="text-caption text-ink-muted">
                  <th className="pb-2 font-medium">{t('admins.col.when')}</th>
                  <th className="pb-2 font-medium">{t('admins.col.who')}</th>
                  <th className="pb-2 font-medium">{t('admins.col.action')}</th>
                  <th className="pb-2 font-medium">{t('admins.col.target')}</th>
                </tr>
              </thead>
              <tbody>
                {audit.data.data.map((l) => (
                  <tr key={l.id} className="border-t border-line">
                    <td className="py-3 pr-3 text-caption text-ink-muted">
                      {fmtDateTime(l.created_at)}
                    </td>
                    <td className="py-3 pr-3 break-all">{l.admin ?? t('admins.console')}</td>
                    <td className="py-3 pr-3">{label(l.action)}</td>
                    <td className="py-3 break-all text-ink-muted">
                      {l.target_label ?? l.target_id ?? t('common.none')}
                      {typeof l.meta?.count === 'number' && ` (${l.meta.count})`}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {audit.data && (
          <Pager page={audit.data.meta.page} pages={audit.data.meta.pages} onPage={setPage} />
        )}
      </Panel>

      <Dialog
        open={revoke !== null}
        title={t('admins.revokeTitle', { email: revoke?.email ?? '' })}
        confirmLabel={t('admins.revoke', { email: revoke?.email ?? '' })}
        danger
        busy={remove.isPending}
        onConfirm={() => revoke && remove.mutate(revoke.id)}
        onClose={() => setRevoke(null)}
      >
        <p className="text-body">{t('admins.revokeText')}</p>
      </Dialog>
    </>
  );
}
