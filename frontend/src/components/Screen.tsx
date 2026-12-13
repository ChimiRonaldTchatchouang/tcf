import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { useOnline } from '../lib/useOnline';
import { StatusBanner } from './StatusBanner';

interface Props {
  title?: ReactNode;
  top?: ReactNode;
  children: ReactNode;
  /** Zone d'action en bas d'écran, à portée de pouce (bouton principal). */
  actions?: ReactNode;
  /** Dans un panneau (connexion en deux colonnes) : sur grand écran, l'action suit le formulaire au lieu d'être collée en bas. */
  inPanel?: boolean;
}

/** Gabarit d'écran : contenu centré (640 px max), bandeau hors ligne, actions collées en bas. */
export function Screen({ title, top, children, actions, inPanel = false }: Props) {
  const online = useOnline();
  const { t } = useTranslation();
  return (
    <div className={`flex min-h-dvh flex-col bg-bg ${inPanel ? 'lg:min-h-0 lg:py-8' : ''}`}>
      <main
        className={`mx-auto flex w-full max-w-content flex-1 flex-col gap-6 px-5 pt-8 pb-6 ${inPanel ? 'lg:flex-none' : ''}`}
      >
        {!online && <StatusBanner kind="offline" />}
        {top}
        {title && <h1 className="text-title-1 text-ink">{title}</h1>}
        {children}
      </main>
      {actions && (
        <div
          className={`sticky bottom-0 border-t border-line bg-bg ${inPanel ? 'lg:static lg:border-0' : ''}`}
        >
          <div
            className="mx-auto flex w-full max-w-content flex-col gap-2 px-5 pt-3 pb-[max(env(safe-area-inset-bottom),12px)]"
            aria-label={t('common.actions')}
          >
            {actions}
          </div>
        </div>
      )}
    </div>
  );
}
