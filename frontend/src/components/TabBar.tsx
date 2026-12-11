import { BookOpenCheck, House, Timer, UserRound } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { cx } from '../lib/cx';

export type Tab = 'home' | 'practice' | 'exams' | 'profile';

const TABS: Array<{ id: Tab; icon: typeof House }> = [
  { id: 'home', icon: House },
  { id: 'practice', icon: BookOpenCheck },
  { id: 'exams', icon: Timer },
  { id: 'profile', icon: UserRound },
];

export function TabBar({ active, onChange }: { active: Tab; onChange?: (tab: Tab) => void }) {
  const { t } = useTranslation();
  return (
    <nav aria-label="Navigation" className="flex border-t border-line bg-bg">
      {TABS.map(({ id, icon: Icon }) => (
        <button
          key={id}
          type="button"
          aria-current={active === id ? 'page' : undefined}
          onClick={() => onChange?.(id)}
          className={cx(
            'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 text-caption',
            active === id ? 'text-accent' : 'text-ink-muted',
          )}
        >
          <Icon size={24} strokeWidth={1.75} aria-hidden="true" />
          {t(`tabs.${id}`)}
        </button>
      ))}
    </nav>
  );
}
