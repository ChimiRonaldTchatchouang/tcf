import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Check } from 'lucide-react';

/**
 * Connexion et inscription en deux panneaux à partir de 1024 px : panneau sombre de marque à gauche
 * (logo, photo d'illustration, promesse), formulaire à droite. En dessous, seul le formulaire s'affiche.
 */
export function AuthLayout({ children }: { children: ReactNode }) {
  const { t } = useTranslation();
  const points = t('account.aside.points', { returnObjects: true }) as string[];
  return (
    <div className="min-h-dvh bg-bg lg:grid lg:grid-cols-2">
      <aside
        aria-label={t('account.aside.label')}
        className="sticky top-4 m-4 hidden h-[calc(100dvh-32px)] flex-col gap-6 overflow-hidden rounded-lg bg-ink p-8 text-bg lg:flex"
      >
        <a href="/" className="flex min-h-12 w-fit items-center gap-2 text-title-2">
          <img src="/brand/cap7-mark.svg" alt="" width={36} height={36} className="rounded-sm" />
          <span>Cap7</span>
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
          <p className="text-caption text-line">{t('account.aside.credit')}</p>
        </div>
      </aside>
      <div className="lg:flex lg:flex-col lg:justify-center">{children}</div>
    </div>
  );
}
