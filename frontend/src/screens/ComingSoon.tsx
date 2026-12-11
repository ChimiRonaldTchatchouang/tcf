import { useTranslation } from 'react-i18next';
import { AppShell } from '../components/AppShell';
import { StatusBanner } from '../components/StatusBanner';

/** Onglets dont le contenu arrive aux jalons suivants (entraînement J3, examens blancs J4). */
export function ComingSoon({ tab }: { tab: 'practice' | 'exams' }) {
  const { t } = useTranslation();
  return (
    <AppShell>
      <h1 className="text-title-1 text-ink">{t(`tabs.${tab}`)}</h1>
      <p className="text-body text-ink-muted">{t(`soon.${tab}`)}</p>
      <StatusBanner kind="locked" />
    </AppShell>
  );
}
