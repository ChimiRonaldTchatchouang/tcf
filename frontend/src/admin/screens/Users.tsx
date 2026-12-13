import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { ChevronRight, Users } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router';
import type { SkillCode } from '../../lib/skills';
import { adminApi, query } from '../api';
import { daysUntil, fmtDate, fmtInt, fmtRelative, nclcLabel } from '../format';
import { NS } from '../i18n';
import type { Paged, UserRow } from '../types';
import { Avatar } from '../ui/Avatar';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Pills, Select } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

const ACTIVITY = ['all', 'today', 'week', 'month', 'inactive7', 'never'] as const;
const EXAM = ['all', '30', '60', '90'] as const;
const SORT = ['recent', 'active', 'exam_date'] as const;
const STATUS = ['all', 'active', 'suspended'] as const;
const ACCESS = ['all', 'active', 'none'] as const;

export function UsersScreen() {
  const { t } = useTranslation(NS);
  const [params, setParams] = useSearchParams();
  const get = (k: string, d = 'all') => params.get(k) ?? d;
  const filters = {
    q: params.get('q') ?? '',
    activity: get('activity'),
    exam_within: get('exam_within'),
    status: get('status'),
    access: get('access'),
    sort: get('sort', 'recent'),
    page: Number(params.get('page') ?? 1),
  };
  const set = (k: string, v: string) => {
    const next = new URLSearchParams(params);
    if (v === 'all' || v === '') next.delete(k);
    else next.set(k, v);
    if (k !== 'page') next.delete('page');
    setParams(next, { replace: true });
  };

  const q = useQuery({
    queryKey: ['admin', 'users', filters],
    queryFn: () =>
      adminApi<Paged<UserRow>>(
        `/users${query({
          q: filters.q,
          activity: filters.activity === 'all' ? null : filters.activity,
          exam_within: filters.exam_within === 'all' ? null : filters.exam_within,
          status: filters.status === 'all' ? null : filters.status,
          access: filters.access === 'all' ? null : filters.access,
          sort: filters.sort,
          page: filters.page,
        })}`,
      ),
    placeholderData: keepPreviousData,
  });

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('users.title')}>
        {q.data && (
          <KpiChip icon={Users} value={fmtInt(q.data.meta.total)} label={t('users.total')} />
        )}
      </PageHeader>

      <div className="flex flex-col gap-4">
        <Pills
          label={t('users.activity')}
          value={filters.activity}
          onChange={(v) => set('activity', v)}
          tone="bg"
          options={ACTIVITY.map((v) => ({ value: v, label: t(`users.activityOptions.${v}`) }))}
        />
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:max-w-admin lg:grid-cols-4">
          <Select
            label={t('users.examWithin')}
            value={filters.exam_within}
            onChange={(v) => set('exam_within', v)}
            options={EXAM.map((v) => ({ value: v, label: t(`users.examOptions.${v}`) }))}
          />
          <Select
            label={t('users.statusFilter')}
            value={filters.status}
            onChange={(v) => set('status', v)}
            options={STATUS.map((v) => ({
              value: v,
              label: v === 'all' ? t('common.all') : t(`status.${v}`),
            }))}
          />
          <Select
            label={t('access.filter')}
            value={filters.access}
            onChange={(v) => set('access', v)}
            options={ACCESS.map((v) => ({
              value: v,
              label: v === 'all' ? t('common.all') : t(`access.status.${v}`),
            }))}
          />
          <Select
            label={t('users.sort')}
            value={filters.sort}
            onChange={(v) => set('sort', v)}
            options={SORT.map((v) => ({ value: v, label: t(`users.sortOptions.${v}`) }))}
          />
        </div>
      </div>

      {q.isPending ? (
        <PageSkeleton />
      ) : q.isError ? (
        <ErrorState onRetry={() => void q.refetch()} />
      ) : q.data.data.length === 0 ? (
        <EmptyState text={t('common.emptyFilter')} />
      ) : (
        <Panel>
          <UserTable rows={q.data.data} />
          <Pager
            page={q.data.meta.page}
            pages={q.data.meta.pages}
            onPage={(p) => set('page', String(p))}
          />
        </Panel>
      )}
    </>
  );
}

function NclcChips({ nclc }: { nclc: UserRow['nclc'] }) {
  const { t } = useTranslation(NS);
  const skills: SkillCode[] = ['co', 'ce', 'ee', 'eo'];
  const known = skills.filter((s) => nclc && s in nclc);
  if (known.length === 0) return <span className="text-ink-muted">{t('common.none')}</span>;
  return (
    <span className="flex flex-wrap gap-1">
      {known.map((s) => (
        <span key={s} className="rounded-full bg-surface px-2 py-1 text-caption tabular">
          {t(`skills.${s}.short`, { ns: 'translation' })} {nclcLabel(nclc?.[s])}
        </span>
      ))}
    </span>
  );
}

function ExamCell({ date }: { date: string | null }) {
  const { t } = useTranslation(NS);
  if (!date) return <span className="text-ink-muted">{t('common.none')}</span>;
  const days = daysUntil(date);
  return (
    <span className="flex flex-col">
      <span>{fmtDate(date)}</span>
      <span className="text-caption text-ink-muted tabular">
        {days >= 0 ? t('users.examIn', { count: days }) : t('users.examPast')}
      </span>
    </span>
  );
}

function UserTable({ rows }: { rows: UserRow[] }) {
  const { t } = useTranslation(NS);
  return (
    <>
      {/* Ordinateur : tableau. */}
      <table className="hidden w-full text-left text-callout lg:table">
        <thead>
          <tr className="text-caption text-ink-muted">
            <th className="pb-2 font-medium">{t('users.col.learner')}</th>
            <th className="pb-2 font-medium">{t('users.col.target')}</th>
            <th className="pb-2 font-medium">{t('users.col.exam')}</th>
            <th className="pb-2 font-medium">{t('users.col.nclc')}</th>
            <th className="pb-2 font-medium">{t('users.col.last')}</th>
            <th className="pb-2 font-medium">{t('access.col')}</th>
            <th className="pb-2 font-medium">{t('users.col.status')}</th>
          </tr>
        </thead>
        <tbody>
          {rows.map((u) => (
            <tr key={u.id} className="border-t border-line">
              <td className="py-3 pr-3">
                <Link to={`/admin/candidats/${u.id}`} className="flex min-h-12 items-center gap-3">
                  <Avatar name={u.first_name} />
                  <span className="flex min-w-0 flex-col">
                    <span className="text-headline">
                      {u.first_name}
                      {u.role === 'admin' && (
                        <span className="ml-2 rounded-full bg-accent-soft px-2 py-1 text-caption">
                          {t('users.admin')}
                        </span>
                      )}
                    </span>
                    <span className="truncate text-caption text-ink-muted">{u.email}</span>
                  </span>
                </Link>
              </td>
              <td className="py-3 pr-3 tabular">{t('common.nclc', { value: u.target_nclc })}</td>
              <td className="py-3 pr-3">
                <ExamCell date={u.exam_date} />
              </td>
              <td className="py-3 pr-3">
                <NclcChips nclc={u.nclc} />
              </td>
              <td className="py-3 pr-3">
                {u.last_active_at ? fmtRelative(u.last_active_at) : t('users.never')}
              </td>
              <td className="py-3 pr-3">
                <AccessTag access={u.access} />
              </td>
              <td className="py-3">
                <StatusTag status={u.status} />
              </td>
            </tr>
          ))}
        </tbody>
      </table>

      {/* Mobile : une carte par candidat. */}
      <ul className="flex flex-col gap-3 lg:hidden">
        {rows.map((u) => (
          <li key={u.id}>
            <Link
              to={`/admin/candidats/${u.id}`}
              className="flex items-center gap-3 rounded-md bg-surface p-4"
            >
              <Avatar name={u.first_name} />
              <span className="flex min-w-0 flex-1 flex-col gap-1">
                <span className="text-headline">{u.first_name}</span>
                <span className="truncate text-caption text-ink-muted">{u.email}</span>
                <span className="flex flex-wrap items-center gap-2 text-caption">
                  <StatusTag status={u.status} />
                  <AccessTag access={u.access} />
                  <span className="text-ink-muted">
                    {u.last_active_at ? fmtRelative(u.last_active_at) : t('users.never')}
                  </span>
                </span>
              </span>
              <ChevronRight
                size={20}
                strokeWidth={1.75}
                className="text-ink-muted"
                aria-hidden="true"
              />
            </Link>
          </li>
        ))}
      </ul>
    </>
  );
}

export function AccessTag({ access }: { access: UserRow['access'] }) {
  const { t } = useTranslation(NS);
  return (
    <StatusTag
      status={
        access.status === 'active' ? 'active' : access.status === 'expired' ? 'warning' : 'draft'
      }
      label={t(`access.status.${access.status}`)}
    />
  );
}
