import { useMutation, useQuery } from '@tanstack/react-query';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Navigate, useNavigate } from 'react-router';
import { Button } from '../components/Button';
import { Progress } from '../components/Progress';
import { Screen } from '../components/Screen';
import { SkillBadge } from '../components/SkillBadge';
import { Skeleton } from '../components/Skeleton';
import { StatusBanner } from '../components/StatusBanner';
import { QuestionCard } from '../features/diagnostic/QuestionCard';
import { WritingStep } from '../features/diagnostic/WritingStep';
import {
  ORDER,
  TOTAL_ITEMS,
  updateDiagnostic,
  useDiagnostic,
  type DiagnosticState,
} from '../features/diagnostic/store';
import type { Label, McqSkill, StepResponse } from '../features/diagnostic/types';
import { api } from '../lib/api';
import { playFeedback } from '../lib/feedback';
import { stopSpeech } from '../lib/speech';

function nextPhase(skill: McqSkill): DiagnosticState['phase'] {
  const i = ORDER.indexOf(skill);
  return ORDER[i + 1] ?? 'ee';
}

export function Diagnostic() {
  const { t } = useTranslation();
  const state = useDiagnostic();
  const navigate = useNavigate();

  if (!state.profile) return <Navigate to="/objectif" replace />;
  if (state.phase === 'done' && state.result) return <Navigate to="/diagnostic/resultat" replace />;

  const answered =
    state.answers.co.length + state.answers.ce.length + (state.phase === 'done' ? 1 : 0);
  const position = Math.min(TOTAL_ITEMS, answered + (state.feedback ? 0 : 1));

  return (
    <Screen
      top={
        <div className="flex flex-col gap-2">
          <h1 className="sr-only">{t('diagnostic.title')}</h1>
          <div className="flex items-center justify-between">
            {state.phase === 'co' || state.phase === 'ce' ? (
              <SkillBadge skill={state.phase} full />
            ) : (
              <SkillBadge skill="ee" full />
            )}
            <span className="text-caption text-ink-muted tabular">
              {t('diagnostic.position', { n: position, total: TOTAL_ITEMS })}
            </span>
          </div>
          <Progress value={answered} max={TOTAL_ITEMS} label={t('diagnostic.progress')} />
        </div>
      }
    >
      {state.phase === 'co' || state.phase === 'ce' ? (
        <McqStep key={state.phase} skill={state.phase} state={state} />
      ) : (
        <WritingStep onDone={() => navigate('/diagnostic/resultat')} />
      )}
    </Screen>
  );
}

function McqStep({ skill, state }: { skill: McqSkill; state: DiagnosticState }) {
  const { t } = useTranslation();
  const [selected, setSelected] = useState<Label | null>(null);
  const answers = state.answers[skill];

  // Première question de l'épreuve (ou reprise sans question en mémoire).
  const first = useQuery({
    queryKey: ['diagnostic-step', skill, answers.length],
    queryFn: () => api<StepResponse>('/diagnostic/step', { body: { skill, answers } }),
    enabled: state.current === null && state.feedback === null,
    staleTime: Infinity,
  });

  const firstData = first.data;
  const waiting = state.current === null && state.feedback === null;
  useEffect(() => {
    if (!firstData || !waiting) return;
    if (firstData.next) updateDiagnostic({ current: firstData.next });
    else updateDiagnostic({ phase: nextPhase(skill) });
  }, [firstData, waiting, skill]);

  const submit = useMutation({
    mutationFn: (choice: Label) =>
      api<StepResponse>('/diagnostic/step', {
        body: { skill, answers: [...answers, { item: state.current!.item, choice }] },
      }),
    onSuccess: (data, choice) => {
      playFeedback(data.feedback?.correct ? 'correct' : 'wrong');
      updateDiagnostic({
        answers: { ...state.answers, [skill]: [...answers, { item: state.current!.item, choice }] },
        feedback: data.feedback,
        upcoming: data.next,
      });
    },
  });

  const proceed = () => {
    setSelected(null);
    if (state.upcoming) {
      updateDiagnostic({ current: state.upcoming, upcoming: null, feedback: null });
    } else {
      updateDiagnostic({ current: null, upcoming: null, feedback: null, phase: nextPhase(skill) });
    }
    window.scrollTo({ top: 0 });
  };

  if (first.isError) return <StatusBanner kind="error" onRetry={() => void first.refetch()} />;
  if (!state.current) {
    return (
      <div className="flex flex-col gap-4" aria-busy="true" aria-label={t('common.loading')}>
        <Skeleton className="h-24 w-full" />
        <Skeleton className="h-6 w-3/4" />
        {[0, 1, 2, 3].map((i) => (
          <Skeleton key={i} className="h-14 w-full" />
        ))}
      </div>
    );
  }

  const lastAnswer = state.feedback ? (answers[answers.length - 1]?.choice ?? null) : selected;

  return (
    <>
      <QuestionCard
        question={state.current}
        selected={lastAnswer}
        feedback={state.feedback}
        onSelect={(label) => setSelected(label)}
      />
      {submit.isError && (
        <StatusBanner kind="error" onRetry={() => selected && submit.mutate(selected)} />
      )}
      <div className="sticky bottom-0 -mx-5 border-t border-line bg-bg px-5 pt-3 pb-3">
        {state.feedback ? (
          <Button onClick={proceed}>{t('diagnostic.continue')}</Button>
        ) : (
          <Button
            disabled={selected === null || submit.isPending}
            onClick={() => {
              stopSpeech();
              if (selected) submit.mutate(selected);
            }}
          >
            {submit.isPending ? t('common.loading') : t('diagnostic.validate')}
          </Button>
        )}
      </div>
    </>
  );
}
