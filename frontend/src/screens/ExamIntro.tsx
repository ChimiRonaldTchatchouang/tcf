import { useMutation } from '@tanstack/react-query';
import { EyeOff, Headphones, Lock, Mic, PenLine, Timer } from 'lucide-react';
import { useTranslation } from 'react-i18next';
import { useNavigate, useParams } from 'react-router';
import { Button } from '../components/Button';
import { Screen } from '../components/Screen';
import { StatusBanner } from '../components/StatusBanner';
import type { Question } from '../features/diagnostic/types';
import { getExam, saveExam } from '../features/exam/store';
import type { AttemptInfo } from '../features/exam/types';
import type { EoTask } from '../features/speaking/types';
import type { EeTask } from '../features/writing/types';
import { api, ApiError } from '../lib/api';
import { playFeedback } from '../lib/feedback';
import { speechAvailable } from '../lib/speech';
import { sttAvailable } from '../lib/stt';

/** Consignes avant l'examen blanc : on ne commence qu'en connaissant les règles. */
export function ExamIntro() {
  const { t } = useTranslation();
  const { session = '' } = useParams();
  const navigate = useNavigate();
  const skill = session.includes('-co-')
    ? 'co'
    : session.includes('-ee-')
      ? 'ee'
      : session.includes('-eo-')
        ? 'eo'
        : 'ce';
  const minutes = { co: 35, ce: 60, ee: 60, eo: 12 }[skill];
  const blocked = skill === 'eo' && !sttAvailable();

  const start = useMutation({
    mutationFn: () =>
      api<{ attempt: AttemptInfo; questions?: Question[]; tasks?: EeTask[] | EoTask[] }>(
        `/exams/${session}/start`,
        { method: 'POST' },
      ),
    onSuccess: ({ attempt, questions, tasks }) => {
      // Reprise d'un examen d'EE déjà commencé sur ce téléphone : on garde les textes.
      const previous = getExam(attempt.uuid);
      saveExam({
        attempt,
        questions: questions ?? [],
        ...(attempt.skill === 'eo'
          ? { speakingTasks: tasks as EoTask[], recordings: {} }
          : { tasks: tasks as EeTask[] | undefined, texts: previous?.texts ?? {} }),
        answers: {},
        // Oral : une reprise recommence à la tâche en cours.
        current: attempt.skill === 'eo' ? Object.keys(previous?.recordings ?? {}).length : 0,
        offset: Date.parse(attempt.server_now) - Date.now(),
      });
      playFeedback('neutral');
      navigate(`/examen/${attempt.uuid}`, { replace: true });
    },
    // Accès complet non activé : l'écran de l'offre explique comment débloquer.
    onError: (e) => {
      if (e instanceof ApiError && e.status === 402) navigate('/offre', { replace: true });
    },
  });

  const rules = [
    { icon: Timer, text: t(skill === 'eo' ? 'exam.rule_time_eo' : 'exam.rule_time', { minutes }) },
    { icon: Lock, text: t('exam.rule_pause') },
    ...(skill === 'co' ? [{ icon: Headphones, text: t('exam.rule_audio') }] : []),
    ...(skill === 'ee' ? [{ icon: PenLine, text: t('exam.rule_writing') }] : []),
    ...(skill === 'eo' ? [{ icon: Mic, text: t('exam.rule_speaking') }] : []),
    { icon: EyeOff, text: t('exam.rule_feedback') },
  ];

  return (
    <Screen
      title={t('exam.intro_title', { skill: t(`skills.${skill}.name`) })}
      actions={
        <>
          <Button disabled={start.isPending || blocked} onClick={() => start.mutate()}>
            {start.isPending ? t('common.loading') : t('exam.start')}
          </Button>
          <Button variant="ghost" onClick={() => navigate('/examens')}>
            {t('exam.later')}
          </Button>
        </>
      }
    >
      <ul className="flex flex-col gap-4">
        {rules.map(({ icon: Icon, text }) => (
          <li key={text} className="flex items-start gap-3 text-body text-ink">
            <Icon
              size={24}
              strokeWidth={1.75}
              aria-hidden="true"
              className="shrink-0 text-accent"
            />
            {text}
          </li>
        ))}
      </ul>
      <p className="text-callout text-ink-muted">{t('exam.rule_place')}</p>
      {skill === 'co' && !speechAvailable() && (
        <p className="rounded-md bg-danger-soft p-4 text-callout text-ink">{t('exam.no_audio')}</p>
      )}
      {blocked && (
        <p className="rounded-md bg-danger-soft p-4 text-callout text-ink">
          {t('speaking.no_stt')}
        </p>
      )}
      {start.isError && !(start.error instanceof ApiError && start.error.status === 402) && (
        <StatusBanner kind="error" onRetry={() => start.mutate()} />
      )}
    </Screen>
  );
}
