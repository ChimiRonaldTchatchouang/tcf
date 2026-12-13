import { useQuery } from '@tanstack/react-query';
import {
  AlertTriangle,
  ArrowUpRight,
  CheckCircle2,
  ClipboardCheck,
  GraduationCap,
  PenLine,
  TrendingUp,
  UserCheck,
  Users,
} from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Link } from 'react-router';
import { ProgressRing } from '../../components/ProgressRing';
import { SKILLS, type SkillCode } from '../../lib/skills';
import { cx } from '../../lib/cx';
import { adminApi } from '../api';
import { fmtInt, fmtPct } from '../format';
import { NS } from '../i18n';
import type { Overview } from '../types';
import { ColumnChart, LineChart, Meter } from '../ui/charts';
import { CircleLink } from '../ui/CircleButton';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { Pills } from '../ui/Pills';
import { ErrorState, OfflineNote, PageSkeleton } from '../ui/States';

const SKILL_LIST: SkillCode[] = ['co', 'ce', 'ee', 'eo'];
const TONE = { co: 'skill-co', ce: 'skill-ce', ee: 'skill-ee', eo: 'skill-eo' } as const;

export function OverviewScreen({ name }: { name: string }) {
  const { t } = useTranslation(NS);
  const q = useQuery({
    queryKey: ['admin', 'overview'],
    queryFn: () => adminApi<Overview>('/overview'),
  });

  if (q.isPending) return <PageSkeleton />;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;
  const d = q.data;

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('overview.title')}>
        <KpiChip
          icon={Users}
          value={fmtInt(d.kpis.users.total)}
          label={t('overview.learners')}
          badge={
            d.kpis.users.today ? t('overview.newToday', { count: d.kpis.users.today }) : undefined
          }
        />
        <KpiChip
          icon={UserCheck}
          value={fmtInt(d.kpis.active.week)}
          label={t('overview.activeWeek')}
        />
      </PageHeader>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <Panel tone="soft" className="justify-between lg:col-span-7">
          <div className="flex flex-col gap-2">
            <h2 className="text-title-1">{t('overview.hello', { name })}</h2>
            <p className="text-body">
              {t('overview.summary', { count: d.kpis.active.today, signups: d.kpis.users.week })}
            </p>
            <p className="text-caption text-ink-muted">{t('overview.lastWeek')}</p>
          </div>
          <dl className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            {[
              { icon: ClipboardCheck, label: t('overview.sessions'), value: d.kpis.practice.week },
              { icon: GraduationCap, label: t('overview.exams'), value: d.kpis.exams.week },
              {
                icon: PenLine,
                label: t('overview.copies'),
                value: d.kpis.ee.week + d.kpis.eo.week,
              },
            ].map(({ icon: Icon, label, value }) => (
              <div key={label} className="flex items-center gap-3 rounded-md bg-bg p-4">
                <Icon
                  size={20}
                  strokeWidth={1.75}
                  className="shrink-0 text-accent"
                  aria-hidden="true"
                />
                <div className="flex flex-col-reverse">
                  <dt className="text-caption text-ink-muted">{label}</dt>
                  <dd className="text-title-2 tabular">{fmtInt(value)}</dd>
                </div>
              </div>
            ))}
          </dl>
        </Panel>
        <Watch alerts={d.alerts} className="lg:col-span-5" />
      </div>

      <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        {SKILL_LIST.map((skill) => (
          <SkillTile key={skill} skill={skill} data={d.skills[skill]} />
        ))}
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <Activity series={d.series} className="lg:col-span-8" />
        <NclcCard skills={d.skills} className="lg:col-span-4" />
      </div>

      <Panel title={t('overview.progression')} hint={t('overview.progressionHint')}>
        <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
          {SKILL_LIST.map((skill) => {
            const p = d.progression[skill];
            const Icon = SKILLS[skill].icon;
            return (
              <div key={skill} className="flex flex-col gap-2 rounded-md bg-surface p-4">
                <span className="flex items-center gap-2 text-caption">
                  <Icon
                    size={20}
                    strokeWidth={1.75}
                    className={SKILLS[skill].colorClass}
                    aria-hidden="true"
                  />
                  {t(`skills.${skill}.short`, { ns: 'translation' })}
                </span>
                {p.avg_gain === null ? (
                  <span className="text-callout text-ink-muted">{t('overview.noGain')}</span>
                ) : (
                  <span className="flex items-center gap-2 text-title-2 tabular">
                    <TrendingUp
                      size={20}
                      strokeWidth={1.75}
                      className="text-success"
                      aria-hidden="true"
                    />
                    {t('overview.gain', { value: `${p.avg_gain > 0 ? '+' : ''}${p.avg_gain}` })}
                  </span>
                )}
                <span className="text-caption text-ink-muted">
                  {t('overview.gainLearners', { count: p.learners })}
                </span>
              </div>
            );
          })}
        </div>
      </Panel>
    </>
  );
}

function Watch({ alerts, className }: { alerts: Overview['alerts']; className?: string }) {
  const { t } = useTranslation(NS);
  const rows = [
    { key: 'cron_stale', on: alerts.cron_stale, count: null, to: '/admin/systeme' },
    { key: 'ai_key_missing', on: alerts.ai_key_missing, count: null, to: '/admin/ia' },
    {
      key: 'failed_jobs',
      on: alerts.failed_jobs > 0,
      count: alerts.failed_jobs,
      to: '/admin/systeme',
    },
    {
      key: 'corrections_failed',
      on: alerts.corrections_failed > 0,
      count: alerts.corrections_failed,
      to: '/admin/ia',
    },
    {
      key: 'corrections_stuck',
      on: alerts.corrections_stuck > 0,
      count: alerts.corrections_stuck,
      to: '/admin/ia',
    },
  ].filter((r) => r.on);

  return (
    <Panel title={t('overview.watch')} className={className}>
      {rows.length === 0 ? (
        <p className="flex items-center gap-2 text-body">
          <CheckCircle2 size={20} strokeWidth={1.75} className="text-success" aria-hidden="true" />
          {t('overview.allGood')}
        </p>
      ) : (
        <ul className="flex flex-col gap-2">
          {rows.map((r) => (
            <li
              key={r.key}
              className="flex items-center gap-3 rounded-md bg-surface py-1 pr-1 pl-4"
            >
              <AlertTriangle
                size={20}
                strokeWidth={1.75}
                className="shrink-0 text-warning"
                aria-hidden="true"
              />
              <span className="flex-1 text-callout">{t(`overview.alerts.${r.key}`)}</span>
              {r.count !== null && <span className="text-headline tabular">{fmtInt(r.count)}</span>}
              <CircleLink icon={ArrowUpRight} label={t('common.open')} to={r.to} tone="bg" />
            </li>
          ))}
        </ul>
      )}
    </Panel>
  );
}

function SkillTile({ skill, data }: { skill: SkillCode; data: Overview['skills'][SkillCode] }) {
  const { t } = useTranslation(NS);
  const Icon = SKILLS[skill].icon;
  const mcq = skill === 'co' || skill === 'ce';
  return (
    <Link
      to="/admin/contenu"
      className="flex flex-col gap-4 rounded-lg bg-bg p-5 transition-opacity duration-[120ms] active:opacity-70"
    >
      <span className="flex items-center gap-3">
        <span className="flex size-12 items-center justify-center rounded-full bg-surface">
          <Icon
            size={24}
            strokeWidth={1.75}
            className={SKILLS[skill].colorClass}
            aria-hidden="true"
          />
        </span>
        <span className="flex flex-col">
          <span className="text-headline">{t(`skills.${skill}.name`, { ns: 'translation' })}</span>
          <span className="text-caption text-ink-muted">
            {t(`skills.${skill}.short`, { ns: 'translation' })}
          </span>
        </span>
      </span>
      <span className="flex flex-col gap-1">
        <span className="text-callout">
          {t(mcq ? 'overview.skillWeekMcq' : 'overview.skillWeekOpen', { count: data.week.count })}
        </span>
        <span className="text-caption text-ink-muted tabular">
          {mcq
            ? t('overview.successRate', { rate: fmtPct(data.week.success_rate) })
            : t('overview.avgScore', { score: data.week.avg_score_20 ?? '—' })}
        </span>
      </span>
      <Meter
        ratio={data.learners ? data.at_target / data.learners : 0}
        tone={TONE[skill]}
        label={t('overview.reached', { count: data.at_target, total: data.learners })}
      />
    </Link>
  );
}

function Activity({ series, className }: { series: Overview['series']; className?: string }) {
  const { t } = useTranslation(NS);
  const [view, setView] = useState<'active' | 'signups'>('active');
  const points = series.map((s) => ({
    date: s.date,
    value: view === 'active' ? s.active : s.signups,
  }));
  return (
    <Panel
      title={t('overview.activity')}
      className={className}
      actions={
        <Pills
          label={t('overview.activity')}
          value={view}
          onChange={setView}
          options={[
            { value: 'active', label: t('overview.activeSeries') },
            { value: 'signups', label: t('overview.signupSeries') },
          ]}
        />
      }
    >
      {view === 'active' ? (
        <LineChart title={t('overview.activeChart')} points={points} height={320} />
      ) : (
        <ColumnChart title={t('overview.signupChart')} points={points} height={320} />
      )}
    </Panel>
  );
}

/** Bloc sombre (maquette « Order statistics ») : anneau de la part au NCLC 7 et répartition. */
function NclcCard({ skills, className }: { skills: Overview['skills']; className?: string }) {
  const { t } = useTranslation(NS);
  const [skill, setSkill] = useState<SkillCode>('ce');
  const data = skills[skill];
  const rows = Object.entries(data.distribution).filter(
    ([n]) => n !== '3' || data.distribution['3']! > 0,
  );
  const max = Math.max(1, ...Object.values(data.distribution));
  const ratio = data.learners ? data.at_target / data.learners : 0;

  return (
    <Panel tone="ink" title={t('overview.nclcTitle')} className={className}>
      <Pills
        tone="ink"
        label={t('overview.nclcTitle')}
        value={skill}
        onChange={setSkill}
        options={SKILL_LIST.map((s) => ({
          value: s,
          label: t(`skills.${s}.short`, { ns: 'translation' }),
        }))}
      />
      <div className="flex items-center gap-4">
        <div className="rounded-full bg-bg p-2 text-ink">
          <ProgressRing
            skill={skill}
            value={Math.round(ratio * 10)}
            goal={11}
            max={10}
            size={96}
            label={fmtPct(ratio)}
          />
        </div>
        <div className="flex flex-col">
          <span className="text-headline">{t('overview.atTarget')}</span>
          <span className="text-callout opacity-80">
            {t('overview.atTargetCount', { count: data.at_target, total: data.learners })}
          </span>
        </div>
      </div>
      <table className="w-full text-callout tabular">
        <caption className="sr-only">
          {t('overview.distribution', { skill: t(`skills.${skill}.short`, { ns: 'translation' }) })}
        </caption>
        <tbody>
          {rows.map(([n, count]) => (
            <tr key={n}>
              <th
                scope="row"
                className={cx(
                  'w-20 whitespace-nowrap py-1 pr-2 text-left font-normal',
                  n === '7' && 'font-semibold',
                )}
              >
                {n === '3' ? t('common.below4') : t('common.nclc', { value: n })}
              </th>
              <td className="py-1">
                <div className="h-2 rounded-full bg-bg/15">
                  <div
                    className={cx('h-full rounded-full', Number(n) >= 7 ? 'bg-sun' : 'bg-bg')}
                    style={{ width: `${(count / max) * 100}%` }}
                  />
                </div>
              </td>
              <td className="w-10 py-1 text-right">{count}</td>
            </tr>
          ))}
        </tbody>
      </table>
      <p className="flex items-center gap-2 text-caption opacity-80">
        <span className="inline-block h-2 w-6 rounded-full bg-sun" aria-hidden="true" />
        {t('overview.target')}
      </p>
    </Panel>
  );
}
