/** Barre de progression linéaire, annoncée aux lecteurs d'écran. */
export function Progress({ value, max, label }: { value: number; max: number; label: string }) {
  return (
    <div
      role="progressbar"
      aria-valuemin={0}
      aria-valuemax={max}
      aria-valuenow={value}
      aria-label={label}
      className="h-2 w-full overflow-hidden rounded-sm bg-surface"
    >
      <div
        className="h-full rounded-sm bg-accent transition-[width] duration-200 ease-out"
        style={{ width: `${(100 * value) / max}%` }}
      />
    </div>
  );
}
