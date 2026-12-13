import { useQuery } from '@tanstack/react-query';
import { ArrowLeft, Check, CircleCheck, MessageCircle, Wallet } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { Button, LinkButton } from '../components/Button';
import { Card } from '../components/Card';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import type { ExamList } from '../features/exam/types';
import { api } from '../lib/api';
import { toneClass } from '../lib/tone';

/**
 * Offre unique : ce que débloque l'accès complet et comment payer par Orange Money.
 * L'admin active l'accès à réception de la preuve (paiement manuel, en attendant l'agrégateur).
 */
export function Offer() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const list = useQuery({ queryKey: ['exams'], queryFn: () => api<ExamList>('/exams') });
  const access = list.data?.access;
  const date = (iso: string) =>
    new Date(iso).toLocaleDateString(i18n.language, {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });

  const back = (
    <Button
      variant="ghost"
      block={false}
      className="self-start px-0"
      onClick={() => navigate('/examens')}
    >
      <ArrowLeft size={20} strokeWidth={1.75} aria-hidden="true" />
      {t('tabs.exams')}
    </Button>
  );

  if (list.isError) {
    return (
      <Screen top={back}>
        <StatusBanner kind="error" onRetry={() => void list.refetch()} />
      </Screen>
    );
  }
  if (!access) {
    return (
      <Screen top={back}>
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-10 w-1/2" />
          <Skeleton className="h-40 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      </Screen>
    );
  }

  const price = access.price_xaf.toLocaleString(i18n.language);
  const period =
    access.days <= 0
      ? t('offer.period_unlimited')
      : access.days % 30 === 0
        ? t('offer.period_month', { count: access.days / 30 })
        : t('offer.period_day', { count: access.days });

  if (!access.locked) {
    return (
      <Screen top={back} title={t('offer.title')}>
        <Card tone="eo" className="flex items-start gap-3">
          <CircleCheck
            size={24}
            strokeWidth={1.75}
            aria-hidden="true"
            className="shrink-0 text-success"
          />
          <div className="flex flex-col gap-1">
            <h2 className="text-headline text-ink">{t('offer.active_title')}</h2>
            {access.ends_at && (
              <p className="text-callout text-ink-muted">
                {t('offer.active_until', { date: date(access.ends_at) })}
              </p>
            )}
          </div>
        </Card>
      </Screen>
    );
  }

  const included = t('offer.included', { returnObjects: true }) as string[];
  const steps = t('offer.steps', {
    returnObjects: true,
    price,
    om: access.orange_money,
  }) as string[];

  return (
    <Screen
      top={back}
      title={t('offer.title')}
      actions={
        <>
          <LinkButton variant="primary" href={access.whatsapp_url} target="_blank" rel="noopener">
            <MessageCircle size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('offer.whatsapp')}
          </LinkButton>
          <LinkButton variant="ghost" href={access.contact_url}>
            {t('offer.form')}
          </LinkButton>
        </>
      }
    >
      <div className={`flex flex-col gap-3 rounded-lg p-4 ${toneClass('accent')}`}>
        <p className="flex flex-wrap items-baseline gap-x-2">
          <span className="text-display text-ink tabular">{t('offer.price', { price })}</span>
          <span className="text-body text-ink-muted">{period}</span>
        </p>
        <ul className="flex flex-col gap-2">
          {included.map((line) => (
            <li key={line} className="flex items-start gap-3 text-body text-ink">
              <Check
                size={20}
                strokeWidth={1.75}
                aria-hidden="true"
                className="mt-0.5 shrink-0 text-accent"
              />
              {line}
            </li>
          ))}
        </ul>
        <p className="text-callout text-ink-muted">
          {t('offer.free')} {t('offer.no_auto')}
        </p>
      </div>

      <section className="flex flex-col gap-3" aria-labelledby="offer-steps">
        <h2 id="offer-steps" className="text-title-2 text-ink">
          {t('offer.steps_title')}
        </h2>
        <div
          className={`flex items-center justify-between gap-3 rounded-lg p-4 ${toneClass('sun')}`}
        >
          <span className="flex items-center gap-2 text-callout text-ink-muted">
            <Wallet size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('offer.om')}
          </span>
          <span className="text-title-2 whitespace-nowrap text-ink tabular">
            {access.orange_money}
          </span>
        </div>
        <ol className="flex flex-col gap-3">
          {steps.map((step, i) => (
            <li key={step} className="flex items-start gap-3">
              <span
                aria-hidden="true"
                className={`flex size-8 shrink-0 items-center justify-center rounded-full text-headline text-ink tabular ${toneClass('co', { hover: false })}`}
              >
                {i + 1}
              </span>
              <span className="text-body text-ink">{step}</span>
            </li>
          ))}
        </ol>
      </section>
    </Screen>
  );
}
