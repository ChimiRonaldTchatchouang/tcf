import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

/** En-tête de page : grand titre à gauche, chiffres clés en pastilles à droite (maquette). */
export function PageHeader({
  title,
  back,
  children,
}: {
  title: ReactNode;
  back?: ReactNode;
  children?: ReactNode;
}) {
  return (
    <header className="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
      <div className="flex items-center gap-4">
        {back}
        <h1 className="text-title-1 lg:text-display">{title}</h1>
      </div>
      {children && <div className="flex flex-wrap gap-x-8 gap-y-4">{children}</div>}
    </header>
  );
}

export function KpiChip({
  icon: Icon,
  value,
  label,
  badge,
}: {
  icon: LucideIcon;
  value: ReactNode;
  label: ReactNode;
  badge?: ReactNode;
}) {
  return (
    <div className="flex items-center gap-3">
      <span className="flex size-12 items-center justify-center rounded-full bg-bg text-ink">
        <Icon size={20} strokeWidth={1.75} aria-hidden="true" />
      </span>
      <div className="flex flex-col">
        <span className="flex items-center gap-2">
          <span className="text-title-2 tabular">{value}</span>
          {badge && (
            <span className="rounded-full bg-accent-soft px-2 py-1 text-caption text-ink tabular">
              {badge}
            </span>
          )}
        </span>
        <span className="text-caption text-ink-muted">{label}</span>
      </div>
    </div>
  );
}
