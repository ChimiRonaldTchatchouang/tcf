import { useQuery } from '@tanstack/react-query';
import { Loader2 } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { ProgressRing } from '../components/ProgressRing';
import { Screen } from '../components/Screen';
import type { WritingExamResult as Result } from '../features/exam/types';
import { FeedbackView } from '../features/writing/FeedbackView';
import { api } from '../lib/api';
import { toneClass } from '../lib/tone';

/** Résultat de l'examen blanc d'EE : moyenne des 3 tâches, puis la correction de chacune. */
export function WritingExamResult({ uuid }: { uuid: string }) {
  const { t } = useTranslation();
  const navigate = useNavigate();
  const result = useQuery({
    queryKey: ['exam-result', uuid],
    queryFn: () => api<Result>(`/exams/attempts/${uuid}`),
    refetchInterval: (q) => (q.state.data?.attempt.status === 'grading' ? 5000 : false),
  });
  const data = result.data!;
  const a = data.attempt;
  const gap = a.nclc === null ? null : a.target_nclc - a.nclc;

  return (
    <Screen
      title={t('exam.result_title', { skill: t(`skills.${a.skill}.name`), n: a.number })}
      actions={<Button onClick={() => navigate('/examens')}>{t('exam.back_list')}</Button>}
    >
      {a.status === 'grading' && (
        <div
          role="status"
          className={`flex flex-col items-center gap-3 rounded-lg p-6 text-center ${toneClass('ee', { hover: false })}`}
        >
          <Loader2
            size={24}
            strokeWidth={1.75}
            aria-hidden="true"
            className="animate-spin text-accent motion-reduce:animate-none"
          />
          <p className="text-headline text-ink">{t('exam.writing_grading')}</p>
          <p className="text-callout text-ink-muted">
            {t(a.skill === 'eo' ? 'exam.speaking_grading_hint' : 'exam.writing_grading_hint')}
          </p>
        </div>
      )}
      {a.status === 'failed' && (
        <p role="alert" className="rounded-md bg-danger-soft p-4 text-body text-ink">
          {t('writing.errors.unavailable')}
        </p>
      )}
      {a.status === 'done' && (
        <>
          <div className="flex items-center gap-5">
            <ProgressRing
              skill={a.skill}
              value={a.nclc ?? 3}
              goal={a.target_nclc}
              label={a.nclc === null ? '<4' : undefined}
            />
            <p className="text-title-2 text-ink tabular">
              {t('writing.score', { score: a.score })}
            </p>
          </div>
          <p className="text-body text-ink">
            {gap === null
              ? t('exam.verdict_below')
              : gap <= 0
                ? t('exam.verdict_reached', { target: a.target_nclc })
                : t('exam.verdict_gap', { count: gap, target: a.target_nclc })}
          </p>
          {a.late && <p className="text-callout text-ink-muted">{t('exam.late')}</p>}
          {data.submissions.map((s) => (
            <details key={s.uuid} className="rounded-md bg-surface p-4">
              <summary className="flex min-h-12 cursor-pointer items-center justify-between gap-3 text-headline text-ink">
                <span>{t('writing.task_label', { n: s.task?.task_no ?? 0 })}</span>
                <span className="tabular">
                  {s.status === 'done'
                    ? t('writing.score', { score: s.score_20 })
                    : t('writing.errors.short')}
                </span>
              </summary>
              <div className="mt-3">
                {s.status === 'done' ? (
                  <FeedbackView submission={s} target={a.target_nclc} skill={a.skill} />
                ) : (
                  <p className="text-callout text-ink">{t('writing.errors.unavailable')}</p>
                )}
              </div>
            </details>
          ))}
        </>
      )}
    </Screen>
  );
}
