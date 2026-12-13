import { useEffect, useRef, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { NS } from '../i18n';

/**
 * Confirmation d'une action sensible : <dialog> natif (focus piégé, Échap), feuille en bas sur mobile,
 * centrée sur ordinateur. Seul élément flottant : il porte shadow-float.
 */
export function Dialog({
  open,
  title,
  children,
  confirmLabel,
  danger = false,
  busy = false,
  confirmDisabled = false,
  onConfirm,
  onClose,
}: {
  open: boolean;
  title: string;
  children: ReactNode;
  confirmLabel: string;
  danger?: boolean;
  busy?: boolean;
  confirmDisabled?: boolean;
  onConfirm: () => void;
  onClose: () => void;
}) {
  const { t } = useTranslation(NS);
  const ref = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    if (open && !el.open) el.showModal?.();
    if (!open && el.open) el.close?.();
  }, [open]);

  if (!open) return null;
  return (
    <dialog
      ref={ref}
      open
      aria-labelledby="admin-dialog-title"
      onCancel={(e) => {
        e.preventDefault();
        onClose();
      }}
      className="fixed inset-x-0 bottom-0 m-0 w-full max-w-none rounded-t-lg bg-bg p-6 text-ink shadow-float backdrop:bg-ink/40 lg:inset-0 lg:m-auto lg:h-fit lg:max-w-content lg:rounded-lg"
    >
      <div className="flex flex-col gap-4">
        <h2 id="admin-dialog-title" className="text-title-2">
          {title}
        </h2>
        {children}
        <div className="flex flex-col-reverse gap-3 lg:flex-row lg:justify-end">
          <button
            type="button"
            onClick={onClose}
            className="min-h-12 rounded-full bg-surface px-5 text-headline"
          >
            {t('common.cancel')}
          </button>
          <button
            type="button"
            onClick={onConfirm}
            disabled={busy || confirmDisabled}
            className={
              (danger ? 'bg-danger text-on-accent' : 'bg-accent text-on-accent') +
              ' min-h-13 rounded-full px-6 text-headline disabled:cursor-not-allowed disabled:opacity-40'
            }
          >
            {confirmLabel}
          </button>
        </div>
      </div>
    </dialog>
  );
}
