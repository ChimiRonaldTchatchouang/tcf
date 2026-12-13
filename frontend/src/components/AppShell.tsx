import type { ReactNode } from 'react';
import { useLocation, useNavigate } from 'react-router';
import { useOnline } from '../lib/useOnline';
import { StatusBanner } from './StatusBanner';
import { TabBar, type Tab } from './TabBar';

const PATHS: Record<Tab, string> = {
  home: '/accueil',
  practice: '/entrainement',
  exams: '/examens',
  profile: '/profil',
};

/** Écrans de l'app connectée : contenu centré et barre d'onglets en bas. */
export function AppShell({ children }: { children: ReactNode }) {
  const online = useOnline();
  const navigate = useNavigate();
  const { pathname } = useLocation();
  const active = (Object.keys(PATHS) as Tab[]).find((t) => pathname.startsWith(PATHS[t])) ?? 'home';

  return (
    <div className="flex min-h-dvh flex-col bg-bg">
      <main className="rise-in mx-auto flex w-full max-w-content flex-1 flex-col gap-6 px-5 pt-8 pb-28">
        {!online && <StatusBanner kind="offline" />}
        {children}
      </main>
      <div className="fixed inset-x-0 bottom-0 pb-[env(safe-area-inset-bottom)] bg-bg">
        <div className="mx-auto max-w-content">
          <TabBar active={active} onChange={(tab) => navigate(PATHS[tab])} />
        </div>
      </div>
    </div>
  );
}
