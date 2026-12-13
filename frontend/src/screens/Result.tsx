import { useMutation, useQueryClient } from '@tanstack/react-query';
import { AlertTriangle, CalendarDays, CheckCircle2, PenLine } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { ProgressRing } from '../components/ProgressRing';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import { useMe, useSetMe, type Me } from '../features/account/useMe';
import { resetDiagnostic, useDiagnostic } from '../features/diagnostic/store';
import type { PlanWeek, SkillEstimate } from '../features/diagnostic/types';
import { api } from '../lib/api';
import { toneClass, type Tone } from '../lib/tone';

const PHASE_TONES: Tone[] = ['accent', 'ce', 'eo', 'sun'];

function nclcLabel(n: number | null): string {
  return n === null ? '< 4' : String(n);
}

function SkillResult({
  skill,
  estimate,
  target,
}: {
  skill: 'co' | 'ce';
  estimate: SkillEstimate;
  target: number;
}) {
  const { t } = useTranslation();
  const gap = estimate.nclc === null ? target - 3 : target - estimate.nclc;
  return (
    <Card tone={skill} className="flex items-center gap-4">
      <ProgressRing
        skill={skill}
        value={estimate.nclc ?? 3}
        label={estimate.nclc === null ? '<4' : undefined}
        goal={target}
        size={88}
      />
      <div className="flex flex-1 flex-col gap-1">
        <p className="text-headline text-ink">{t(`skills.${skill}.name`)}</p>
        <p className="text-callout text-ink">
          {estimate.nclc === null ? t('result.below4') : t('result.nclc', { value: estimate.nclc })}
          {estimate.nclc_low !== estimate.nclc_high && (
            <span className="text-ink-muted">
              {' · '}
              {t('result.range', {
                low: nclcLabel(estimate.nclc_low),
                high: nclcLabel(estimate.nclc_high),
              })}
            </span>
          )}
        </p>
        <p className="text-caption text-ink-muted tabular">
          {t('result.score', { low: estimate.low, high: estimate.high })}
        </p>
        {gap > 0 ? (
          <p className="text-callout text-warning">{t('result.gap', { count: gap, target })}</p>
        ) : (
          <p className="flex items-center gap-1 text-callout text-success">
            <CheckCircle2 size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('result.reached')}
          </p>
        )}
      </div>
    </Card>
  );
}

function phaseRanges(schedule: PlanWeek[]) {
  const ranges: Array<{ phase: PlanWeek['phase']; from: number; to: number }> = [];
  for (const w of schedule) {
    const last = ranges[ranges.length - 1];
    if (last && last.phase === w.phase) last.to = w.week;
    else ranges.push({ phase: w.phase, from: w.week, to: w.week });
  }
  return ranges;
}

export function Result() {
  const { t, i18n } = useTranslation();
  const navigate = useNavigate();
  const diagnostic = useDiagnostic();
  const { result } = diagnostic;
  const me = useMe();
  const setMe = useSetMe();
  const queryClient = useQueryClient();
  const [saved, setSaved] = useState(false);
  // Test fait depuis l'app (compte déjà créé) : on l'enregistre sur le compte.
  const save = useMutation({
    mutationFn: () =>
      api<{ user: Me }>('/me/diagnostic', {
        body: {
          profile: diagnostic.profile,
          diagnostic: { answers: diagnostic.answers, writing: diagnostic.writing || null },
        },
      }),
    onSuccess: ({ user }) => {
      setSaved(true);
      setMe(user);
      void queryClient.invalidateQueries();
      navigate('/accueil', { replace: true });
      resetDiagnostic(false);
    },
  });
  // Après l'enregistrement, le diagnostic local est vidé : ne pas renvoyer vers un nouveau test.
  if (!result) return saved ? null : <Navigate to="/diagnostic" replace />;

  const { plan, skills, target_nclc: target } = result;
  const mocks = plan.schedule.reduce((n, w) => n + w.mock_exams.length, 0);
  const examDate = new Date(`${plan.exam_date}T00:00:00`).toLocaleDateString(i18n.language, {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  });

  return (
    <Screen
      title={t('result.title')}
      actions={
        <>
          {me.data ? (
            <Button disabled={save.isPending} onClick={() => save.mutate()}>
              {save.isPending ? t('common.loading') : t('result.save')}
            </Button>
          ) : (
            <Button onClick={() => navigate('/compte')}>{t('result.create_account')}</Button>
          )}
          <Button
            variant="ghost"
            onClick={() => {
              resetDiagnostic();
              navigate('/diagnostic');
            }}
          >
            {t('result.restart')}
          </Button>
        </>
      }
    >
      <p className="text-callout text-ink-muted">{t('result.disclaimer')}</p>
      {save.isError && <StatusBanner kind="error" onRetry={() => save.mutate()} />}

      <section className="flex flex-col gap-3">
        <SkillResult skill="co" estimate={skills.co} target={target} />
        <SkillResult skill="ce" estimate={skills.ce} target={target} />
        <Card tone="ee" className="flex items-start gap-3">
          <PenLine
            size={24}
            strokeWidth={1.75}
            className="shrink-0 text-skill-ee"
            aria-hidden="true"
          />
          <div className="flex flex-col gap-1">
            <p className="text-headline text-ink">{t('skills.ee.name')}</p>
            <p className="text-callout text-ink-muted">
              {skills.ee.words
                ? t('result.ee_pending', { count: skills.ee.words })
                : t('result.ee_skipped')}
            </p>
          </div>
        </Card>
      </section>

      <section className="flex flex-col gap-3">
        <h2 className="text-title-2 text-ink">{t('result.plan_title')}</h2>
        <p className="flex items-center gap-2 text-body text-ink">
          <CalendarDays
            size={24}
            strokeWidth={1.75}
            className="shrink-0 text-accent"
            aria-hidden="true"
          />
          <span>{t('result.plan_summary', { count: plan.weeks, date: examDate, mocks })}</span>
        </p>
        {!plan.realistic && (
          <div
            role="note"
            className={`flex items-start gap-2 rounded-lg p-4 text-callout text-ink ${toneClass('sun', { hover: false })}`}
          >
            <AlertTriangle
              size={20}
              strokeWidth={1.75}
              className="shrink-0 text-warning"
              aria-hidden="true"
            />
            <span>{t('result.unrealistic', { target: plan.suggested_target ?? target - 1 })}</span>
          </div>
        )}
        <ol className="flex flex-col gap-2">
          {phaseRanges(plan.schedule).map((r, i) => (
            <li
              key={r.phase}
              className={`flex flex-col rounded-lg p-4 ${toneClass(PHASE_TONES[i % PHASE_TONES.length] ?? 'accent')}`}
            >
              <span className="text-caption text-ink-muted tabular">
                {r.from === r.to
                  ? t('result.week', { n: r.from })
                  : t('result.weeks', { from: r.from, to: r.to })}
              </span>
              <span className="text-headline text-ink">{t(`result.phase.${r.phase}.title`)}</span>
              <span className="text-callout text-ink-muted">
                {t(`result.phase.${r.phase}.text`)}
              </span>
            </li>
          ))}
        </ol>
        <p className="text-callout text-ink">
          {t('result.first_week', {
            skills: (plan.schedule[0]?.focus ?? []).map((s) => t(`skills.${s}.short`)).join(' + '),
            minutes: plan.schedule[0]?.daily_minutes ?? 20,
          })}
        </p>
      </section>
    </Screen>
  );
}
