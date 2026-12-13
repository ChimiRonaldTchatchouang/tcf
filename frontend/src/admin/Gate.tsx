import { useMutation } from '@tanstack/react-query';
import { KeyRound, LogIn, ShieldAlert } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';
import { Field } from '../components/Field';
import { api, ApiError } from '../lib/api';
import { adminApi } from './api';
import { NS } from './i18n';
import type { AdminSession } from './types';

/**
 * Entrée de l'espace admin : connexion (si besoin), puis code à 6 chiffres reçu par e-mail.
 * Mise en page en deux blocs : un panneau sombre de marque, le formulaire sur fond clair.
 */
export function Gate({ session, onDone }: { session: AdminSession | null; onDone: () => void }) {
  const { t } = useTranslation(NS);
  return (
    <div className="flex min-h-dvh items-center justify-center bg-surface p-5">
      <div className="grid w-full max-w-admin grid-cols-1 gap-4 lg:grid-cols-2 [&>*]:min-w-0">
        <section className="flex flex-col justify-between gap-8 rounded-lg bg-ink p-8 text-bg">
          <img src="/app/icon.svg" alt="" width={48} height={48} className="rounded-sm" />
          <div className="flex flex-col gap-3">
            <h1 className="text-title-1 lg:text-display">{t('gate.title')}</h1>
            <p className="text-body opacity-80">{t('gate.intro')}</p>
          </div>
        </section>
        <section className="flex flex-col gap-6 rounded-lg bg-bg p-8">
          {!session ? (
            <Login onDone={onDone} />
          ) : !session.admin ? (
            <NotAdmin />
          ) : (
            <Code session={session} onDone={onDone} />
          )}
        </section>
      </div>
    </div>
  );
}

function errorText(e: unknown, field: string, fallback: string): string | null {
  if (!e) return null;
  return e instanceof ApiError ? (e.fieldMessage(field) ?? e.fieldMessage() ?? fallback) : fallback;
}

function Login({ onDone }: { onDone: () => void }) {
  const { t } = useTranslation(NS);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const login = useMutation({
    mutationFn: () => api('/auth/login', { body: { email, password } }),
    onSuccess: onDone,
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    login.mutate();
  };
  return (
    <form onSubmit={submit} className="flex flex-col gap-4">
      <h2 className="flex items-center gap-2 text-title-2">
        <LogIn size={24} strokeWidth={1.75} aria-hidden="true" />
        {t('gate.loginTitle')}
      </h2>
      <Field
        id="admin-email"
        label={t('gate.email')}
        type="email"
        autoComplete="email"
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        required
      />
      <Field
        id="admin-password"
        label={t('gate.password')}
        type="password"
        autoComplete="current-password"
        value={password}
        onChange={(e) => setPassword(e.target.value)}
        error={errorText(login.error, 'email', t('common.error'))}
        required
      />
      <button
        type="submit"
        disabled={login.isPending}
        className="min-h-13 w-full rounded-full bg-accent px-6 text-headline text-on-accent disabled:opacity-40"
      >
        {t('gate.login')}
      </button>
    </form>
  );
}

function Code({ session, onDone }: { session: AdminSession; onDone: () => void }) {
  const { t } = useTranslation(NS);
  const [code, setCode] = useState('');
  const send = useMutation({
    mutationFn: () =>
      adminApi<{ sent_to: string; debug_code: string | null }>('/auth/code', { method: 'POST' }),
  });
  const verify = useMutation({
    mutationFn: () => adminApi('/auth/verify', { body: { code } }),
    onSuccess: onDone,
  });
  const submit = (e: FormEvent) => {
    e.preventDefault();
    verify.mutate();
  };
  const hours = Math.round(session.verify_ttl_minutes / 60);

  return (
    <div className="flex flex-col gap-4">
      <h2 className="flex items-center gap-2 text-title-2">
        <KeyRound size={24} strokeWidth={1.75} aria-hidden="true" />
        {t('gate.codeTitle')}
      </h2>
      <p className="text-body text-ink-muted">
        {t('gate.codeIntro', { email: session.email, hours })}
      </p>
      {!send.isSuccess ? (
        <>
          {send.error && (
            <p role="alert" className="text-callout text-danger">
              {errorText(send.error, 'email', t('common.error'))}
            </p>
          )}
          <button
            type="button"
            onClick={() => send.mutate()}
            disabled={send.isPending}
            className="min-h-13 w-full rounded-full bg-accent px-6 text-headline text-on-accent disabled:opacity-40"
          >
            {t('gate.send')}
          </button>
        </>
      ) : (
        <form onSubmit={submit} className="flex flex-col gap-4">
          <p role="status" className="text-callout">
            {t('gate.sent', { email: send.data.sent_to })}
          </p>
          {send.data.debug_code && (
            <p className="rounded-md bg-accent-soft p-3 text-callout tabular">
              {t('gate.debug', { code: send.data.debug_code })}
            </p>
          )}
          <Field
            id="admin-code"
            label={t('gate.code')}
            inputMode="numeric"
            autoComplete="one-time-code"
            pattern="[0-9]{6}"
            maxLength={6}
            value={code}
            onChange={(e) => setCode(e.target.value.replace(/\D/g, ''))}
            error={errorText(verify.error, 'code', t('common.error'))}
            required
          />
          <button
            type="submit"
            disabled={verify.isPending || code.length !== 6}
            className="min-h-13 w-full rounded-full bg-accent px-6 text-headline text-on-accent disabled:opacity-40"
          >
            {t('gate.verify')}
          </button>
          <button
            type="button"
            onClick={() => send.mutate()}
            className="min-h-12 text-headline text-accent"
          >
            {t('gate.resend')}
          </button>
        </form>
      )}
    </div>
  );
}

function NotAdmin() {
  const { t } = useTranslation(NS);
  return (
    <div className="flex flex-col gap-4">
      <h2 className="flex items-center gap-2 text-title-2">
        <ShieldAlert size={24} strokeWidth={1.75} className="text-warning" aria-hidden="true" />
        {t('gate.notAdminTitle')}
      </h2>
      <p className="text-body text-ink-muted">{t('gate.notAdmin')}</p>
      <a href="/app/accueil" className="min-h-12 content-center text-headline text-accent">
        {t('gate.toApp')}
      </a>
    </div>
  );
}
