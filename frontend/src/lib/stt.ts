/**
 * Transcription de la voix par le navigateur (Web Speech API : Chrome, Edge, Safari récent).
 * Choix de lancement (docs/decisions/0006) : gratuit, sans compte. Un service serveur pourra
 * remplacer ce module sans toucher aux écrans : même interface `Recognizer`.
 */

interface RecognitionAlternative {
  transcript: string;
  confidence: number;
}
interface RecognitionResult {
  isFinal: boolean;
  0: RecognitionAlternative;
}
interface RecognitionEvent {
  resultIndex: number;
  results: ArrayLike<RecognitionResult>;
}
interface BrowserRecognition {
  lang: string;
  continuous: boolean;
  interimResults: boolean;
  onresult: ((e: RecognitionEvent) => void) | null;
  onerror: ((e: { error: string }) => void) | null;
  onend: (() => void) | null;
  start(): void;
  stop(): void;
  abort(): void;
}
type RecognitionCtor = new () => BrowserRecognition;

function ctor(): RecognitionCtor | null {
  if (typeof window === 'undefined') return null;
  const w = window as unknown as {
    SpeechRecognition?: RecognitionCtor;
    webkitSpeechRecognition?: RecognitionCtor;
  };
  return w.SpeechRecognition ?? w.webkitSpeechRecognition ?? null;
}

export function sttAvailable(): boolean {
  return ctor() !== null;
}

export interface Recognizer {
  /** Commence (ou reprend) l'écoute. */
  start(): void;
  /** Arrête l'écoute et rend le texte entendu depuis start(), avec la confiance moyenne. */
  stop(): { text: string; confidence: number | null };
  /** Libère le micro. */
  dispose(): void;
}

export interface RecognizerEvents {
  /** Texte entendu jusqu'ici (final + provisoire), à chaque résultat. */
  onText?: (text: string) => void;
  /** Micro refusé ou indisponible. */
  onDenied?: () => void;
  /** Service de transcription injoignable (réseau). */
  onNetwork?: () => void;
}

export function createRecognizer(events: RecognizerEvents = {}): Recognizer {
  const Ctor = ctor();
  if (!Ctor) throw new Error('stt-unavailable');
  let rec: BrowserRecognition | null = null;
  let listening = false;
  let finals: string[] = [];
  let interim = '';
  let confidences: number[] = [];

  const open = () => {
    const r = new Ctor();
    r.lang = 'fr-FR';
    r.continuous = true;
    r.interimResults = true;
    r.onresult = (e) => {
      interim = '';
      for (let i = e.resultIndex; i < e.results.length; i++) {
        const res = e.results[i]!;
        if (res.isFinal) {
          finals.push(res[0].transcript.trim());
          if (res[0].confidence > 0) confidences.push(res[0].confidence);
        } else {
          interim += res[0].transcript;
        }
      }
      events.onText?.([...finals, interim.trim()].filter(Boolean).join(' '));
    };
    r.onerror = (e) => {
      if (
        e.error === 'not-allowed' ||
        e.error === 'service-not-allowed' ||
        e.error === 'audio-capture'
      ) {
        listening = false;
        events.onDenied?.();
      } else if (e.error === 'network') {
        events.onNetwork?.();
      }
    };
    // Le navigateur coupe l'écoute après un silence : on relance tant que le candidat a la parole.
    r.onend = () => {
      if (listening) {
        try {
          r.start();
        } catch {
          rec = null;
          open();
        }
      }
    };
    rec = r;
    r.start();
  };

  return {
    start() {
      finals = [];
      interim = '';
      confidences = [];
      listening = true;
      if (rec) {
        try {
          rec.start();
        } catch {
          // déjà en cours
        }
      } else {
        open();
      }
    },
    stop() {
      listening = false;
      rec?.stop();
      const text = [...finals, interim.trim()].filter(Boolean).join(' ');
      const confidence = confidences.length
        ? confidences.reduce((a, b) => a + b, 0) / confidences.length
        : null;
      return { text, confidence };
    },
    dispose() {
      listening = false;
      rec?.abort();
      rec = null;
    },
  };
}
