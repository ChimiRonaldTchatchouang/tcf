import { CheckCircle2, Lightbulb, PenLine } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { Card } from '../../components/Card';
import { ProgressRing } from '../../components/ProgressRing';
import type { GradedProduction } from './types';

/** Correction détaillée : note /20, NCLC estimé, 4 critères, erreurs annotées, version améliorée, conseils. */
export function FeedbackView({
  submission,
  target,
  skill = 'ee',
}: {
  submission: GradedProduction;
  target: number;
  skill?: 'ee' | 'eo';
}) {
  const { t } = useTranslation();
  const f = submission.feedback;
  const s = submission;

  return (
    <div className="flex flex-col gap-5">
      <div className="flex items-center gap-5">
        <ProgressRing
          skill={skill}
          value={s.nclc ?? 3}
          goal={target}
          label={s.nclc === null ? '<4' : undefined}
        />
        <div className="flex flex-col gap-1">
          <p className="text-title-2 text-ink tabular">
            {t('writing.score', { score: s.score_20 })}
          </p>
          <p className="text-callout text-ink-muted tabular">
            {t(skill === 'eo' ? 'speaking.words_spoken' : 'writing.words_written', {
              count: s.word_count,
            })}
          </p>
        </div>
      </div>

      {!f && (
        <p className="text-body text-ink">
          {t(skill === 'eo' ? 'speaking.empty' : 'writing.empty_text')}
        </p>
      )}

      {f && (
        <>
          <p className="text-body text-ink">{f.summary}</p>

          <section className="flex flex-col gap-2">
            <h2 className="text-title-2 text-ink">{t('writing.criteria_title')}</h2>
            <ul className="flex flex-col divide-y divide-line rounded-md bg-surface">
              {f.criteria.map((c) => (
                <li key={c.key} className="flex flex-col gap-1 px-4 py-3">
                  <div className="flex items-center justify-between gap-3">
                    <span className="text-headline text-ink">
                      {t(`${skill === 'eo' ? 'speaking' : 'writing'}.criteria.${c.key}`)}
                    </span>
                    <span className="text-headline text-ink tabular">
                      {t('writing.out_of_5', { score: c.score })}
                    </span>
                  </div>
                  <p className="text-callout text-ink-muted">{c.comment}</p>
                </li>
              ))}
            </ul>
          </section>

          {f.strengths.length > 0 && (
            <section className="flex flex-col gap-2">
              <h2 className="text-title-2 text-ink">{t('writing.strengths')}</h2>
              <ul className="flex flex-col gap-2">
                {f.strengths.map((x) => (
                  <li key={x} className="flex items-start gap-2 text-body text-ink">
                    <CheckCircle2
                      size={20}
                      strokeWidth={1.75}
                      aria-hidden="true"
                      className="mt-0.5 shrink-0 text-success"
                    />
                    {x}
                  </li>
                ))}
              </ul>
            </section>
          )}

          {f.annotations.length > 0 && (
            <section className="flex flex-col gap-2">
              <h2 className="text-title-2 text-ink">{t('writing.annotations')}</h2>
              <ul className="flex flex-col gap-3">
                {f.annotations.map((a, i) => (
                  <li key={i}>
                    <Card className="flex flex-col gap-2">
                      <p lang="fr" className="text-body text-ink">
                        <span className="sr-only">{t('writing.you_wrote')} </span>
                        <s className="text-ink-muted">{a.excerpt}</s>
                      </p>
                      <p lang="fr" className="text-body text-ink">
                        <span className="sr-only">{t('writing.better')} </span>
                        <strong>{a.correction}</strong>
                      </p>
                      <p className="text-callout text-ink">{a.problem}</p>
                      {a.rule && <p className="text-callout text-ink-muted">{a.rule}</p>}
                    </Card>
                  </li>
                ))}
              </ul>
            </section>
          )}

          <section className="flex flex-col gap-2">
            <h2 className="text-title-2 text-ink">{t('writing.next_steps')}</h2>
            <ol className="flex flex-col gap-2">
              {f.next_steps.map((x) => (
                <li key={x} className="flex items-start gap-2 text-body text-ink">
                  <Lightbulb
                    size={20}
                    strokeWidth={1.75}
                    aria-hidden="true"
                    className="mt-0.5 shrink-0 text-accent"
                  />
                  {x}
                </li>
              ))}
            </ol>
          </section>

          <details className="rounded-md bg-surface p-4">
            <summary className="flex min-h-12 cursor-pointer items-center gap-2 text-headline text-ink">
              <PenLine size={20} strokeWidth={1.75} aria-hidden="true" />
              {t(skill === 'eo' ? 'speaking.improved' : 'writing.improved')}
            </summary>
            <p lang="fr" className="mt-2 whitespace-pre-line text-body text-ink">
              {f.improved_version}
            </p>
          </details>
        </>
      )}

      <details className="rounded-md bg-surface p-4">
        <summary className="flex min-h-12 cursor-pointer items-center text-headline text-ink">
          {t(s.turns ? 'speaking.my_exchange' : 'writing.my_text')}
        </summary>
        {s.turns ? (
          <ol className="mt-2 flex flex-col gap-2">
            {s.turns.map((turn, i) => (
              <li key={i} lang="fr" className="text-body text-ink">
                <strong>
                  {turn.role === 'examiner' ? t('speaking.examiner') : t('speaking.you')} :
                </strong>{' '}
                {turn.text || '—'}
              </li>
            ))}
          </ol>
        ) : (
          <p lang="fr" className="mt-2 whitespace-pre-line text-body text-ink">
            {s.text || '—'}
          </p>
        )}
      </details>

      {s.task?.model_answer && (
        <details className="rounded-md bg-surface p-4">
          <summary className="flex min-h-12 cursor-pointer items-center text-headline text-ink">
            {t('writing.model_answer')}
          </summary>
          <p lang="fr" className="mt-2 whitespace-pre-line text-body text-ink">
            {s.task.model_answer}
          </p>
        </details>
      )}
      <p className="text-caption text-ink-muted">{t('writing.disclaimer')}</p>
    </div>
  );
}
