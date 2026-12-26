import { keepPreviousData, useQuery } from '@tanstack/react-query';
import {
  Banknote,
  CalendarClock,
  ChevronRight,
  Download,
  Gift,
  Mail,
  ReceiptText,
  Search,
  TrendingDown,
  TrendingUp,
  Undo2,
  type LucideIcon,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router';
import { cx } from '../../lib/cx';
import { adminApi, query } from '../api';
import { fmtDate, fmtInt, fmtMonth, fmtXaf } from '../format';
import { NS } from '../i18n';
import type { FinanceLearners, FinanceOverview, Remaining, SubscriptionsPage } from '../types';
import { Avatar } from '../ui/Avatar';
import { ColumnChart } from '../ui/charts';
import { CircleLink } from '../ui/CircleButton';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Pager } from '../ui/Pager';
import { Panel } from '../ui/Panel';
import { Pills, Select } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

type View = 'accounts' | 'subscriptions';

/** Finances : comptabilité (recettes, chiffres par apprenant, export) et abonnements en cours. */
export function FinancesScreen() {
  const { t } = useTranslation(NS);
  const [params, setParams] = useSearchParams();
  const view: View = params.get('vue') === 'abonnements' ? 'subscriptions' : 'accounts';
  const overview = useQuery({
    queryKey: ['admin', 'finances'],
    queryFn: () => adminApi<FinanceOverview>('/finances'),
  });

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('finances.title')}>
        {overview.data && (
          <>
            <KpiChip
              icon={Banknote}
              value={fmtXaf(overview.data.summary.month_xaf)}
              label={t('finances.thisMonth')}
            />
            <KpiChip
              icon={CalendarClock}
              value={fmtInt(overview.data.summary.active)}
              label={t('finances.activeSubs')}
            />
          </>
        )}
      </PageHeader>

      <Pills
        label={t('finances.viewLabel')}
        value={view}
        tone="bg"
        onChange={(v) =>
          setParams(v === 'subscriptions' ? { vue: 'abonnements' } : {}, { replace: true })
        }
        options={[
          { value: 'accounts', label: t('finances.accounts') },
          { value: 'subscriptions', label: t('finances.subscriptions') },
        ]}
      />

      {view === 'accounts' ? <Accounts overview={overview} /> : <Subscriptions />}
    </>
  );
}

function Accounts({ overview }: { overview: ReturnType<typeof useQuery<FinanceOverview>> }) {
  const { t } = useTranslation(NS);
  if (overview.isPending) return <PageSkeleton />;
  if (overview.isError) return <ErrorState onRetry={() => void overview.refetch()} />;
  const s = overview.data.summary;
  const delta = s.month_xaf - s.prev_month_xaf;

  return (
    <>
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        {/* Carte sombre (maquette) : la recette totale en grand. */}
        <Panel tone="ink" title={t('finances.total')} className="lg:col-span-5">
          <p className="text-display tabular">{fmtXaf(s.total_xaf)}</p>
          <dl className="grid grid-cols-2 gap-3">
            <div className="flex flex-col gap-1 rounded-md bg-bg/10 p-4">
              <dt className="text-caption opacity-80">{t('finances.payingLearners')}</dt>
              <dd className="text-title-2 tabular">{fmtInt(s.paying_learners)}</dd>
            </div>
            <div className="flex flex-col gap-1 rounded-md bg-bg/10 p-4">
              <dt className="text-caption opacity-80">{t('finances.perLearner')}</dt>
              <dd className="text-title-2 tabular">{fmtXaf(s.per_learner_xaf)}</dd>
            </div>
          </dl>
          <p className="text-caption opacity-80">
            {t('finances.offerNote', {
              price: fmtXaf(overview.data.offer.price_xaf),
              days: overview.data.offer.days,
            })}
          </p>
        </Panel>

        <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-7">
          <Tile
            icon={delta >= 0 ? TrendingUp : TrendingDown}
            tone="accent"
            label={t('finances.thisMonth')}
            value={fmtXaf(s.month_xaf)}
            note={t('finances.vsPrev', { amount: fmtXaf(s.prev_month_xaf) })}
          />
          <Tile
            icon={ReceiptText}
            tone="skill-ce"
            label={t('finances.passes')}
            value={fmtInt(s.passes)}
            note={t('finances.expiring', { count: s.expiring_7d })}
          />
          <Tile
            icon={Gift}
            tone="skill-eo"
            label={t('finances.offered')}
            value={fmtInt(s.offered)}
            note={t('finances.offeredNote')}
          />
          <Tile
            icon={Undo2}
            tone="skill-ee"
            label={t('finances.refunded')}
            value={fmtXaf(s.refunded_xaf)}
            note={t('finances.refundedNote', { count: s.refunded })}
          />
        </dl>
      </div>

      <Panel title={t('finances.chart')} hint={t('finances.chartHint')}>
        <ColumnChart
          title={t('finances.chart')}
          height={260}
          format={(n) => fmtXaf(n)}
          points={overview.data.series.map((m) => ({
            date: m.date,
            value: m.amount_xaf,
            label: fmtMonth(m.date),
          }))}
        />
      </Panel>

      <Learners />
    </>
  );
}

/** Carte de chiffre : pastille d'icône colorée (fond doux), libellé, valeur, précision. */
function Tile({
  icon: Icon,
  tone,
  label,
  value,
  note,
}: {
  icon: LucideIcon;
  tone: 'accent' | 'skill-ce' | 'skill-ee' | 'skill-eo';
  label: string;
  value: string;
  note: string;
}) {
  const chip = {
    accent: 'bg-accent-soft text-accent',
    'skill-ce': 'bg-surface text-skill-ce',
    'skill-ee': 'bg-surface text-skill-ee',
    'skill-eo': 'bg-surface text-skill-eo',
  }[tone];
  return (
    <div className="flex flex-col gap-3 rounded-lg bg-bg p-5">
      <span className={cx('inline-flex size-12 items-center justify-center rounded-full', chip)}>
        <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
      </span>
      <dt className="text-callout text-ink-muted">{label}</dt>
      <dd className="flex flex-col gap-1">
        <span className="text-title-2 tabular">{value}</span>
        <span className="text-caption text-ink-muted">{note}</span>
      </dd>
    </div>
  );
}

function Learners() {
  const { t } = useTranslation(NS);
  const [q, setQ] = useState('');
  const [term, setTerm] = useState('');
  const [sort, setSort] = useState<'total' | 'last' | 'passes'>('total');
  const [page, setPage] = useState(1);
  const [exporting, setExporting] = useState<'idle' | 'busy' | 'error'>('idle');
  const list = useQuery({
    queryKey: ['admin', 'finances', 'learners', term, sort, page],
    queryFn: () => adminApi<FinanceLearners>(`/finances/learners${query({ q: term, sort, page })}`),
    placeholderData: keepPreviousData,
  });

  const search = (e: FormEvent) => {
    e.preventDefault();
    setPage(1);
    setTerm(q.trim());
  };

  // Export tableur : chargé avec la session admin, puis enregistré par le navigateur.
  const download = async () => {
    setExporting('busy');
    try {
      const res = await fetch('/api/v1/admin/finances/export', { credentials: 'same-origin' });
      if (!res.ok) throw new Error(String(res.status));
      const url = URL.createObjectURL(await res.blob());
      const a = document.createElement('a');
      a.href = url;
      a.download = `trust-learning-recettes-${new Date().toISOString().slice(0, 10)}.csv`;
      a.click();
      URL.revokeObjectURL(url);
      setExporting('idle');
    } catch {
      setExporting('error');
    }
  };

  return (
    <Panel
      title={t('finances.learners')}
      hint={t('finances.learnersHint')}
      actions={
        <button
          type="button"
          onClick={() => void download()}
          disabled={exporting === 'busy'}
          className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-4 text-callout disabled:opacity-40"
        >
          <Download size={20} strokeWidth={1.75} aria-hidden="true" />
          {t('finances.export')}
        </button>
      }
    >
      {exporting === 'error' && (
        <p role="alert" className="text-callout text-danger">
          {t('common.error')}
        </p>
      )}
      <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
        <form role="search" onSubmit={search} className="flex min-w-0 flex-1">
          <label className="flex min-h-12 w-full items-center gap-2 rounded-full bg-surface px-4 text-ink-muted">
            <Search size={20} strokeWidth={1.75} aria-hidden="true" />
            <span className="sr-only">{t('finances.search')}</span>
            <input
              type="search"
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder={t('finances.search')}
              className="min-w-0 flex-1 bg-transparent text-callout text-ink outline-none placeholder:text-ink-muted"
            />
          </label>
        </form>
        <Select
          label={t('finances.sort')}
          value={sort}
          onChange={(v) => {
            setSort(v);
            setPage(1);
          }}
          options={[
            { value: 'total', label: t('finances.sortTotal') },
            { value: 'last', label: t('finances.sortLast') },
            { value: 'passes', label: t('finances.sortPasses') },
          ]}
        />
      </div>

      {list.isPending ? (
        <PageSkeleton />
      ) : list.isError ? (
        <ErrorState onRetry={() => void list.refetch()} />
      ) : list.data.data.length === 0 ? (
        <EmptyState text={term ? t('common.emptyFilter') : t('finances.emptyLearners')} />
      ) : (
        <>
          <ul className="grid grid-cols-1 gap-3 xl:grid-cols-2 [&>*]:min-w-0">
            {list.data.data.map((r, i) => (
              <li key={r.user?.id ?? `x${i}`}>
                <RowCard
                  to={r.user ? `/admin/candidats/${r.user.id}` : null}
                  name={r.user?.first_name ?? t('finances.deleted')}
                  email={r.email}
                  remaining={r}
                  facts={[
                    { label: t('finances.col.total'), value: fmtXaf(r.total_xaf), strong: true },
                    { label: t('finances.col.passes'), value: fmtInt(r.passes) },
                    { label: t('finances.col.last'), value: fmtDate(r.last_at) },
                  ]}
                />
              </li>
            ))}
          </ul>
          <Pager page={list.data.meta.page} pages={list.data.meta.pages} onPage={setPage} />
        </>
      )}
    </Panel>
  );
}

const STATES = ['active', 'expiring', 'expired'] as const;

function Subscriptions() {
  const { t } = useTranslation(NS);
  const [state, setState] = useState<(typeof STATES)[number]>('active');
  const [page, setPage] = useState(1);
  const list = useQuery({
    queryKey: ['admin', 'subscriptions', state, page],
    queryFn: () => adminApi<SubscriptionsPage>(`/subscriptions${query({ state, page })}`),
    placeholderData: keepPreviousData,
  });
  const counts = list.data?.counts;

  return (
    <Panel
      title={t('finances.subsTitle')}
      hint={t(`finances.subsHint.${state}`)}
      actions={
        counts && counts[state] > 0 ? (
          <Link
            to={`/admin/emails/ecrire?audience=${state}`}
            className="inline-flex min-h-12 items-center gap-2 rounded-full bg-accent-soft px-4 text-callout text-ink"
          >
            <Mail size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('finances.writeGroup')}
          </Link>
        ) : null
      }
    >
      <Pills
        label={t('finances.subsState')}
        value={state}
        onChange={(v) => {
          setState(v);
          setPage(1);
        }}
        options={STATES.map((s) => ({
          value: s,
          label: counts
            ? t(`finances.states.${s}`) + ` · ${fmtInt(counts[s])}`
            : t(`finances.states.${s}`),
        }))}
      />
      {list.isPending ? (
        <PageSkeleton />
      ) : list.isError ? (
        <ErrorState onRetry={() => void list.refetch()} />
      ) : list.data.data.length === 0 ? (
        <EmptyState text={t(`finances.emptySubs.${state}`)} />
      ) : (
        <>
          <ul className="grid grid-cols-1 gap-3 xl:grid-cols-2 [&>*]:min-w-0">
            {list.data.data.map((r) => (
              <li key={r.user.id}>
                <RowCard
                  to={`/admin/candidats/${r.user.id}`}
                  name={r.user.first_name}
                  email={r.user.email}
                  remaining={r}
                  facts={[
                    { label: t('finances.col.since'), value: fmtDate(r.since) },
                    {
                      label: t('finances.col.end'),
                      value: r.unlimited ? t('finances.unlimited') : fmtDate(r.ends_at),
                    },
                    { label: t('finances.col.total'), value: fmtXaf(r.total_xaf) },
                  ]}
                  mail={`/admin/emails/ecrire?user=${r.user.id}`}
                />
              </li>
            ))}
          </ul>
          <Pager page={list.data.meta.page} pages={list.data.meta.pages} onPage={setPage} />
        </>
      )}
    </Panel>
  );
}

/**
 * Bloc d'un apprenant : fond surface, tout le bloc change de couleur au survol (accent-soft),
 * jours restants en pastille colorée et en jauge.
 */
function RowCard({
  to,
  name,
  email,
  remaining,
  facts,
  mail,
}: {
  to: string | null;
  name: string;
  email: string | null;
  remaining: Remaining;
  facts: Array<{ label: string; value: string; strong?: boolean }>;
  mail?: string;
}) {
  const { t } = useTranslation(NS);
  const head = (
    <>
      <Avatar name={name} />
      <span className="flex min-w-0 flex-1 flex-col items-start gap-1">
        <span className="text-headline">{name}</span>
        <span className="max-w-full truncate text-caption text-ink-muted">{email ?? '—'}</span>
        <DaysLeft remaining={remaining} />
      </span>
    </>
  );
  return (
    <div className="flex flex-col gap-3 rounded-md bg-surface p-4 transition-colors duration-[120ms] hover:bg-accent-soft">
      <div className="flex items-center gap-3">
        {to ? (
          <Link to={to} className="flex min-h-12 min-w-0 flex-1 items-center gap-3">
            {head}
          </Link>
        ) : (
          <div className="flex min-h-12 min-w-0 flex-1 items-center gap-3">{head}</div>
        )}
        {mail && (
          <CircleLink icon={Mail} label={t('finances.writeOne', { name })} to={mail} tone="bg" />
        )}
        {to && !mail && (
          <ChevronRight
            size={20}
            strokeWidth={1.75}
            className="text-ink-muted"
            aria-hidden="true"
          />
        )}
      </div>
      <dl className="flex flex-wrap gap-2">
        {facts.map((f) => (
          <div
            key={f.label}
            className="flex min-w-0 flex-1 basis-28 flex-col gap-1 rounded-sm bg-bg p-3"
          >
            <dt className="truncate text-caption text-ink-muted">{f.label}</dt>
            <dd className={cx('tabular', f.strong ? 'text-headline' : 'text-callout')}>
              {f.value}
            </dd>
          </div>
        ))}
      </dl>
    </div>
  );
}

/** Jours restants : icône + mot + nombre (la couleur ne porte jamais seule le sens). */
export function DaysLeft({ remaining: r }: { remaining: Remaining }) {
  const { t } = useTranslation(NS);
  if (r.state === 'none') return null;
  const label = r.unlimited
    ? t('finances.unlimited')
    : r.state === 'expired'
      ? t('finances.expiredSince', { count: Math.abs(r.days_left ?? 0) })
      : t('finances.daysLeft', { count: r.days_left ?? 0 });
  const status = r.state === 'active' ? 'active' : r.state === 'expiring' ? 'warning' : 'failed';
  return (
    <span className="rounded-full bg-bg px-3 py-1 text-caption whitespace-nowrap tabular">
      <StatusTag status={status} label={label} />
    </span>
  );
}
