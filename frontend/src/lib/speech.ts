/**
 * Lecture d'un script audio par la synthèse vocale du navigateur, en attendant les fichiers audio
 * enregistrés (voir docs/decisions/0003). Une voix par interlocuteur quand le téléphone en propose plusieurs.
 */
export interface ScriptLine {
  voice: string;
  text: string;
}

export function speechAvailable(): boolean {
  return typeof window !== 'undefined' && 'speechSynthesis' in window;
}

function frenchVoices(): SpeechSynthesisVoice[] {
  return window.speechSynthesis.getVoices().filter((v) => v.lang.toLowerCase().startsWith('fr'));
}

export function speakScript(lines: ScriptLine[], rate = 1): Promise<void> {
  if (!speechAvailable()) return Promise.reject(new Error('speech-unavailable'));
  const synth = window.speechSynthesis;
  synth.cancel();
  const voices = frenchVoices();
  const speakers = [...new Set(lines.map((l) => l.voice))];

  return new Promise((resolve, reject) => {
    lines.forEach((line, i) => {
      const u = new SpeechSynthesisUtterance(line.text);
      u.lang = 'fr-FR';
      u.rate = rate;
      if (voices.length > 0) u.voice = voices[speakers.indexOf(line.voice) % voices.length] ?? null;
      // Voix plus graves pour les hommes quand une seule voix est disponible.
      if (voices.length < 2) u.pitch = line.voice.startsWith('H') ? 0.8 : 1.1;
      if (i === lines.length - 1) u.onend = () => resolve();
      u.onerror = (e) =>
        e.error === 'interrupted' || e.error === 'canceled' ? resolve() : reject(e);
      synth.speak(u);
    });
  });
}

export function stopSpeech(): void {
  if (speechAvailable()) window.speechSynthesis.cancel();
}

/** L'examinateur parle (une voix). Rend la main à la fin de la phrase. */
export function speakLine(text: string): Promise<void> {
  return speakScript([{ voice: 'F1', text }]);
}
