import { Headphones, Square } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';
import { Button } from '../../components/Button';
import { speakScript, speechAvailable, stopSpeech } from '../../lib/speech';
import type { Question } from './types';

interface Props {
  audio: NonNullable<Question['audio']>;
  maxPlays: number;
  autoPlay?: boolean;
}

/** Lecteur de la CO : nombre d'écoutes limité ; fichier audio si disponible, sinon synthèse vocale. */
export function AudioPlayer({ audio, maxPlays, autoPlay = false }: Props) {
  const { t } = useTranslation();
  const [plays, setPlays] = useState(0);
  const [playing, setPlaying] = useState(false);
  const [failed, setFailed] = useState(false);
  const element = useRef<HTMLAudioElement | null>(null);
  const left = maxPlays - plays;
  const canSpeak = audio.url !== null || speechAvailable();

  useEffect(
    () => () => {
      stopSpeech();
      element.current?.pause();
    },
    [],
  );

  const play = async () => {
    setPlays((p) => p + 1);
    setPlaying(true);
    try {
      if (audio.url) {
        element.current ??= new Audio(audio.url);
        element.current.currentTime = 0;
        await element.current.play();
        await new Promise((r) => element.current?.addEventListener('ended', r, { once: true }));
      } else {
        await speakScript(audio.script);
      }
    } catch {
      setFailed(true);
    } finally {
      setPlaying(false);
    }
  };

  // Examen blanc : l'audio part tout seul, une fois, comme au vrai test.
  const started = useRef(false);
  useEffect(() => {
    if (autoPlay && !started.current && canSpeak) {
      const id = window.setTimeout(() => {
        started.current = true;
        void play();
      }, 400);
      return () => window.clearTimeout(id);
    }
    // play est recréée à chaque rendu ; on ne veut lancer qu'une fois.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [autoPlay, canSpeak]);

  const stop = () => {
    stopSpeech();
    element.current?.pause();
    setPlaying(false);
  };

  return (
    <div className="flex flex-col gap-3 rounded-md bg-surface p-4">
      {audio.context && <p className="text-callout text-ink-muted">{audio.context}</p>}
      {playing ? (
        <Button variant="secondary" className="bg-bg" onClick={stop}>
          <Square size={20} strokeWidth={1.75} aria-hidden="true" />
          {t('diagnostic.audio.stop')}
        </Button>
      ) : (
        <Button variant="secondary" disabled={left <= 0 || !canSpeak} onClick={() => void play()}>
          <Headphones size={20} strokeWidth={1.75} aria-hidden="true" />
          {plays === 0 ? t('diagnostic.audio.play') : t('diagnostic.audio.replay')}
        </Button>
      )}
      {autoPlay && (failed || !canSpeak) && (
        <p className="text-callout text-danger">{t('exam.audio_failed')}</p>
      )}
      <p className="text-caption text-ink-muted" aria-live="polite">
        {t('diagnostic.audio.left', { count: Math.max(0, left) })}
      </p>
      {/* En examen blanc, pas de transcription : ce serait une aide que le vrai test n'offre pas. */}
      {!autoPlay && (failed || !canSpeak) && audio.script.length > 0 && (
        <details className="text-callout text-ink">
          <summary className="min-h-12 cursor-pointer content-center text-accent">
            {t('diagnostic.audio.transcript')}
          </summary>
          <p className="whitespace-pre-line">{audio.script.map((l) => l.text).join('\n')}</p>
        </details>
      )}
    </div>
  );
}
