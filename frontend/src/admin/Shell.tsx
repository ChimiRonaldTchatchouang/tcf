import {
  Banknote,
  Bot,
  FileStack,
  Inbox,
  LayoutGrid,
  Lock,
  Mail,
  Search,
  ServerCog,
  ShieldCheck,
  Users,
  type LucideIcon,
} from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { NavLink, useNavigate } from 'react-router';
import { cx } from '../lib/cx';
import { NS } from './i18n';
import { Avatar } from './ui/Avatar';
import { CircleButton } from './ui/CircleButton';

const NAV: Array<{ to: string; key: string; icon: LucideIcon; end?: boolean }> = [
  { to: '/admin', key: 'overview', icon: LayoutGrid, end: true },
  { to: '/admin/candidats', key: 'users', icon: Users },
  { to: '/admin/demandes', key: 'requests', icon: Inbox },
  { to: '/admin/finances', key: 'finances', icon: Banknote },
  { to: '/admin/contenu', key: 'content', icon: FileStack },
  { to: '/admin/ia', key: 'ai', icon: Bot },
  { to: '/admin/emails', key: 'emails', icon: Mail },
  { to: '/admin/systeme', key: 'system', icon: ServerCog },
  { to: '/admin/acces', key: 'admins', icon: ShieldCheck },
];

/**
 * Cadre de l'espace admin : rail sombre flottant à gauche (maquettes), barre de recherche en haut,
 * contenu sur fond `surface` avec des blocs `bg`. Sur mobile, le rail devient une barre en bas.
 */
export function Shell({
  name,
  onLock,
  children,
}: {
  name: string;
  onLock: () => void;
  children: ReactNode;
}) {
  const { t } = useTranslation(NS);
  const navigate = useNavigate();
  const [q, setQ] = useState('');

  const search = (e: FormEvent) => {
    e.preventDefault();
    navigate(`/admin/candidats?q=${encodeURIComponent(q.trim())}`);
  };

  return (
    <div className="min-h-dvh bg-surface text-ink lg:flex">
      <nav
        aria-label={t('brand')}
        className="fixed inset-x-2 bottom-2 z-10 flex justify-between gap-1 overflow-x-auto rounded-lg bg-ink px-2 py-2 text-bg lg:overflow-x-visible lg:overflow-y-auto lg:sticky lg:inset-auto lg:top-4 lg:m-4 lg:h-[calc(100dvh-32px)] lg:w-24 lg:flex-col lg:justify-start lg:gap-2 lg:px-0 lg:py-4"
      >
        <img
          src="/app/icon.svg"
          alt=""
          width={40}
          height={40}
          className="mx-auto mb-4 hidden rounded-sm lg:block"
        />
        {NAV.map(({ to, key, icon: Icon, end }) => (
          <NavLink
            key={to}
            to={to}
            end={end}
            title={t(`nav.${key}`)}
            className="group flex min-h-12 min-w-12 shrink-0 flex-col items-center gap-1 lg:mx-auto"
          >
            {({ isActive }) => (
              <>
                <span
                  className={cx(
                    'flex size-12 items-center justify-center rounded-full transition-colors duration-[120ms]',
                    isActive ? 'bg-accent text-on-accent' : 'text-bg group-hover:bg-bg/15',
                  )}
                >
                  <Icon size={24} strokeWidth={1.75} aria-hidden="true" />
                </span>
                <span className="sr-only text-caption lg:not-sr-only lg:text-center">
                  {t(`nav.${key}`)}
                </span>
              </>
            )}
          </NavLink>
        ))}
      </nav>

      <div className="flex min-w-0 flex-1 flex-col pb-24 lg:pb-0">
        <header className="mx-auto flex w-full max-w-admin items-center gap-3 px-5 pt-5 lg:px-8">
          <form role="search" onSubmit={search} className="flex min-w-0 flex-1">
            <label className="flex min-h-12 w-full max-w-content items-center gap-2 rounded-full bg-bg px-4 text-ink-muted">
              <Search size={20} strokeWidth={1.75} aria-hidden="true" />
              <span className="sr-only">{t('top.searchLabel')}</span>
              <input
                type="search"
                value={q}
                onChange={(e) => setQ(e.target.value)}
                placeholder={t('top.search')}
                className="min-w-0 flex-1 bg-transparent text-callout text-ink outline-none placeholder:text-ink-muted"
              />
            </label>
          </form>
          <CircleButton icon={Lock} label={t('top.lock')} tone="bg" onClick={onLock} />
          <span className="hidden items-center gap-2 lg:flex">
            <Avatar name={name} />
            <span className="text-headline">{name}</span>
          </span>
        </header>
        <main className="mx-auto flex w-full max-w-admin flex-col gap-6 px-5 py-6 lg:px-8">
          {children}
        </main>
      </div>
    </div>
  );
}
