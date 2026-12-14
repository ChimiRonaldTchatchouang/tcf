import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CalendarPlus, Download, LogOut, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { AppShell } from '../components/AppShell';
import { Button, LinkButton } from '../components/Button';
import { Card } from '../components/Card';
import { Choice } from '../components/Choice';
import { Field } from '../components/Field';
import { StatusBanner } from '../components/StatusBanner';
import { useMe, useSetMe, type Me } from '../features/account/useMe';
import { resetDiagnostic } from '../features/diagnostic/store';
import { resetPractice } from '../features/practice/store';
import { clearDrafts } from '../features/writing/drafts';
import { setLocale, type Locale } from '../i18n';
import { api, ApiError } from '../lib/api';
import { setFeedbackSettings } from '../lib/feedback';
import { getTheme, setTheme } from '../lib/theme';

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
  const me = useMe();
  // Juste après la déconnexion, le compte n'est plus là : l'écran laisse la place au retour à l'accueil.
  if (!me.data) return null;
  return <ProfileScreen user={me.data} />;
}

function ProfileScreen({ user }: { user: Me }) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const client = useQueryClient();
  const setMe = useSetMe();
  const [examDate, setExamDate] = useState(user.exam_date ?? '');
  const [confirmDelete, setConfirmDelete] = useState(false);
  const [studyTime, setStudyTime] = useState(user.study_time);
  const [dark, setDark] = useState(() => getTheme() === 'dark');
  const plan = useQuery({
    queryKey: ['study-plan'],
    queryFn: () =>
      api<{ calendar: { google_daily: string | null; google_exam: string | null } }>('/study-plan'),
    retry: false,
  });

  const update = useMutation({
    mutationFn: (patch: Record<string, unknown>) =>
      api<{ user: Me }>('/me', { method: 'PATCH', body: patch }),
    onSuccess: ({ user: fresh }) => {
      setMe(fresh);
      setFeedbackSettings(fresh.settings);
      void client.invalidateQueries({ queryKey: ['home'] });
      void client.invalidateQueries({ queryKey: ['study-plan'] });
    },
  });

  const leave = async (path: string, method: 'POST' | 'DELETE') => {
    try {
      await api(path, { method });
    } catch (error) {
      // Suppression : on doit être sûr que le serveur l'a faite. Déconnexion : on sort quand même de l'app
      // (session déjà expirée, réseau coupé…), le serveur oubliera la session de lui-même.
      if (method === 'DELETE') throw error;
    }
    resetPractice();
    clearDrafts();
    if (method === 'DELETE') resetDiagnostic(false);
    navigate('/bienvenue', { replace: true });
    client.clear();
    setMe(null);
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
        <p className="text-callout text-ink-muted">{user.email}</p>
      </header>

      <Card tone="ce" hover={false} className="flex flex-col gap-4">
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

      <Card tone="eo" hover={false} className="flex flex-col gap-3">
        <h2 className="text-title-2 text-ink">{t('profile.agenda')}</h2>
        <Field
          id="study-time"
          type="time"
          label={t('profile.study_time')}
          hint={t('profile.study_time_hint')}
          value={studyTime}
          onChange={(e) => setStudyTime(e.target.value)}
          onBlur={() => {
            if (studyTime && studyTime !== user.study_time)
              update.mutate({ study_time: studyTime });
          }}
          error={update.error instanceof ApiError ? update.error.fieldMessage('study_time') : null}
        />
        {plan.data?.calendar.google_daily && (
          <LinkButton
            className="bg-bg"
            href={plan.data.calendar.google_daily}
            target="_blank"
            rel="noopener noreferrer"
          >
            <CalendarPlus size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('profile.google_calendar')}
          </LinkButton>
        )}
        {plan.data && (
          <LinkButton variant="ghost" href="/api/v1/study-plan/calendar.ics" download>
            <Download size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('profile.ics')}
          </LinkButton>
        )}
        <Toggle
          id="email-daily"
          label={t('profile.email_daily')}
          checked={user.settings.email_daily}
          onChange={(v) => update.mutate({ settings: { email_daily: v } })}
        />
        <Toggle
          id="email-reminders"
          label={t('profile.email_reminders')}
          checked={user.settings.email_reminders}
          onChange={(v) => update.mutate({ settings: { email_reminders: v } })}
        />
      </Card>

      <Card tone="sun" hover={false} className="flex flex-col gap-2">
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
          id="dark-theme"
          label={t('profile.dark_theme')}
          checked={dark}
          onChange={(v) => {
            setTheme(v ? 'dark' : 'light');
            setDark(v);
          }}
        />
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
