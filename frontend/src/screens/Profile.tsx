import { useMutation, useQueryClient } from '@tanstack/react-query';
import { LogOut, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { AppShell } from '../components/AppShell';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { Choice } from '../components/Choice';
import { Field } from '../components/Field';
import { StatusBanner } from '../components/StatusBanner';
import { useMe, useSetMe, type Me } from '../features/account/useMe';
import { resetDiagnostic } from '../features/diagnostic/store';
import { setLocale, type Locale } from '../i18n';
import { api, ApiError } from '../lib/api';
import { setFeedbackSettings } from '../lib/feedback';

function Toggle({
  id,
  label,
  checked,
  onChange,
}: {
  id: string;
  label: string;
  checked: boolean;
  onChange: (v: boolean) => void;
}) {
  return (
    <label
      htmlFor={id}
      className="flex min-h-12 items-center justify-between gap-3 text-body text-ink"
    >
      {label}
      <input
        id={id}
        type="checkbox"
        role="switch"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
        className="h-6 w-10 accent-accent"
      />
    </label>
  );
}

export function Profile() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const client = useQueryClient();
  const me = useMe();
  const setMe = useSetMe();
  const user = me.data!;
  const [examDate, setExamDate] = useState(user.exam_date ?? '');
  const [confirmDelete, setConfirmDelete] = useState(false);

  const update = useMutation({
    mutationFn: (patch: Record<string, unknown>) =>
      api<{ user: Me }>('/me', { method: 'PATCH', body: patch }),
    onSuccess: ({ user: fresh }) => {
      setMe(fresh);
      setFeedbackSettings(fresh.settings);
      void client.invalidateQueries({ queryKey: ['home'] });
    },
  });

  const leave = async (path: string, method: 'POST' | 'DELETE') => {
    await api(path, { method });
    setMe(null);
    client.removeQueries({ queryKey: ['home'] });
    if (method === 'DELETE') resetDiagnostic(false);
    navigate('/bienvenue', { replace: true });
  };
  const logout = useMutation({ mutationFn: () => leave('/auth/logout', 'POST') });
  const destroy = useMutation({ mutationFn: () => leave('/me', 'DELETE') });

  const changeLocale = (locale: Locale) => {
    setLocale(locale);
    update.mutate({ locale });
  };

  return (
    <AppShell>
      <header className="flex flex-col gap-1">
        <h1 className="text-title-1 text-ink">{user.first_name}</h1>
        <p className="text-callout text-ink-muted tabular">{user.phone}</p>
      </header>

      <Card className="flex flex-col gap-4">
        <h2 className="text-title-2 text-ink">{t('profile.goal')}</h2>
        <div className="grid grid-cols-6 gap-2" role="group" aria-label={t('goal.target')}>
          {[5, 6, 7, 8, 9, 10].map((n) => (
            <Choice
              key={n}
              selected={user.target_nclc === n}
              onSelect={() => update.mutate({ target_nclc: n })}
            >
              <span className="tabular">{n}</span>
            </Choice>
          ))}
        </div>
        <Field
          id="profile-exam-date"
          type="date"
          label={t('goal.date')}
          value={examDate}
          onChange={(e) => setExamDate(e.target.value)}
          error={update.error instanceof ApiError ? update.error.fieldMessage('exam_date') : null}
        />
        <Button
          variant="secondary"
          className="bg-bg"
          disabled={!examDate || examDate === user.exam_date || update.isPending}
          onClick={() => update.mutate({ exam_date: examDate })}
        >
          {t('profile.save_date')}
        </Button>
        <p className="text-caption text-ink-muted">{t('profile.replan')}</p>
      </Card>

      <Card className="flex flex-col gap-2">
        <h2 className="text-title-2 text-ink">{t('profile.settings')}</h2>
        <div className="flex gap-3" role="group" aria-label={t('welcome.language')}>
          <Choice selected={user.locale === 'fr'} onSelect={() => changeLocale('fr')}>
            Français
          </Choice>
          <Choice selected={user.locale === 'en'} onSelect={() => changeLocale('en')}>
            English
          </Choice>
        </div>
        <Toggle
          id="sounds"
          label={t('profile.sounds')}
          checked={user.settings.sounds}
          onChange={(v) => update.mutate({ settings: { sounds: v } })}
        />
        <Toggle
          id="haptics"
          label={t('profile.haptics')}
          checked={user.settings.haptics}
          onChange={(v) => update.mutate({ settings: { haptics: v } })}
        />
      </Card>

      {update.isError && !(update.error instanceof ApiError && update.error.status === 422) && (
        <StatusBanner kind="error" />
      )}

      <Button variant="secondary" disabled={logout.isPending} onClick={() => logout.mutate()}>
        <LogOut size={20} strokeWidth={1.75} aria-hidden="true" />
        {t('profile.logout')}
      </Button>

      <section className="flex flex-col gap-2 rounded-md border-2 border-line p-4">
        {!confirmDelete ? (
          <Button variant="ghost" className="text-danger" onClick={() => setConfirmDelete(true)}>
            <Trash2 size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('profile.delete')}
          </Button>
        ) : (
          <>
            <p className="text-callout text-ink">{t('profile.delete_confirm')}</p>
            <Button variant="secondary" onClick={() => setConfirmDelete(false)}>
              {t('profile.keep')}
            </Button>
            <Button
              variant="ghost"
              className="text-danger"
              disabled={destroy.isPending}
              onClick={() => destroy.mutate()}
            >
              {t('profile.delete_now')}
            </Button>
          </>
        )}
      </section>
    </AppShell>
  );
}
