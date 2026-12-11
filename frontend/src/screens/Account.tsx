import { useMutation } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate, useSearchParams } from 'react-router';
import { Button } from '../components/Button';
import { Choice } from '../components/Choice';
import { Field } from '../components/Field';
import { fullPhone, PhoneInput } from '../components/PhoneInput';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import { useMe, useSetMe, type Me } from '../features/account/useMe';
import { getDiagnostic } from '../features/diagnostic/store';
import { api, ApiError } from '../lib/api';

type Mode = 'register' | 'login';

interface OtpResponse {
  phone: string;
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
  const [prefix, setPrefix] = useState('+237');
  const [number, setNumber] = useState('');
  const [otp, setOtp] = useState<OtpResponse | null>(null);
  const [code, setCode] = useState('');
  const [firstName, setFirstName] = useState('');
  const [password, setPassword] = useState('');
  const [countdown, setCountdown] = useState(0);
  const diagnostic = getDiagnostic();

  useEffect(() => {
    if (countdown <= 0) return;
    const id = window.setTimeout(() => setCountdown((c) => c - 1), 1000);
    return () => window.clearTimeout(id);
  }, [countdown]);

  const sendCode = useMutation({
    mutationFn: () => api<OtpResponse>('/auth/otp', { body: { phone: fullPhone(prefix, number) } }),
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
          phone: otp?.phone,
          code,
          password,
          first_name: firstName,
          locale: i18n.language === 'en' ? 'en' : 'fr',
          profile: diagnostic.profile,
          diagnostic:
            diagnostic.answers.co.length + diagnostic.answers.ce.length > 0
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
    mutationFn: () =>
      api<{ user: Me }>('/auth/login', { body: { phone: fullPhone(prefix, number), password } }),
    onSuccess: ({ user }) => {
      setMe(user);
      navigate('/accueil', { replace: true });
    },
  });

  if (me.data) return <Navigate to="/accueil" replace />;
  // L'inscription a besoin de l'objectif (date d'examen) : on le demande d'abord.
  if (mode === 'register' && !diagnostic.profile) return <Navigate to="/objectif" replace />;

  const switcher = (
    <div className="flex gap-3" role="group" aria-label={t('account.mode')}>
      <Choice selected={mode === 'register'} onSelect={() => setMode('register')}>
        {t('account.register')}
      </Choice>
      <Choice selected={mode === 'login'} onSelect={() => setMode('login')}>
        {t('account.login')}
      </Choice>
    </div>
  );

  if (mode === 'login') {
    return (
      <Screen
        title={t('account.login_title')}
        actions={
          <Button disabled={!number || !password || login.isPending} onClick={() => login.mutate()}>
            {login.isPending ? t('common.loading') : t('account.login_submit')}
          </Button>
        }
      >
        {switcher}
        {sendCode.data?.exists && <p className="text-callout text-ink">{t('account.already')}</p>}
        <PhoneInput
          prefix={prefix}
          number={number}
          onChange={(p, n) => {
            setPrefix(p);
            setNumber(n);
          }}
          error={errorOf(login.error, 'phone')}
        />
        <Field
          id="password"
          type="password"
          autoComplete="current-password"
          label={t('account.password')}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        {login.error && !(login.error instanceof ApiError && login.error.status === 422) && (
          <StatusBanner kind="error" onRetry={() => login.mutate()} />
        )}
      </Screen>
    );
  }

  if (!otp) {
    return (
      <Screen
        title={t('account.register_title')}
        actions={
          <Button disabled={!number || sendCode.isPending} onClick={() => sendCode.mutate()}>
            {sendCode.isPending ? t('common.loading') : t('account.send_code')}
          </Button>
        }
      >
        {switcher}
        <p className="text-callout text-ink-muted">{t('account.why_phone')}</p>
        <PhoneInput
          prefix={prefix}
          number={number}
          onChange={(p, n) => {
            setPrefix(p);
            setNumber(n);
          }}
          error={errorOf(sendCode.error, 'phone')}
        />
        {sendCode.error && !errorOf(sendCode.error, 'phone') && (
          <StatusBanner kind="error" onRetry={() => sendCode.mutate()} />
        )}
      </Screen>
    );
  }

  return (
    <Screen
      title={t('account.verify_title')}
      actions={
        <Button
          disabled={
            code.length !== 6 || !firstName.trim() || password.length < 8 || register.isPending
          }
          onClick={() => register.mutate()}
        >
          {register.isPending ? t('common.loading') : t('account.create')}
        </Button>
      }
    >
      <p className="text-body text-ink">{t('account.code_sent', { phone: otp.phone })}</p>
      {otp.debug_code && (
        <p className="rounded-md bg-surface p-4 text-callout text-ink">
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
      <Field
        id="first-name"
        label={t('account.first_name')}
        autoComplete="given-name"
        value={firstName}
        onChange={(e) => setFirstName(e.target.value)}
        error={errorOf(register.error, 'first_name')}
      />
      <Field
        id="new-password"
        type="password"
        autoComplete="new-password"
        label={t('account.password')}
        hint={t('account.password_hint')}
        value={password}
        onChange={(e) => setPassword(e.target.value)}
        error={errorOf(register.error, 'password')}
      />
      {errorOf(register.error, 'phone') && (
        <p className="text-callout text-danger">{errorOf(register.error, 'phone')}</p>
      )}
      {register.error && !(register.error instanceof ApiError && register.error.status === 422) && (
        <StatusBanner kind="error" onRetry={() => register.mutate()} />
      )}
    </Screen>
  );
}
