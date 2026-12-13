import { useQuery } from '@tanstack/react-query';
import { CheckCircle2, MinusCircle, XCircle } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Card } from '../components/Card';
import { ProgressRing } from '../components/ProgressRing';
import { Screen } from '../components/Screen';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import type {
  ExamResult as Result,
  WritingExamResult as WritingResult,
} from '../features/exam/types';
import { api } from '../lib/api';
import { WritingExamResult } from './WritingExamResult';

/** Résultat d'un examen blanc : score, NCLC estimé, détail par niveau et correction de chaque question. */
export function ExamResult() {
  const { t } = useTranslation();
  const { uuid = '' } = useParams();
  const navigate = useNavigate();
  const result = useQuery({
    queryKey: ['exam-result', uuid],
    queryFn: () => api<Result | WritingResult>(`/exams/attempts/${uuid}`),
    // Un résultat remis ne change plus : inutile de le recharger.
    staleTime: Infinity,
  });

  if (result.isError && !result.data) {
    return (
      <Screen>
        <StatusBanner kind="error" onRetry={() => void result.refetch()} />
      </Screen>
    );
  }
  if (!result.data) {
    return (
      <Screen>
        <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
          <Skeleton className="h-32 w-full" />
          <Skeleton className="h-48 w-full" />
        </div>
      </Screen>
    );
  }

  if (result.data.attempt.skill === 'ee' || result.data.attempt.skill === 'eo')
    return <WritingExamResult uuid={uuid} />;

  const { attempt: a, review } = result.data as Result;
  const gap = a.nclc === null ? null : a.target_nclc - a.nclc;

  return (
    <Screen
      title={t('exam.result_title', { skill: t(`skills.${a.skill}.name`), n: a.number })}
      actions={<Button onClick={() => navigate('/examens')}>{t('exam.back_list')}</Button>}
    >
      <div className="flex items-center gap-5">
        <ProgressRing
          skill={a.skill}
          value={a.nclc ?? 3}
          goal={a.target_nclc}
          label={a.nclc === null ? '<4' : undefined}
        />
        <div className="flex flex-col gap-1">
          <p className="text-title-2 text-ink tabular">{t('exam.score', { score: a.score })}</p>
          <p className="text-callout text-ink-muted tabular">
            {t('exam.correct', { correct: a.correct, total: a.total })}
          </p>
        </div>
      </div>
      <p className="text-body text-ink">
        {gap === null
          ? t('exam.verdict_below')
          : gap <= 0
            ? t('exam.verdict_reached', { target: a.target_nclc })
            : t('exam.verdict_gap', { count: gap, target: a.target_nclc })}
      </p>
      {a.late && <p className="text-callout text-ink-muted">{t('exam.late')}</p>}

      <Card tone="accent" className="flex flex-col gap-2">
        <h2 className="text-headline text-ink">{t('practice.by_level')}</h2>
        {Object.entries(a.by_level)
          .sort(([x], [y]) => x.localeCompare(y))
          .map(([level, l]) => (
            <p key={level} className="flex justify-between text-body text-ink tabular">
              <span>{level}</span>
              <span>
                {l.correct} / {l.total}
              </span>
            </p>
          ))}
      </Card>

      <section className="flex flex-col gap-3">
        <h2 className="text-title-2 text-ink">{t('exam.review')}</h2>
        {review.map((q) => {
          const ok = q.choice === q.answer;
          const Icon = q.choice === null ? MinusCircle : ok ? CheckCircle2 : XCircle;
          const text = (label: string | null) =>
            q.choices.find((c) => c.label === label)?.text ??
            (label ? t('exam.spoken_choice', { label }) : '—');
          return (
            <details key={q.item} className="rounded-md bg-surface p-4">
              <summary className="flex min-h-12 cursor-pointer items-center gap-3 text-body text-ink">
                <Icon
                  size={20}
                  strokeWidth={1.75}
                  aria-hidden="true"
                  className={
                    q.choice === null ? 'text-ink-muted' : ok ? 'text-success' : 'text-danger'
                  }
                />
                <span className="tabular">{q.position}.</span>
                <span lang="fr" className="flex-1">
                  {q.stem}
                </span>
                <span className="sr-only">
                  {q.choice === null
                    ? t('exam.unanswered')
                    : ok
                      ? t('answer.correct')
                      : t('answer.wrong')}
                </span>
              </summary>
              <div className="mt-3 flex flex-col gap-2 text-callout text-ink">
                <p>
                  {t('practice.your_answer')} <span lang="fr">{text(q.choice)}</span>
                </p>
                <p>
                  {t('practice.right_answer')} <span lang="fr">{text(q.answer)}</span>
                </p>
                {q.explanation && <p className="text-ink-muted">{q.explanation}</p>}
                {q.transcript && (
                  <details>
                    <summary className="min-h-12 cursor-pointer content-center text-accent">
                      {t('diagnostic.audio.transcript')}
                    </summary>
                    <p lang="fr" className="whitespace-pre-line">
                      {q.transcript}
                    </p>
                  </details>
                )}
              </div>
            </details>
          );
        })}
      </section>
    </Screen>
  );
}
