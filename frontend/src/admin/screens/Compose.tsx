import { useMutation, useQuery } from '@tanstack/react-query';
import { ArrowLeft, CheckCircle2, Eye, FlaskConical, Send, Users } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useSearchParams } from 'react-router';
import { ApiError } from '../../lib/api';
import { adminApi } from '../api';
import { fmtInt } from '../format';
import { NS } from '../i18n';
import type { Audience, Cta, MessagesPage, UserDetail } from '../types';
import { Field } from '../../components/Field';
import { CircleLink } from '../ui/CircleButton';
import { Dialog } from '../ui/Dialog';
import { PageHeader } from '../ui/PageHeader';
import { Panel } from '../ui/Panel';
import { Pills, Select } from '../ui/Pills';
import { ErrorState, OfflineNote, PageSkeleton } from '../ui/States';

const GROUPS = ['all', 'active', 'expiring', 'expired', 'none', 'inactive'] as const;
const CTAS: Cta[] = ['none', 'app', 'offer', 'exams'];

type Draft = { audience: Audience; user_id?: number; subject: string; body: string; cta: Cta };
type Preview = { recipients: number; subject: string; html: string };

/**
 * Écrire un e-mail : à un apprenant (depuis sa fiche ou un abonnement) ou à un groupe.
 * {prenom} est remplacé par le prénom de chaque destinataire. Aperçu réel, essai à soi-même,
 * et, pour un groupe, confirmation en recopiant le nombre de destinataires.
 */
export function ComposeScreen() {
  const { t } = useTranslation(NS);
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const userId = Number(params.get('user')) || null;
  const initialGroup = GROUPS.find((g) => g === params.get('audience')) ?? 'all';

  const [mode, setMode] = useState<'user' | 'group'>(userId ? 'user' : 'group');
  const [group, setGroup] = useState<(typeof GROUPS)[number]>(initialGroup);
  const [subject, setSubject] = useState('');
  const [body, setBody] = useState('');
  const [cta, setCta] = useState<Cta>('app');
  const [shown, setShown] = useState<(Preview & { key: string }) | null>(null);
  const [confirm, setConfirm] = useState(false);
  const [typed, setTyped] = useState('');

  const target = useQuery({
    queryKey: ['admin', 'user', userId],
    queryFn: () => adminApi<UserDetail>(`/users/${userId}`),
    enabled: userId !== null,
  });
  const sizes = useQuery({
    queryKey: ['admin', 'messages', 1],
    queryFn: () => adminApi<MessagesPage>('/messages'),
  });

  const draft: Draft =
    mode === 'user' && userId
      ? { audience: 'user', user_id: userId, subject, body, cta }
      : { audience: group, subject, body, cta };

  // L'aperçu n'est montré que pour le brouillon qui l'a produit : toute modification le masque.
  const key = JSON.stringify(draft);
  const preview = shown?.key === key ? shown : null;

  const look = useMutation({
    mutationFn: () => adminApi<Preview>('/messages/preview', { body: draft }),
    onSuccess: (p) => setShown({ ...p, key }),
  });
  const test = useMutation({
    mutationFn: () => adminApi<{ sent_to: string }>('/messages/test', { body: draft }),
  });
  const send = useMutation({
    mutationFn: () =>
      adminApi<{ id: number; recipients: number }>('/messages', {
        body: { ...draft, confirm_count: Number(typed) },
      }),
    onSuccess: (r) => navigate(`/admin/emails?envoye=${r.recipients}`, { replace: true }),
  });

  if (userId && target.isPending) return <PageSkeleton />;
  if (userId && target.isError) return <ErrorState onRetry={() => void target.refetch()} />;

  const count = mode === 'user' ? 1 : (preview?.recipients ?? sizes.data?.audiences[group] ?? null);
  const ready = subject.trim() !== '' && body.trim() !== '';
  const fieldError = (e: unknown, f: string) => (e instanceof ApiError ? e.fieldMessage(f) : null);

  const submit = (e: FormEvent) => {
    e.preventDefault();
    if (!ready) return;
    setTyped('');
    setConfirm(true);
  };

  return (
    <>
      <OfflineNote />
      <PageHeader
        title={t('compose.title')}
        back={<CircleLink icon={ArrowLeft} label={t('common.back')} to="/admin/emails" tone="bg" />}
      />

      <form onSubmit={submit} className="grid grid-cols-1 gap-6 lg:grid-cols-12 [&>*]:min-w-0">
        <Panel title={t('compose.to')} className="lg:col-span-5 lg:self-start">
          {userId && (
            <Pills
              label={t('compose.to')}
              value={mode}
              onChange={setMode}
              options={[
                { value: 'user', label: target.data?.user.first_name ?? t('compose.one') },
                { value: 'group', label: t('compose.group') },
              ]}
            />
          )}
          {mode === 'user' && target.data ? (
            <p className="rounded-md bg-surface p-4 text-callout">
              <span className="block text-headline">{target.data.user.first_name}</span>
              <span className="text-ink-muted">{target.data.user.email}</span>
            </p>
          ) : (
            <ul className="flex flex-col gap-2" role="radiogroup" aria-label={t('compose.group')}>
              {GROUPS.map((g) => {
                const active = g === group;
                return (
                  <li key={g}>
                    <button
                      type="button"
                      role="radio"
                      aria-checked={active}
                      onClick={() => setGroup(g)}
                      className={
                        'flex min-h-12 w-full items-center gap-3 rounded-md p-3 text-left transition-colors duration-[120ms] ' +
                        (active ? 'bg-accent text-on-accent' : 'bg-surface hover:bg-accent-soft')
                      }
                    >
                      <Users size={20} strokeWidth={1.75} aria-hidden="true" />
                      <span className="flex min-w-0 flex-1 flex-col">
                        <span className="text-headline">{t(`compose.groups.${g}`)}</span>
                        <span className={active ? 'text-caption' : 'text-caption text-ink-muted'}>
                          {t(`compose.groupsHint.${g}`)}
                        </span>
                      </span>
                      <span className="text-headline tabular">
                        {sizes.data ? fmtInt(sizes.data.audiences[g]) : '…'}
                      </span>
                    </button>
                  </li>
                );
              })}
            </ul>
          )}
          <p className="text-caption text-ink-muted">
            {mode === 'user' ? t('compose.oneNote') : t('compose.groupNote')}
          </p>
        </Panel>

        <Panel title={t('compose.message')} className="lg:col-span-7">
          <Field
            id="compose-subject"
            label={t('compose.subject')}
            value={subject}
            maxLength={150}
            onChange={(e) => setSubject(e.target.value)}
            error={fieldError(look.error ?? send.error, 'subject')}
            required
          />
          <label htmlFor="compose-body" className="flex flex-col gap-2 text-headline">
            {t('compose.body')}
            <textarea
              id="compose-body"
              value={body}
              maxLength={5000}
              rows={10}
              onChange={(e) => setBody(e.target.value)}
              placeholder={t('compose.bodyPlaceholder')}
              className="min-h-48 rounded-sm border-2 border-line bg-bg p-3 text-body font-normal"
              required
            />
          </label>
          <p className="text-caption text-ink-muted">{t('compose.bodyHint')}</p>
          <Select
            label={t('compose.cta')}
            value={cta}
            onChange={setCta}
            options={CTAS.map((c) => ({ value: c, label: t(`compose.ctas.${c}`) }))}
          />

          <div className="flex flex-wrap gap-3">
            <button
              type="button"
              disabled={!ready || look.isPending}
              onClick={() => look.mutate()}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-4 text-callout disabled:opacity-40"
            >
              <Eye size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('compose.preview')}
            </button>
            <button
              type="button"
              disabled={!ready || test.isPending}
              onClick={() => test.mutate()}
              className="inline-flex min-h-12 items-center gap-2 rounded-full bg-surface px-4 text-callout disabled:opacity-40"
            >
              <FlaskConical size={20} strokeWidth={1.75} aria-hidden="true" />
              {t('compose.test')}
            </button>
          </div>
          {test.isSuccess && (
            <p role="status" className="flex items-center gap-2 text-callout">
              <CheckCircle2
                size={20}
                strokeWidth={1.75}
                className="text-success"
                aria-hidden="true"
              />
              {t('compose.testSent', { email: test.data.sent_to })}
            </p>
          )}
          {(look.isError || test.isError) && (
            <p role="alert" className="text-callout text-danger">
              {t('common.error')}
            </p>
          )}

          {preview && (
            <figure className="flex flex-col gap-2">
              <figcaption className="text-callout text-ink-muted">
                {t('compose.previewOf', { subject: preview.subject })}
              </figcaption>
              {/* Rendu réel de l'e-mail, isolé (sandbox sans script). */}
              <iframe
                title={t('compose.preview')}
                sandbox=""
                srcDoc={preview.html}
                className="h-120 w-full rounded-md border-2 border-line bg-bg"
              />
            </figure>
          )}

          <button
            type="submit"
            disabled={!ready || count === 0}
            className="inline-flex min-h-13 w-full items-center justify-center gap-2 rounded-full bg-accent px-6 text-headline text-on-accent disabled:opacity-40"
          >
            <Send size={20} strokeWidth={1.75} aria-hidden="true" />
            {count === null ? t('compose.send') : t('compose.sendTo', { count })}
          </button>
        </Panel>
      </form>

      <Dialog
        open={confirm}
        title={t('compose.confirmTitle', { count: count ?? 0 })}
        confirmLabel={t('compose.confirm')}
        busy={send.isPending}
        confirmDisabled={mode === 'group' && Number(typed) !== count}
        onConfirm={() => send.mutate()}
        onClose={() => setConfirm(false)}
      >
        <p className="text-body">
          {mode === 'user' && target.data
            ? t('compose.confirmOne', { email: target.data.user.email, subject })
            : t('compose.confirmGroup', { group: t(`compose.groups.${group}`), subject })}
        </p>
        {mode === 'group' && (
          <Field
            id="compose-confirm"
            inputMode="numeric"
            label={t('compose.typeCount', { count: count ?? 0 })}
            value={typed}
            onChange={(e) => setTyped(e.target.value)}
            error={fieldError(send.error, 'confirm_count') ?? fieldError(send.error, 'audience')}
          />
        )}
        {send.isError && !(send.error instanceof ApiError && send.error.status === 422) && (
          <p role="alert" className="text-callout text-danger">
            {t('common.error')}
          </p>
        )}
      </Dialog>
    </>
  );
}
