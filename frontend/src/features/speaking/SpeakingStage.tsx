import { Mic, MicOff, Square, Timer } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/Button';
import { clock } from '../../lib/clock';
import { cx } from '../../lib/cx';
import { playFeedback } from '../../lib/feedback';
import { speakLine, stopSpeech } from '../../lib/speech';
import { createRecognizer, type Recognizer } from '../../lib/stt';
import type { EoTask, Recording, Turn } from './types';

type Phase = 'ready' | 'prep' | 'talk';
type Floor = 'examiner' | 'candidate' | 'thinking';

interface Props {
  task: EoTask;
  /** Examen blanc : pas de transcription affichée, pas d'arrêt anticipé sans confirmation. */
  exam?: boolean;
  /** Réplique de l'examinateur pour l'interaction (tâche 2). */
  askExaminer: (task: EoTask, turns: Turn[]) => Promise<string>;
  onDone: (recording: Recording) => void;
}

/**
 * Une tâche d'expression orale : préparation éventuelle, puis échange tour par tour avec l'examinateur
 * (voix de synthèse), écoute du candidat par la transcription du navigateur, arrêt à la fin du temps.
 */
/** « Consigne de préparation [...] Phrase de départ » : la première partie est dite avant la préparation. */
function splitOpening(opening: string): { prep: string | null; talk: string } {
  const [before, after] = opening.split('[...]');
  return after === undefined
    ? { prep: null, talk: opening.trim() }
    : { prep: before!.trim() || null, talk: after.trim() || before!.trim() };
}

export function SpeakingStage({ task, exam = false, askExaminer, onDone }: Props) {
  const { t } = useTranslation();
  const opening = splitOpening(task.opening);
  const [phase, setPhase] = useState<Phase>('ready');
  const [floor, setFloor] = useState<Floor>('examiner');
  const [turns, setTurns] = useState<Turn[]>([]);
  const [heard, setHeard] = useState('');
  const [denied, setDenied] = useState(false);
  const [network, setNetwork] = useState(false);
  const [now, setNow] = useState(0);
  const [notes, setNotes] = useState('');
  const [deadlineAt, setDeadlineAt] = useState(0);

  const deadline = useRef(0);
  const turnsRef = useRef<Turn[]>([]);
  const recognizer = useRef<Recognizer | null>(null);
  const candidateStart = useRef(0);
  const spoken = useRef(0);
  const confidences = useRef<number[]>([]);
  const nextFollowUp = useRef(0);
  const finished = useRef(false);
  const floorRef = useRef<Floor>('examiner');

  const push = (turn: Turn) => {
    turnsRef.current = [...turnsRef.current, turn];
    setTurns(turnsRef.current);
  };
  const setFloorBoth = (f: Floor) => {
    floorRef.current = f;
    setFloor(f);
  };

  const closeCandidateTurn = useCallback(() => {
    if (floorRef.current !== 'candidate' || !recognizer.current) return;
    const { text, confidence } = recognizer.current.stop();
    const seconds = Math.round((Date.now() - candidateStart.current) / 1000);
    spoken.current += seconds;
    if (confidence !== null) confidences.current.push(confidence);
    push({ role: 'candidate', text, seconds });
    setHeard('');
  }, []);

  const finish = useCallback(() => {
    if (finished.current) return;
    finished.current = true;
    closeCandidateTurn();
    stopSpeech();
    recognizer.current?.dispose();
    recognizer.current = null;
    playFeedback('neutral');
    const c = confidences.current;
    onDone({
      task: task.ref,
      turns: turnsRef.current,
      speaking_seconds: Math.min(spoken.current, task.speak_seconds + 30),
      confidence: c.length
        ? Math.round((c.reduce((a, b) => a + b, 0) / c.length) * 100) / 100
        : null,
    });
  }, [closeCandidateTurn, onDone, task]);

  const listen = useCallback(() => {
    if (finished.current) return;
    setFloorBoth('candidate');
    candidateStart.current = Date.now();
    setNetwork(false);
    try {
      recognizer.current ??= createRecognizer({
        onText: setHeard,
        onDenied: () => setDenied(true),
        onNetwork: () => setNetwork(true),
      });
      recognizer.current.start();
    } catch {
      setDenied(true);
    }
  }, []);

  const examinerSays = useCallback(
    async (text: string) => {
      if (finished.current) return;
      setFloorBoth('examiner');
      push({ role: 'examiner', text });
      try {
        await speakLine(text);
      } catch {
        // pas de voix sur ce téléphone : la réplique reste affichée
      }
      listen();
    },
    [listen],
  );

  /** Le candidat a fini sa réplique : l'examinateur enchaîne. */
  const handOver = async () => {
    closeCandidateTurn();
    if (task.kind === 'interaction') {
      setFloorBoth('thinking');
      let reply: string;
      try {
        reply = await askExaminer(task, turnsRef.current);
      } catch {
        reply = t('speaking.examiner_repeat');
      }
      await examinerSays(reply);
    } else {
      const next = task.follow_ups[nextFollowUp.current++] ?? t('speaking.examiner_more');
      await examinerSays(next);
    }
  };

  const startTalk = () => {
    setPhase('talk');
    deadline.current = Date.now() + task.speak_seconds * 1000;
    setDeadlineAt(deadline.current);
    setNow(Date.now());
    void examinerSays(opening.talk);
  };

  const begin = () => {
    playFeedback('neutral');
    if (task.prep_seconds > 0) {
      deadline.current = Date.now() + task.prep_seconds * 1000;
      setDeadlineAt(deadline.current);
      setNow(Date.now());
      setPhase('prep');
      if (opening.prep) void speakLine(opening.prep).catch(() => undefined);
    } else {
      startTalk();
    }
  };

  // Chronos : fin de la préparation, puis fin du temps de parole.
  useEffect(() => {
    if (phase === 'ready') return;
    const id = window.setInterval(() => {
      const n = Date.now();
      setNow(n);
      if (n >= deadline.current) {
        if (phase === 'prep') startTalk();
        else finish();
      }
    }, 250);
    return () => window.clearInterval(id);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [phase, finish]);

  useEffect(
    () => () => {
      stopSpeech();
      recognizer.current?.dispose();
    },
    [],
  );

  const left = (deadlineAt - now) / 1000;

  if (phase === 'ready') {
    return (
      <div className="flex flex-col gap-4">
        <p className="text-callout text-ink-muted">
          {t('speaking.timing', {
            prep: Math.round(task.prep_seconds / 60),
            speak: clock(task.speak_seconds),
            count: task.prep_seconds,
          })}
        </p>
        <p className="flex items-start gap-3 rounded-md bg-surface p-4 text-callout text-ink">
          <Mic
            size={20}
            strokeWidth={1.75}
            aria-hidden="true"
            className="mt-0.5 shrink-0 text-accent"
          />
          {t('speaking.mic_explain')}
        </p>
        <Button onClick={begin}>{t('speaking.begin')}</Button>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-4">
      <div className="flex items-center justify-between">
        <span className="text-callout text-ink-muted">
          {phase === 'prep' ? t('speaking.prep') : t('speaking.talk')}
        </span>
        <span
          role="timer"
          aria-label={t('exam.time_left', { time: clock(left) })}
          className={cx(
            'flex items-center gap-1 text-headline tabular',
            left <= 30 ? 'text-danger' : 'text-ink',
          )}
        >
          <Timer size={20} strokeWidth={1.75} aria-hidden="true" />
          {clock(left)}
        </span>
      </div>

      {phase === 'prep' && (
        <>
          {opening.prep && (
            <p lang="fr" className="rounded-md bg-surface p-3 text-body text-ink">
              {opening.prep}
            </p>
          )}
          <label htmlFor="eo-notes" className="text-headline text-ink">
            {t('speaking.notes')}
          </label>
          <textarea
            id="eo-notes"
            lang="fr"
            rows={6}
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            className="rounded-sm border-2 border-line bg-bg p-4 text-body text-ink focus:border-accent"
          />
          <Button onClick={startTalk}>{t('speaking.ready')}</Button>
        </>
      )}

      {phase === 'talk' && (
        <>
          {notes && (
            <details className="rounded-md bg-surface p-4">
              <summary className="min-h-12 cursor-pointer content-center text-headline text-ink">
                {t('speaking.my_notes')}
              </summary>
              <p lang="fr" className="whitespace-pre-line text-body text-ink">
                {notes}
              </p>
            </details>
          )}
          <ol aria-live="polite" className="flex flex-col gap-2">
            {turns.map((turn, i) =>
              turn.role === 'examiner' ? (
                <li key={i} lang="fr" className="rounded-md bg-surface p-3 text-body text-ink">
                  <span className="sr-only">{t('speaking.examiner')} : </span>
                  {turn.text}
                </li>
              ) : exam ? null : (
                <li
                  key={i}
                  lang="fr"
                  className="ml-8 rounded-md bg-accent-soft p-3 text-body text-ink"
                >
                  <span className="sr-only">{t('speaking.you')} : </span>
                  {turn.text || (
                    <span className="text-ink-muted">{t('speaking.nothing_heard')}</span>
                  )}
                </li>
              ),
            )}
          </ol>

          {network && !denied && (
            <p role="alert" className="rounded-md bg-danger-soft p-4 text-callout text-ink">
              {t('speaking.stt_network')}
            </p>
          )}
          {denied && (
            <p
              role="alert"
              className="flex items-start gap-3 rounded-md bg-danger-soft p-4 text-callout text-ink"
            >
              <MicOff size={20} strokeWidth={1.75} aria-hidden="true" className="mt-0.5 shrink-0" />
              {t('speaking.mic_denied')}
            </p>
          )}

          <div role="status" className="flex flex-col gap-2 rounded-md border-2 border-line p-4">
            <p className="flex items-center gap-2 text-headline text-ink">
              <Mic
                size={20}
                strokeWidth={1.75}
                aria-hidden="true"
                className={cx(floor === 'candidate' ? 'text-danger' : 'text-ink-muted')}
              />
              {floor === 'candidate'
                ? t('speaking.your_turn')
                : floor === 'thinking'
                  ? t('speaking.thinking')
                  : t('speaking.examiner_speaking')}
            </p>
            {floor === 'candidate' && (
              <p lang="fr" className="text-callout text-ink-muted">
                {exam
                  ? heard
                    ? t('speaking.hearing')
                    : t('speaking.speak_now')
                  : heard || t('speaking.speak_now')}
              </p>
            )}
          </div>

          <Button disabled={floor !== 'candidate'} onClick={() => void handOver()}>
            {t('speaking.done_turn')}
          </Button>
          <Button variant="ghost" onClick={finish}>
            <Square size={20} strokeWidth={1.75} aria-hidden="true" />
            {t('speaking.finish_task')}
          </Button>
        </>
      )}
    </div>
  );
}
