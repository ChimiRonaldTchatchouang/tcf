import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import tokens from '../../../docs/design/tokens.json';
import { AnswerOption, type AnswerState } from '../components/AnswerOption';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { ProgressRing } from '../components/ProgressRing';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { TabBar, type Tab } from '../components/TabBar';
import { setLocale, type Locale } from '../i18n';
import type { SkillCode } from '../lib/skills';
import { cx } from '../lib/cx';

const SKILL_CODES: SkillCode[] = ['co', 'ce', 'ee', 'eo'];
const ANSWER_STATES: AnswerState[] = ['idle', 'selected', 'correct', 'wrong'];
// Exemples de démonstration du catalogue uniquement (contenu inventé, pas un sujet d'examen).
const SAMPLE_ANSWERS = [
  'À gauche, après la poste.',
  'Au bout de la rue.',
  'Près du marché.',
  'En face de l’école.',
];
// Classes écrites en entier pour que Tailwind les détecte.
const TYPE_STYLES: Array<[string, string]> = [
  ['display', 'text-display'],
  ['title-1', 'text-title-1'],
  ['title-2', 'text-title-2'],
  ['headline', 'text-headline'],
  ['body', 'text-body'],
  ['callout', 'text-callout'],
  ['caption', 'text-caption'],
];

type Theme = 'light' | 'dark';

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="flex flex-col gap-3">
      <h2 className="text-title-2 text-ink">{title}</h2>
      {children}
    </section>
  );
}

function Segmented<T extends string>({
  label,
  value,
  options,
  onChange,
}: {
  label: string;
  value: T;
  options: Array<{ value: T; label: string }>;
  onChange: (v: T) => void;
}) {
  return (
    <div role="group" aria-label={label} className="flex gap-1 rounded-sm bg-surface p-1">
      {options.map((o) => (
        <button
          key={o.value}
          type="button"
          aria-pressed={value === o.value}
          onClick={() => onChange(o.value)}
          className={cx(
            'min-h-12 flex-1 rounded-sm px-3 text-callout',
            value === o.value ? 'bg-bg text-ink' : 'text-ink-muted',
          )}
        >
          {o.label}
        </button>
      ))}
    </div>
  );
}

export function Catalogue() {
  const { t, i18n } = useTranslation();
  const [theme, setTheme] = useState<Theme>(() => {
    const forced = document.documentElement.dataset.theme;
    if (forced === 'dark' || forced === 'light') return forced;
    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  });
  const [tab, setTab] = useState<Tab>('home');
  const [picked, setPicked] = useState<number | null>(null);

  const changeTheme = (next: Theme) => {
    document.documentElement.dataset.theme = next;
    setTheme(next);
  };

  return (
    <div className="min-h-dvh bg-bg">
      <main className="mx-auto flex max-w-content flex-col gap-6 px-5 pt-8 pb-24">
        <header className="flex flex-col gap-2">
          <img src={`${import.meta.env.BASE_URL}icon.svg`} alt="" width={48} height={48} />
          <h1 className="text-title-1 text-ink">{t('catalogue.title')}</h1>
          <p className="text-callout text-ink-muted">{t('catalogue.intro')}</p>
        </header>

        <div className="grid grid-cols-2 gap-3">
          <Segmented<Theme>
            label={t('catalogue.theme')}
            value={theme}
            onChange={changeTheme}
            options={[
              { value: 'light', label: t('catalogue.light') },
              { value: 'dark', label: t('catalogue.dark') },
            ]}
          />
          <Segmented<Locale>
            label={t('catalogue.language')}
            value={i18n.language === 'en' ? 'en' : 'fr'}
            onChange={setLocale}
            options={[
              { value: 'fr', label: 'FR' },
              { value: 'en', label: 'EN' },
            ]}
          />
        </div>

        <Section title={t('catalogue.colors')}>
          <ul className="grid grid-cols-2 gap-3">
            {tokens.color.tokens.map((c) => (
              <li key={c.name} className="flex items-center gap-2">
                <span
                  className="h-10 w-10 shrink-0 rounded-sm border border-line"
                  style={{ background: `var(--color-${c.name})` }}
                  aria-hidden="true"
                />
                <code className="text-caption text-ink">{c.name}</code>
              </li>
            ))}
          </ul>
        </Section>

        <Section title={t('catalogue.type')}>
          {TYPE_STYLES.map(([name, cls]) => (
            <p key={name} className={`${cls} text-ink`}>
              {name} · NCLC 7
            </p>
          ))}
          <Card className="flex items-baseline gap-2">
            <span className="text-display text-ink tabular">487</span>
            <span className="text-callout text-ink-muted">/ 699 · {t('catalogue.score')}</span>
          </Card>
        </Section>

        <Section title={t('catalogue.buttons')}>
          <Button>{t('catalogue.primary')}</Button>
          <Button variant="secondary">{t('catalogue.secondary')}</Button>
          <Button variant="ghost">{t('catalogue.ghost')}</Button>
          <Button variant="secondary" disabled>
            {t('catalogue.disabled')}
          </Button>
        </Section>

        <Section title={t('catalogue.answers')}>
          <p className="text-headline text-ink">{t('catalogue.question')}</p>
          {SAMPLE_ANSWERS.map((text, i) => (
            <AnswerOption
              key={text}
              letter={String.fromCharCode(65 + i)}
              text={text}
              state={picked === null ? ANSWER_STATES[i] : picked === i ? 'selected' : 'idle'}
              onSelect={() => setPicked(i)}
            />
          ))}
        </Section>

        <Section title={t('catalogue.rings')}>
          <Card className="flex justify-around">
            <ProgressRing skill="co" value={6} />
            <ProgressRing skill="ce" value={7} />
            <ProgressRing skill="ee" value={5} />
          </Card>
        </Section>

        <Section title={t('catalogue.skills')}>
          <div className="flex flex-wrap gap-2">
            {SKILL_CODES.map((s) => (
              <SkillBadge key={s} skill={s} full />
            ))}
          </div>
        </Section>

        <Section title={t('catalogue.states')}>
          <div className="flex flex-col gap-2" aria-hidden="true">
            <Skeleton className="h-6 w-2/3" />
            <Skeleton className="h-24 w-full" />
          </div>
          <StatusBanner kind="offline" />
          <StatusBanner kind="error" onRetry={() => undefined} />
          <StatusBanner kind="locked" />
          <StatusBanner kind="empty" />
        </Section>

        <Section title={t('catalogue.nav')}>
          <div className="overflow-hidden rounded-md border border-line">
            <TabBar active={tab} onChange={setTab} />
          </div>
        </Section>
      </main>
    </div>
  );
}
