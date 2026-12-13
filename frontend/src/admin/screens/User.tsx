import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
  ArrowLeft,
  Bell,
  CalendarDays,
  Clock,
  Globe,
  Mail,
  PauseCircle,
  PlayCircle,
  Route as RouteIcon,
  Target,
  Trash2,
  UserPlus,
  Activity,
  Ban,
  KeyRound,
  type LucideIcon,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { SKILLS, type SkillCode } from '../../lib/skills';
import { cx } from '../../lib/cx';
import { ApiError } from '../../lib/api';
import { adminApi } from '../api';
import { fmtDate, fmtDateTime, fmtInt, fmtPct, fmtRelative, fmtXaf, nclcLabel } from '../format';
import { NS } from '../i18n';
import type { AccessState, Copy, PassRow, UserDetail } from '../types';
import { Field } from '../../components/Field';
import { Avatar } from '../ui/Avatar';
import { CircleButton, CircleLink } from '../ui/CircleButton';
import { Dialog } from '../ui/Dialog';
import { KpiChip, PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { EmptyState, ErrorState, OfflineNote, PageSkeleton } from '../ui/States';
import { StatusTag } from '../ui/StatusTag';

const SKILL_LIST: SkillCode[] = ['co', 'ce', 'ee', 'eo'];

export function UserScreen({ selfEmail }: { selfEmail: string }) {
  const { t } = useTranslation(NS);
  const { id } = useParams();
  const client = useQueryClient();
  const navigate = useNavigate();
  const q = useQuery({
    queryKey: ['admin', 'user', id],
    queryFn: () => adminApi<UserDetail>(`/users/${id}`),
  });
  const [dialog, setDialog] = useState<'suspend' | 'delete' | null>(null);
  const [reason, setReason] = useState('');
  const [confirmEmail, setConfirmEmail] = useState('');

  const act = useMutation({
    mutationFn: (kind: 'suspend' | 'reactivate' | 'delete') =>
      kind === 'delete'
        ? adminApi(`/users/${id}`, { method: 'DELETE', body: { confirm_email: confirmEmail } })
        : adminApi(`/users/${id}/${kind}`, {
            method: 'POST',
            body: kind === 'suspend' ? { reason } : {},
          }),
    onSuccess: (_d, kind) => {
      setDialog(null);
      void client.invalidateQueries({ queryKey: ['admin', 'users'] });
      if (kind === 'delete') navigate('/admin/candidats', { replace: true });
      else void q.refetch();
    },
  });

  if (q.isPending) return <PageSkeleton />;
  if (q.isError) return <ErrorState onRetry={() => void q.refetch()} />;
  const { user, totals } = q.data;
  const self = user.email === selfEmail;
  const actionError =
    act.error instanceof ApiError
      ? (act.error.fieldMessage() ?? t('common.error'))
      : act.error
        ? t('common.error')
        : null;

  return (
    <>
      <OfflineNote />
      <PageHeader
        title={user.first_name}
        back={
          <CircleLink icon={ArrowLeft} label={t('user.back')} to="/admin/candidats" tone="bg" />
        }
      >
        <KpiChip
          icon={Activity}
          value={fmtInt(totals.answers)}
          label={t('user.answers')}
          badge={fmtPct(totals.success_rate)}
        />
        <KpiChip icon={CalendarDays} value={fmtInt(totals.exams)} label={t('user.exams')} />
        <KpiChip icon={Mail} value={fmtInt(totals.ee + totals.eo)} label={t('user.copies')} />
      </PageHeader>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <div className="flex flex-col gap-6 lg:col-span-8">
          <Estimates estimates={q.data.estimates} />
          <Exams exams={q.data.exams} />
          <Copies writing={q.data.writing} speaking={q.data.speaking} />
          <Practice practice={q.data.practice} />
        </div>

        <div className="flex flex-col gap-6 lg:col-span-4">
          <Panel className="items-center text-center">
            <Avatar name={user.first_name} size="lg" />
            <div className="flex flex-col items-center gap-1">
              <h2 className="text-title-2">{user.first_name}</h2>
              <p className="text-callout break-all text-ink-muted">{user.email}</p>
              <StatusTag status={user.status} />
            </div>
            {self ? (
              <p className="text-callout text-ink-muted">{t('user.self')}</p>
            ) : (
              <div className="flex justify-center gap-6">
                {user.status === 'suspended' ? (
                  <Action
                    icon={PlayCircle}
                    label={t('user.reactivate')}
                    onClick={() => act.mutate('reactivate')}
                  />
                ) : (
                  <Action
                    icon={PauseCircle}
                    label={t('user.suspend')}
                    onClick={() => setDialog('suspend')}
                  />
                )}
                <Action
                  icon={Mail}
                  label={t('user.write')}
                  onClick={() => navigate(`/admin/emails/ecrire?user=${user.id}`)}
                />
                {user.role !== 'admin' && (
                  <Action
                    icon={Trash2}
                    label={t('user.delete')}
                    danger
                    onClick={() => setDialog('delete')}
                  />
                )}
              </div>
            )}
            {actionError && !dialog && (
              <p role="alert" className="text-callout text-danger">
                {actionError}
              </p>
            )}
          </Panel>

          <AccessPanel
            userId={user.id}
            name={user.first_name}
            access={user.access}
            passes={q.data.passes}
            onDone={() => void q.refetch()}
          />

          <Panel title={t('user.details')}>
            <dl className="flex flex-col gap-4">
              <Info icon={Mail} label={t('user.email')} value={user.email ?? t('common.none')} />
              <Info
                icon={Target}
                label={t('user.target')}
                value={t('common.nclc', { value: user.target_nclc })}
              />
              <Info
                icon={CalendarDays}
                label={t('user.examDate')}
                value={fmtDate(user.exam_date)}
              />
              <Info
                icon={Clock}
                label={t('user.study')}
                value={t('user.studyValue', {
                  minutes: user.minutes_per_day,
                  time: user.study_time,
                })}
              />
              <Info
                icon={Globe}
                label={t('user.locale')}
                value={`${user.locale.toUpperCase()} · ${user.timezone}`}
              />
              <Info
                icon={Bell}
                label={t('user.emails')}
                value={t('user.emailsValue', {
                  daily: t(user.settings.email_daily ? 'user.on' : 'user.off'),
                  reminders: t(user.settings.email_reminders ? 'user.on' : 'user.off'),
                })}
              />
              {q.data.plan && (
                <Info
                  icon={RouteIcon}
                  label={t('user.plan')}
                  value={
                    <>
                      {t('user.planValue', {
                        weeks: q.data.plan.weeks,
                        target: q.data.plan.target_nclc,
                      })}
                      {!q.data.plan.realistic && q.data.plan.suggested_target && (
                        <span className="block text-caption text-warning">
                          {t('user.planUnrealistic', { suggested: q.data.plan.suggested_target })}
                        </span>
                      )}
                    </>
                  }
                />
              )}
              <Info
                icon={UserPlus}
                label={t('user.created')}
                value={fmtDateTime(user.created_at)}
              />
              <Info
                icon={Activity}
                label={t('user.lastActive')}
                value={fmtRelative(user.last_active_at)}
              />
            </dl>
          </Panel>
        </div>
      </div>

      <Dialog
        open={dialog === 'suspend'}
        title={t('user.suspendTitle', { name: user.first_name })}
        confirmLabel={t('user.suspend')}
        busy={act.isPending}
        onConfirm={() => act.mutate('suspend')}
        onClose={() => setDialog(null)}
      >
        <p className="text-body">{t('user.suspendText')}</p>
        <label className="flex flex-col gap-2 text-headline">
          {t('user.reason')}
          <textarea
            value={reason}
            maxLength={300}
            onChange={(e) => setReason(e.target.value)}
            className="min-h-24 rounded-sm border-2 border-line bg-bg p-3 text-body"
          />
        </label>
      </Dialog>

      <Dialog
        open={dialog === 'delete'}
        title={t('user.deleteTitle', { name: user.first_name })}
        confirmLabel={t('user.deleteConfirm')}
        danger
        busy={act.isPending}
        confirmDisabled={confirmEmail.trim().toLowerCase() !== (user.email ?? '').toLowerCase()}
        onConfirm={() => act.mutate('delete')}
        onClose={() => setDialog(null)}
      >
        <p className="text-body">{t('user.deleteText')}</p>
        <label className="flex flex-col gap-2 text-headline">
          {t('user.confirmEmail')}
          <input
            type="email"
            value={confirmEmail}
            onChange={(e) => setConfirmEmail(e.target.value)}
            className="min-h-12 rounded-sm border-2 border-line bg-bg px-4 text-body"
          />
        </label>
        {actionError && (
          <p role="alert" className="text-callout text-danger">
            {actionError}
          </p>
        )}
      </Dialog>
    </>
  );
}

function Action({
  icon,
  label,
  onClick,
  danger = false,
}: {
  icon: LucideIcon;
  label: string;
  onClick: () => void;
  danger?: boolean;
}) {
  return (
    <span className="flex flex-col items-center gap-1">
      <CircleButton
        icon={icon}
        label={label}
        tone={danger ? 'danger' : 'surface'}
        onClick={onClick}
      />
      <span className="text-caption" aria-hidden="true">
        {label}
      </span>
    </span>
  );
}

function Info({ icon: Icon, label, value }: { icon: LucideIcon; label: string; value: ReactNode }) {
  return (
    <div className="flex items-start gap-3">
      <Icon
        size={20}
        strokeWidth={1.75}
        className="mt-1 shrink-0 text-ink-muted"
        aria-hidden="true"
      />
      <div className="flex min-w-0 flex-col">
        <dt className="text-caption text-ink-muted">{label}</dt>
        <dd className="text-callout break-words">{value}</dd>
      </div>
    </div>
  );
}

/** Une petite courbe par épreuve, dernier NCLC en grand (multiples, un seul axe chacun). */
function Estimates({ estimates }: { estimates: UserDetail['estimates'] }) {
  const { t } = useTranslation(NS);
  return (
    <Panel title={t('user.nclcTitle')}>
      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {SKILL_LIST.map((skill) => {
          const pts = estimates.filter((e) => e.skill === skill);
          const last = pts.at(-1);
          const Icon = SKILLS[skill].icon;
          const w = 120;
          const h = 40;
          const y = (n: number | null) => h - 4 - ((Math.max(3, n ?? 3) - 3) / 7) * (h - 8);
          const x = (i: number) => (pts.length <= 1 ? w / 2 : (i / (pts.length - 1)) * w);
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
              {last ? (
                <>
                  <span className="text-title-1 tabular">{nclcLabel(last.nclc)}</span>
                  <svg
                    width="100%"
                    height={h}
                    viewBox={`-4 0 ${w + 8} ${h}`}
                    role="img"
                    aria-label={pts
                      .map((p) => `${fmtDate(p.at)} : ${nclcLabel(p.nclc)}`)
                      .join(', ')}
                  >
                    <line
                      x1={0}
                      x2={w}
                      y1={y(7)}
                      y2={y(7)}
                      className="stroke-ink-muted"
                      strokeWidth={1.5}
                      strokeDasharray="6 4"
                    />
                    {pts.length > 1 && (
                      <path
                        d={pts.map((p, i) => `${i ? 'L' : 'M'}${x(i)},${y(p.nclc)}`).join(' ')}
                        fill="none"
                        className={SKILLS[skill].strokeClass}
                        strokeWidth={2}
                        strokeLinejoin="round"
                      />
                    )}
                    <circle
                      cx={x(pts.length - 1)}
                      cy={y(last.nclc)}
                      r={4}
                      className={cx(SKILLS[skill].strokeClass, 'fill-bg')}
                      strokeWidth={2}
                    />
                  </svg>
                  <span className="text-caption text-ink-muted">{fmtDate(last.at)}</span>
                </>
              ) : (
                <span className="text-callout text-ink-muted">{t('user.noEstimate')}</span>
              )}
            </div>
          );
        })}
      </div>
    </Panel>
  );
}

/** Tuiles d'examens blancs (maquette « Interaction History ») : la plus récente en sombre. */
function Exams({ exams }: { exams: UserDetail['exams'] }) {
  const { t } = useTranslation(NS);
  return (
    <Panel title={t('user.examsTitle')}>
      {exams.length === 0 ? (
        <EmptyState text={t('user.noExams')} />
      ) : (
        <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {exams.map((e, i) => {
            const Icon = SKILLS[e.skill].icon;
            const dark = i === 0;
            return (
              <li
                key={e.uuid}
                className={cx(
                  'flex min-h-32 flex-col justify-between gap-3 rounded-md p-4',
                  dark ? 'bg-ink text-bg' : 'bg-surface',
                )}
              >
                <div className="flex items-start justify-between gap-2">
                  <span className="flex flex-col">
                    <span className={cx('text-caption', dark ? 'opacity-80' : 'text-ink-muted')}>
                      {fmtDate(e.started_at)}
                    </span>
                    <span className="text-callout">{e.title ?? e.session}</span>
                  </span>
                  <span
                    className={cx(
                      'flex size-12 shrink-0 items-center justify-center rounded-full',
                      dark ? 'bg-bg' : 'bg-bg',
                    )}
                  >
                    <Icon
                      size={20}
                      strokeWidth={1.75}
                      className={SKILLS[e.skill].colorClass}
                      aria-hidden="true"
                    />
                  </span>
                </div>
                <div className="flex items-end justify-between gap-2">
                  {e.submitted_at ? (
                    <span className="text-title-2 tabular">{e.score ?? '—'}</span>
                  ) : (
                    <span className="text-callout">{t('user.inProgress')}</span>
                  )}
                  <span className="flex flex-col items-end text-caption">
                    {e.submitted_at && (
                      <span className="tabular">
                        {t('common.nclc', { value: nclcLabel(e.nclc) })}
                      </span>
                    )}
                    {e.late && <span>{t('user.late')}</span>}
                  </span>
                </div>
              </li>
            );
          })}
        </ul>
      )}
    </Panel>
  );
}

function Copies({ writing, speaking }: { writing: Copy[]; speaking: Copy[] }) {
  const { t } = useTranslation(NS);
  const rows = [
    ...writing.map((c) => ({ ...c, skill: 'ee' as const })),
    ...speaking.map((c) => ({ ...c, skill: 'eo' as const })),
  ].sort((a, b) => (b.created_at ?? '').localeCompare(a.created_at ?? ''));
  return (
    <Panel title={t('user.copiesTitle')}>
      {rows.length === 0 ? (
        <EmptyState text={t('user.noCopies')} />
      ) : (
        <ul className="flex flex-col">
          {rows.map((c) => {
            const Icon = SKILLS[c.skill].icon;
            return (
              <li
                key={`${c.skill}-${c.id}`}
                className="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-t-0"
              >
                <Icon
                  size={20}
                  strokeWidth={1.75}
                  className={SKILLS[c.skill].colorClass}
                  aria-hidden="true"
                />
                <span className="min-w-32 flex-1 text-callout">
                  {t(`skills.${c.skill}.short`, { ns: 'translation' })} ·{' '}
                  {t(`user.contexts.${c.context}`, { defaultValue: c.context })}
                </span>
                <StatusTag status={c.status} />
                <span className="w-16 text-right text-headline tabular">
                  {c.score_20 === null ? '—' : `${c.score_20}/20`}
                </span>
                <span className="w-28 text-right text-caption text-ink-muted">
                  {fmtDate(c.created_at)}
                </span>
              </li>
            );
          })}
        </ul>
      )}
    </Panel>
  );
}

function Practice({ practice }: { practice: UserDetail['practice'] }) {
  const { t } = useTranslation(NS);
  return (
    <Panel title={t('user.practiceTitle')}>
      {practice.length === 0 ? (
        <EmptyState text={t('user.noPractice')} />
      ) : (
        <ul className="flex flex-col">
          {practice.map((p) => {
            const Icon = SKILLS[p.skill].icon;
            return (
              <li
                key={p.started_at + p.skill}
                className="flex items-center gap-3 border-t border-line py-3 first:border-t-0"
              >
                <Icon
                  size={20}
                  strokeWidth={1.75}
                  className={SKILLS[p.skill].colorClass}
                  aria-hidden="true"
                />
                <span className="flex-1 text-callout">
                  {p.finished
                    ? t('user.practiceValue', { correct: p.correct ?? 0, total: p.total })
                    : t('user.unfinished')}
                </span>
                <span className="text-caption text-ink-muted">{fmtRelative(p.started_at)}</span>
              </li>
            );
          })}
        </ul>
      )}
    </Panel>
  );
}

/** Accès complet : activer (1 mois, prolonge un accès en cours) ou retirer, avec confirmation. */
function AccessPanel({
  userId,
  name,
  access,
  passes,
  onDone,
}: {
  userId: number;
  name: string;
  access: AccessState;
  passes: PassRow[];
  onDone: () => void;
}) {
  const { t } = useTranslation(NS);
  const client = useQueryClient();
  const [dialog, setDialog] = useState<'grant' | 'revoke' | null>(null);
  // Montant réellement reçu (0 = accès offert) ; vide = prix de l'offre.
  const [amount, setAmount] = useState('');
  const act = useMutation({
    mutationFn: (kind: 'grant' | 'revoke') =>
      kind === 'grant'
        ? adminApi(`/users/${userId}/access`, {
            body: amount.trim() === '' ? {} : { amount_xaf: Number(amount) },
          })
        : adminApi(`/users/${userId}/access`, { method: 'DELETE' }),
    onSuccess: () => {
      setDialog(null);
      void client.invalidateQueries({ queryKey: ['admin', 'users'] });
      onDone();
    },
  });
  const active = access.status === 'active';

  return (
    <Panel title={t('access.title')}>
      <div className="flex items-start gap-3">
        <StatusTag
          status={active ? 'active' : access.status === 'expired' ? 'warning' : 'draft'}
          label={t(`access.status.${access.status}`)}
        />
      </div>
      {active && access.ends_at && (
        <p className="text-callout text-ink-muted">
          {t('access.until', { date: fmtDate(access.ends_at) })}
        </p>
      )}
      <div className="flex flex-wrap gap-2">
        <button
          type="button"
          onClick={() => setDialog('grant')}
          className="inline-flex min-h-12 items-center gap-2 rounded-full bg-accent px-5 text-headline text-on-accent"
        >
          <KeyRound size={20} strokeWidth={1.75} aria-hidden="true" />
          {active ? t('access.extend') : t('access.grant')}
        </button>
        {active && (
          <button
            type="button"
            onClick={() => setDialog('revoke')}
            className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-5 text-headline text-ink"
          >
            <Ban size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('access.revoke')}
          </button>
        )}
      </div>
      {act.isError && !dialog && (
        <p role="alert" className="text-callout text-danger">
          {t('common.error')}
        </p>
      )}
      <Dialog
        open={dialog !== null}
        title={t(dialog === 'revoke' ? 'access.revokeTitle' : 'access.grantTitle', { name })}
        confirmLabel={t(
          dialog === 'revoke' ? 'access.revoke' : active ? 'access.extend' : 'access.grant',
        )}
        danger={dialog === 'revoke'}
        busy={act.isPending}
        onConfirm={() => dialog && act.mutate(dialog)}
        onClose={() => setDialog(null)}
      >
        <p className="text-body">
          {t(dialog === 'revoke' ? 'access.revokeText' : 'access.grantText')}
        </p>
        {dialog === 'grant' && (
          <Field
            id="grant-amount"
            inputMode="numeric"
            label={t('access.amount')}
            hint={t('access.amountHint')}
            value={amount}
            onChange={(e) => setAmount(e.target.value.replace(/\D/g, ''))}
          />
        )}
        {act.isError && (
          <p role="alert" className="text-callout text-danger">
            {t('common.error')}
          </p>
        )}
      </Dialog>

      {passes.length > 0 && (
        <div className="flex flex-col gap-2">
          <h3 className="text-headline">{t('access.history')}</h3>
          <ul className="flex flex-col gap-2">
            {passes.map((p) => (
              <li
                key={p.id}
                className="flex items-center gap-3 rounded-md bg-surface p-3 text-callout"
              >
                <span className="flex min-w-0 flex-1 flex-col">
                  <span className="tabular">
                    {p.ends_at
                      ? t('access.period', { from: fmtDate(p.starts_at), to: fmtDate(p.ends_at) })
                      : t('access.periodOpen', { from: fmtDate(p.starts_at) })}
                  </span>
                  {p.revoked_at && (
                    <span className="text-caption text-ink-muted">
                      {t('access.revokedOn', { date: fmtDate(p.revoked_at) })}
                    </span>
                  )}
                </span>
                <span
                  className={cx('text-headline tabular', p.revoked_at && 'line-through opacity-60')}
                >
                  {p.amount_xaf === 0 ? t('access.free') : fmtXaf(p.amount_xaf)}
                </span>
              </li>
            ))}
          </ul>
        </div>
      )}
    </Panel>
  );
}
