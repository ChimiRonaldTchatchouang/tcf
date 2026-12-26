import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Check } from 'lucide-react';
import { useOnline } from '../lib/useOnline';
import { StatusBanner } from './StatusBanner';

interface Props {
  title: ReactNode;
  lead?: ReactNode;
  children: ReactNode;
  /** Action principale, placée sous les champs (formulaire court : reste à portée de pouce). */
  actions: ReactNode;
  /** Lien vers l'autre formulaire (connexion ↔ inscription). */
  footer?: ReactNode;
}

/**
 * Connexion et inscription.
 * Mobile : en-tête accent avec grand titre, puis une carte claire arrondie qui remonte par-dessus.
 * À partir de 1024 px : panneau de marque sombre à gauche (photo, promesse), formulaire à droite.
 */
export function AuthLayout({ title, lead, children, actions, footer }: Props) {
  const { t } = useTranslation();
  const online = useOnline();
  const points = t('account.aside.points', { returnObjects: true }) as string[];
  return (
    <div className="min-h-dvh bg-accent lg:grid lg:grid-cols-2 lg:bg-bg">
      <aside
        aria-label={t('account.aside.label')}
        className="sticky top-4 m-4 hidden h-[calc(100dvh-32px)] flex-col gap-6 overflow-hidden rounded-lg bg-ink p-8 text-bg lg:flex"
      >
        <a href="/" className="flex min-h-12 w-fit items-center gap-2 text-title-2">
          <img
            src="/brand/trust-learning-mark.svg"
            alt=""
            width={36}
            height={36}
            className="rounded-sm"
          />
          <span>Trust Learning</span>
        </a>
        <div className="min-h-0 flex-1 overflow-hidden rounded-lg">
          <picture>
            <source
              type="image/webp"
              srcSet="/images/site/ensemble-480.webp 480w, /images/site/ensemble-960.webp 960w"
              sizes="560px"
            />
            <img
              src="/images/site/ensemble-480.jpg"
              alt={t('account.aside.photo')}
              width={480}
              height={600}
              loading="lazy"
              decoding="async"
              className="h-full w-full object-cover"
            />
          </picture>
        </div>
        <div className="flex flex-col gap-3">
          <p className="text-title-1">{t('account.aside.title')}</p>
          <ul className="flex flex-col gap-2">
            {points.map((point) => (
              <li key={point} className="flex items-center gap-2 text-callout text-line">
                <Check size={20} strokeWidth={1.75} aria-hidden className="shrink-0 text-bg" />
                {point}
              </li>
            ))}
          </ul>
        </div>
      </aside>

      <div className="flex min-h-dvh flex-col lg:justify-center">
        <header className="relative overflow-hidden px-6 pt-6 pb-14 text-on-accent lg:mx-auto lg:w-full lg:max-w-content lg:px-5 lg:pb-6 lg:text-ink">
          {/* Deux formes douces, comme sur le modèle : décor du seul en-tête mobile. */}
          <span
            aria-hidden
            className="absolute -top-10 -right-12 size-48 rotate-45 rounded-lg bg-on-accent opacity-10 lg:hidden"
          />
          <span
            aria-hidden
            className="absolute top-20 -right-4 size-28 rotate-45 rounded-lg bg-on-accent opacity-10 lg:hidden"
          />
          <a
            href="/"
            className="relative mb-8 flex min-h-12 w-fit items-center gap-2 text-title-2 lg:hidden"
          >
            <span className="flex size-11 items-center justify-center rounded-md bg-bg">
              <img
                src="/brand/trust-learning-mark.svg"
                alt=""
                width={36}
                height={36}
                className="rounded-sm"
              />
            </span>
            <span>Trust Learning</span>
          </a>
          <h1 className="relative text-display">{title}</h1>
          {lead && (
            <p className="relative mt-2 text-body opacity-90 lg:text-ink-muted lg:opacity-100">
              {lead}
            </p>
          )}
        </header>
        <main className="-mt-8 flex flex-1 flex-col gap-5 rounded-t-lg bg-surface px-5 pt-8 pb-[max(env(safe-area-inset-bottom),24px)] lg:mx-auto lg:mt-0 lg:w-full lg:max-w-content lg:flex-none lg:rounded-none lg:bg-bg lg:pt-2">
          {!online && <StatusBanner kind="offline" />}
          {children}
          <div className="flex flex-col gap-2 pt-2">{actions}</div>
          {footer && (
            <div className="mt-auto pt-6 text-center text-callout text-ink-muted lg:mt-0">
              {footer}
            </div>
          )}
        </main>
      </div>
    </div>
  );
}
