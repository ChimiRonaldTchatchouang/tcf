import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { Choice } from '../components/Choice';
import { Screen } from '../components/Screen';
import { setLocale } from '../i18n';
import { getDiagnostic } from '../features/diagnostic/store';

export function Welcome() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const started = getDiagnostic().profile !== null;

  return (
    <Screen
      actions={
        <>
          <Button onClick={() => navigate(started ? '/diagnostic' : '/objectif')}>
            {started ? t('welcome.resume') : t('welcome.start')}
          </Button>
          <Button variant="ghost" onClick={() => navigate('/compte?mode=login')}>
            {t('welcome.login')}
          </Button>
        </>
      }
    >
      <img src={`${import.meta.env.BASE_URL}icon.svg`} alt="" width={64} height={64} />
      <div className="flex flex-col gap-2">
        <h1 className="text-display text-ink">{t('welcome.title')}</h1>
        <p className="text-body text-ink-muted">{t('welcome.subtitle')}</p>
      </div>
      <ul className="flex flex-col gap-3 text-callout text-ink">
        <li>{t('welcome.point1')}</li>
        <li>{t('welcome.point2')}</li>
        <li>{t('welcome.point3')}</li>
      </ul>
      <section className="flex flex-col gap-2" aria-labelledby="lang-label">
        <h2 id="lang-label" className="text-headline text-ink">
          {t('welcome.language')}
        </h2>
        <div className="flex gap-3">
          <Choice selected={i18n.language !== 'en'} onSelect={() => setLocale('fr')}>
            Français
          </Choice>
          <Choice selected={i18n.language === 'en'} onSelect={() => setLocale('en')}>
            English
          </Choice>
        </div>
      </section>
    </Screen>
  );
}
