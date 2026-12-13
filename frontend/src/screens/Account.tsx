import { useMutation } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Eye, EyeOff } from 'lucide-react';
import { Navigate, useNavigate, useSearchParams } from 'react-router';
import { Button } from '../components/Button';
import { Field } from '../components/Field';
import { AuthLayout } from '../components/AuthLayout';
import { StatusBanner } from '../components/StatusBanner';
import { useMe, useSetMe, type Me } from '../features/account/useMe';
import { getDiagnostic } from '../features/diagnostic/store';
import { api, ApiError } from '../lib/api';

type Mode = 'register' | 'login';

interface OtpResponse {
  email: string;
  exists: boolean;
  resend_after: number;
  debug_code: string | null;
}

function errorOf(error: unknown, field?: string): string | null {
  if (error instanceof ApiError) return error.fieldMessage(field);
  return null;
}

export function Account() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const [params] = useSearchParams();
  const me = useMe();
  const setMe = useSetMe();
  const [mode, setMode] = useState<Mode>(params.get('mode') === 'login' ? 'login' : 'register');
  const [email, setEmail] = useState('');
  const [otp, setOtp] = useState<OtpResponse | null>(null);
  const [code, setCode] = useState('');
  const [firstName, setFirstName] = useState('');
  const [password, setPassword] = useState('');
  const [reveal, setReveal] = useState(false);
  const [countdown, setCountdown] = useState(0);
  const diagnostic = getDiagnostic();

  useEffect(() => {
    if (countdown <= 0) return;
    const id = window.setTimeout(() => setCountdown((c) => c - 1), 1000);
    return () => window.clearTimeout(id);
  }, [countdown]);

  const sendCode = useMutation({
    mutationFn: () => api<OtpResponse>('/auth/otp', { body: { email: email.trim() } }),
    onSuccess: (data) => {
      if (data.exists) {
        setMode('login');
        return;
      }
      setOtp(data);
      setCountdown(data.resend_after);
    },
  });

  const register = useMutation({
    mutationFn: () =>
      api<{ user: Me }>('/auth/register', {
        body: {
          email: otp?.email,
          code,
          password,
          first_name: firstName,
          locale: i18n.language === 'en' ? 'en' : 'fr',
          // Diagnostic fait avant l'inscription (ancien parcours) : rattaché au compte s'il existe.
          profile: diagnostic.profile,
          diagnostic:
            diagnostic.profile && diagnostic.answers.co.length + diagnostic.answers.ce.length > 0
              ? { answers: diagnostic.answers, writing: diagnostic.writing || null }
              : null,
        },
      }),
    onSuccess: ({ user }) => {
      setMe(user);
      navigate('/accueil', { replace: true });
    },
  });

  const login = useMutation({
    mutationFn: () => api<{ user: Me }>('/auth/login', { body: { email: email.trim(), password } }),
    onSuccess: ({ user }) => {
      setMe(user);
      navigate('/accueil', { replace: true });
    },
  });

  if (me.data) return <Navigate to="/accueil" replace />;

  const showPassword = (
    <button
      type="button"
      onClick={() => setReveal((v) => !v)}
      aria-pressed={reveal}
      aria-label={t(reveal ? 'account.hide_password' : 'account.show_password')}
      className="flex size-12 items-center justify-center text-ink-muted"
    >
      {reveal ? (
        <EyeOff size={20} strokeWidth={1.75} aria-hidden />
      ) : (
        <Eye size={20} strokeWidth={1.75} aria-hidden />
      )}
    </button>
  );

  const switchTo = (next: Mode) => (
    <p className="flex flex-wrap items-center justify-center gap-x-1">
      {t(next === 'login' ? 'account.have_account' : 'account.no_account')}{' '}
      <button
        type="button"
        onClick={() => setMode(next)}
        className="min-h-12 px-1 text-headline text-accent"
      >
        {t(next === 'login' ? 'account.to_login' : 'account.to_register')}
      </button>
    </p>
  );

  if (mode === 'login') {
    return (
      <AuthLayout
        title={t('account.login_title')}
        lead={t('account.login_lead')}
        footer={switchTo('register')}
        actions={
          <Button
            disabled={!email.trim() || !password || login.isPending}
            onClick={() => login.mutate()}
          >
            {login.isPending ? t('common.loading') : t('account.login_submit')}
          </Button>
        }
      >
        {sendCode.data?.exists && <p className="text-callout text-ink">{t('account.already')}</p>}
        <Field
          id="email"
          type="email"
          inputMode="email"
          autoComplete="email"
          autoCapitalize="none"
          spellCheck={false}
          label={t('account.email')}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          error={errorOf(login.error, 'email')}
        />
        <Field
          id="password"
          type={reveal ? 'text' : 'password'}
          autoComplete="current-password"
          label={t('account.password')}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          trailing={showPassword}
        />
        {login.error && !(login.error instanceof ApiError && login.error.status === 422) && (
          <StatusBanner kind="error" onRetry={() => login.mutate()} />
        )}
      </AuthLayout>
    );
  }

  const detailsOk = firstName.trim() !== '' && email.trim() !== '' && password.length >= 8;

  // Étape 1 : prénom, e-mail et mot de passe sur un seul formulaire, comme la connexion.
  if (!otp) {
    return (
      <AuthLayout
        title={t('account.register_title')}
        lead={t('account.register_lead')}
        footer={switchTo('login')}
        actions={
          <Button disabled={!detailsOk || sendCode.isPending} onClick={() => sendCode.mutate()}>
            {sendCode.isPending ? t('common.loading') : t('account.send_code')}
          </Button>
        }
      >
        <Field
          id="first-name"
          label={t('account.first_name')}
          autoComplete="given-name"
          value={firstName}
          onChange={(e) => setFirstName(e.target.value)}
        />
        <Field
          id="email"
          type="email"
          inputMode="email"
          autoComplete="email"
          autoCapitalize="none"
          spellCheck={false}
          label={t('account.email')}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          error={errorOf(sendCode.error, 'email')}
        />
        <Field
          id="new-password"
          type={reveal ? 'text' : 'password'}
          autoComplete="new-password"
          label={t('account.password')}
          hint={t('account.password_hint')}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          trailing={showPassword}
        />
        {sendCode.error && !errorOf(sendCode.error, 'email') && (
          <StatusBanner kind="error" onRetry={() => sendCode.mutate()} />
        )}
      </AuthLayout>
    );
  }

  return (
    <AuthLayout
      title={t('account.verify_title')}
      lead={t('account.code_sent', { email: otp.email })}
      actions={
        <Button
          disabled={code.length !== 6 || !detailsOk || register.isPending}
          onClick={() => register.mutate()}
        >
          {register.isPending ? t('common.loading') : t('account.create')}
        </Button>
      }
    >
      {otp.debug_code && (
        <p className="rounded-md bg-bg p-4 text-callout text-ink">
          {t('account.debug_code')} <span className="text-headline tabular">{otp.debug_code}</span>
        </p>
      )}
      <Field
        id="code"
        label={t('account.code')}
        inputMode="numeric"
        autoComplete="one-time-code"
        maxLength={6}
        value={code}
        onChange={(e) => setCode(e.target.value.replace(/\D/g, ''))}
        error={errorOf(register.error, 'code')}
      />
      <Button
        variant="ghost"
        disabled={countdown > 0 || sendCode.isPending}
        onClick={() => sendCode.mutate()}
      >
        {countdown > 0 ? t('account.resend_in', { count: countdown }) : t('account.resend')}
      </Button>
      {(errorOf(register.error, 'first_name') || errorOf(register.error, 'password')) && (
        <p className="text-callout text-danger">
          {errorOf(register.error, 'first_name') ?? errorOf(register.error, 'password')}
        </p>
      )}
      <Button variant="ghost" onClick={() => setOtp(null)}>
        {t('account.edit_details')}
      </Button>
      {errorOf(register.error, 'email') && (
        <p className="text-callout text-danger">{errorOf(register.error, 'email')}</p>
      )}
      {register.error && !(register.error instanceof ApiError && register.error.status === 422) && (
        <StatusBanner kind="error" onRetry={() => register.mutate()} />
      )}
    </AuthLayout>
  );
}
