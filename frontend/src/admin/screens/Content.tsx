import { useQuery } from '@tanstack/react-query';
import { AlertTriangle, FileStack, ListChecks } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Link, useSearchParams } from 'react-router';
import { SKILLS, type SkillCode } from '../../lib/skills';
import { adminApi, query } from '../api';
import { fmtInt, fmtPct } from '../format';
import { NS } from '../i18n';
import type { Flagged, SessionRow } from '../types';
import { Meter } from '../ui/charts';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { Pills } from '../ui/Pills';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

const SKILL_LIST: SkillCode[] = ['co', 'ce', 'ee', 'eo'];
const TONE = { co: 'skill-co', ce: 'skill-ce', ee: 'skill-ee', eo: 'skill-eo' } as const;

export function ContentScreen() {
  const { t } = useTranslation(NS);
  const [params, setParams] = useSearchParams();
  const skill = (params.get('epreuve') as SkillCode | null) ?? 'co';
  const sessions = useQuery({
    queryKey: ['admin', 'sessions', skill],
    queryFn: () =>
      adminApi<{ data: SessionRow[]; last_import: string | null }>(
        `/content/sessions${query({ skill })}`,
      ),
  });
  const calibration = useQuery({
    queryKey: ['admin', 'calibration'],
    queryFn: () => adminApi<{ data: Flagged[]; min_answers: number }>('/content/calibration'),
  });

  const rows = sessions.data?.data ?? [];
  const items = rows.reduce((n, s) => n + s.items, 0);
  const flagged = calibration.data?.data ?? [];

  return (
    <>
      <OfflineNote />
      <PageHeader title={t('content.title')}>
        <KpiChip icon={FileStack} value={fmtInt(rows.length)} label={t('content.sessions')} />
        <KpiChip icon={ListChecks} value={fmtInt(items)} label={t('content.questions')} />
        <KpiChip icon={AlertTriangle} value={fmtInt(flagged.length)} label={t('content.flagged')} />
      </PageHeader>
      <p className="text-callout text-ink-muted lg:max-w-content">{t('content.readonly')}</p>

      <Pills
        label={t('content.sessions')}
        value={skill}
        tone="bg"
        onChange={(v) => setParams({ epreuve: v }, { replace: true })}
        options={SKILL_LIST.map((s) => ({
          value: s,
          label: t(`skills.${s}.name`, { ns: 'translation' }),
        }))}
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <div className="lg:col-span-8">
          {sessions.isPending ? (
            <PageSkeleton />
          ) : sessions.isError ? (
            <ErrorState onRetry={() => void sessions.refetch()} />
          ) : rows.length === 0 ? (
            <EmptyState />
          ) : (
            <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
              {rows.map((s) => (
                <li key={s.id}>
                  <SessionTile s={s} />
                </li>
              ))}
            </ul>
          )}
        </div>
        <Panel
          title={t('content.calibration')}
          hint={
            calibration.data
              ? t('content.calibrationHint', { min: calibration.data.min_answers })
              : undefined
          }
          className="lg:col-span-4 lg:self-start"
        >
          {calibration.isPending ? null : calibration.isError ? (
            <ErrorState onRetry={() => void calibration.refetch()} />
          ) : flagged.length === 0 ? (
            <EmptyState text={t('content.noFlag')} />
          ) : (
            <ul className="flex flex-col gap-2">
              {flagged.slice(0, 20).map((f) => (
                <li key={f.ref}>
                  <Link
                    to={`/admin/contenu/${f.session}`}
                    className="flex flex-col gap-1 rounded-md bg-surface p-3"
                  >
                    <span className="flex items-center gap-2 text-caption">
                      <AlertTriangle
                        size={20}
                        strokeWidth={1.75}
                        className="text-warning"
                        aria-hidden="true"
                      />
                      {t(`content.${f.flag}`)} · {f.level} · {fmtPct(f.success_rate)}
                    </span>
                    <span className="text-callout">{f.stem}</span>
                    <span className="text-caption text-ink-muted">
                      {f.ref}
                      {f.expected &&
                        ` · ${t('content.expected', { low: fmtPct(f.expected[0]), high: fmtPct(f.expected[1]) })}`}
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          )}
        </Panel>
      </div>
    </>
  );
}

function SessionTile({ s }: { s: SessionRow }) {
  const { t } = useTranslation(NS);
  const Icon = SKILLS[s.skill].icon;
  return (
    <Link
      to={`/admin/contenu/${s.id}`}
      className="flex h-full flex-col gap-4 rounded-lg bg-bg p-5 active:opacity-70"
    >
      <span className="flex items-start justify-between gap-2">
        <span className="flex items-center gap-3">
          <span className="flex size-12 items-center justify-center rounded-full bg-surface">
            <Icon
              size={20}
              strokeWidth={1.75}
              className={SKILLS[s.skill].colorClass}
              aria-hidden="true"
            />
          </span>
          <span className="flex flex-col">
            <span className="text-headline">{s.title}</span>
            <span className="text-caption text-ink-muted">{t(`content.${s.use}`)}</span>
          </span>
        </span>
      </span>
      <span className="flex flex-wrap items-center gap-x-3 gap-y-1 text-caption">
        <StatusTag status={s.status} />
        <span className="text-ink-muted tabular">{t('content.items', { count: s.items })}</span>
        {s.flagged > 0 && (
          <span className="inline-flex items-center gap-1">
            <AlertTriangle
              size={20}
              strokeWidth={1.75}
              className="text-warning"
              aria-hidden="true"
            />
            {t('content.flaggedCount', { count: s.flagged })}
          </span>
        )}
      </span>
      {s.success_rate !== null ? (
        <Meter
          ratio={s.success_rate}
          tone={TONE[s.skill]}
          label={`${fmtPct(s.success_rate)} · ${t('content.answers', { count: s.answers })}`}
        />
      ) : s.avg_score !== null ? (
        <span className="text-caption text-ink-muted tabular">
          {t('content.attempts', { count: s.attempts, avg: s.avg_score })}
        </span>
      ) : (
        <span className="text-caption text-ink-muted">{t('content.noStats')}</span>
      )}
    </Link>
  );
}
