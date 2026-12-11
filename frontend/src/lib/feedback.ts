import { load, save } from './storage';

/**
 * Sons et vibrations de feedback (charte, CONCEPTION §12 bis). Les sons sont synthétisés ici avec la
 * Web Audio API : aucun fichier, aucun emprunt à une autre app. Volume bas, enveloppes douces.
 */
export interface FeedbackSettings {
  sounds: boolean;
  haptics: boolean;
}

const KEY = 'cap7.feedback';
const GAIN = 0.08;

export function getFeedbackSettings(): FeedbackSettings {
  return load<FeedbackSettings>(KEY, { sounds: true, haptics: true });
}

export function setFeedbackSettings(settings: FeedbackSettings): void {
  save(KEY, settings);
}

let ctx: AudioContext | null = null;
function audio(): AudioContext | null {
  if (typeof window === 'undefined' || !('AudioContext' in window)) return null;
  ctx ??= new AudioContext();
  if (ctx.state === 'suspended') void ctx.resume();
  return ctx;
}

function tone(freq: number, start: number, duration: number, type: OscillatorType = 'sine'): void {
  const ac = audio();
  if (!ac) return;
  const t0 = ac.currentTime + start;
  const osc = ac.createOscillator();
  const gain = ac.createGain();
  osc.type = type;
  osc.frequency.setValueAtTime(freq, t0);
  gain.gain.setValueAtTime(0, t0);
  gain.gain.linearRampToValueAtTime(GAIN, t0 + 0.012);
  gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);
  osc.connect(gain).connect(ac.destination);
  osc.start(t0);
  osc.stop(t0 + duration + 0.02);
}

function vibrate(pattern: number[]): void {
  if (getFeedbackSettings().haptics && 'vibrate' in navigator) navigator.vibrate(pattern);
}

export type FeedbackEvent = 'correct' | 'wrong' | 'goal' | 'neutral';

export function playFeedback(event: FeedbackEvent): void {
  const { sounds } = getFeedbackSettings();
  if (sounds) {
    if (event === 'correct') {
      tone(660, 0, 0.09);
      tone(880, 0.08, 0.1);
    } else if (event === 'wrong') {
      tone(220, 0, 0.2, 'triangle');
    } else if (event === 'goal') {
      tone(523, 0, 0.4);
      tone(659, 0, 0.4);
      tone(784, 0, 0.4);
    } else {
      tone(440, 0, 0.3);
    }
  }
  if (event === 'correct') vibrate([15]);
  if (event === 'wrong') vibrate([15, 60, 15]);
}
