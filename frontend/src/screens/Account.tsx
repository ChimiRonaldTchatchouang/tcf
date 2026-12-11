import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';

/** Jalon J2 : inscription par numéro de téléphone. En attendant, le résultat reste gardé sur le téléphone. */
export function Account() {
  const { t } = useTranslation();
  const navigate = useNavigate();
  return (
    <Screen
      title={t('account.title')}
      actions={
        <Button onClick={() => navigate('/diagnostic/resultat')}>{t('account.back')}</Button>
      }
    >
      <p className="text-body text-ink">{t('account.soon')}</p>
      <p className="text-callout text-ink-muted">{t('account.kept')}</p>
    </Screen>
  );
}
