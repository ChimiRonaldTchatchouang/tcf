import { api } from '../../lib/api';
import { load, save } from '../../lib/storage';
import type { LocalAnswer, LocalSession, PracticeQuestion, SessionInfo } from './types';

const KEY = 'cap7.practice.v1';
const KEEP = 5; // séances gardées en local

interface Store {
  sessions: LocalSession[];
}

function read(): Store {
  return load<Store>(KEY, { sessions: [] });
}

function write(store: Store): void {
  save(KEY, { sessions: store.sessions.slice(0, KEEP) });
}

export function getSession(uuid: string): LocalSession | null {
  return read().sessions.find((s) => s.session.uuid === uuid) ?? null;
}

/** Séance commencée et pas encore terminée (à reprendre). */
export function unfinishedSession(): LocalSession | null {
  return read().sessions.find((s) => !s.finished) ?? null;
}

export function saveNewSession(session: SessionInfo, questions: PracticeQuestion[]): LocalSession {
  const local: LocalSession = { session, questions, answers: [], finished: false, synced: false };
  const store = read();
  write({ sessions: [local, ...store.sessions.filter((s) => s.session.uuid !== session.uuid)] });
  return local;
}

function update(uuid: string, change: (s: LocalSession) => LocalSession): LocalSession | null {
  const store = read();
  let updated: LocalSession | null = null;
  write({
    sessions: store.sessions.map((s) => {
      if (s.session.uuid !== uuid) return s;
      updated = change(s);
      return updated;
    }),
  });
  return updated;
}

export function recordAnswer(uuid: string, answer: LocalAnswer): LocalSession | null {
  return update(uuid, (s) =>
    s.answers.some((a) => a.item === answer.item)
      ? s
      : { ...s, answers: [...s.answers, answer], synced: false },
  );
}

export function finishLocal(uuid: string): LocalSession | null {
  return update(uuid, (s) => ({ ...s, finished: true, synced: false }));
}

export function pendingCount(): number {
  return read().sessions.filter((s) => !s.synced && s.answers.length > 0).length;
}

/**
 * Envoie au serveur ce qui ne l'a pas encore été (réponses puis clôture). Rejouable sans risque :
 * le serveur ignore une réponse déjà reçue (client_uuid). Renvoie le nombre de séances synchronisées.
 */
export async function syncPractice(): Promise<number> {
  if (typeof navigator !== 'undefined' && !navigator.onLine) return 0;
  let done = 0;
  for (const s of read().sessions.filter((x) => !x.synced && x.answers.length > 0)) {
    try {
      await api('/answers/batch', {
        body: {
          answers: s.answers.map(
            ({ client_uuid, item, choice, time_ms, answered_at, session }) => ({
              client_uuid,
              item,
              choice,
              time_ms,
              answered_at,
              session,
            }),
          ),
        },
      });
      if (s.finished) await api(`/practice/sessions/${s.session.uuid}/finish`, { method: 'POST' });
      // Synchronisée seulement si rien n'a changé pendant l'envoi.
      update(s.session.uuid, (x) => ({
        ...x,
        synced: x.answers.length === s.answers.length && x.finished === s.finished,
      }));
      done++;
    } catch {
      return done; // réseau perdu : on réessaiera au prochain retour en ligne
    }
  }
  return done;
}

export function resetPractice(): void {
  save(KEY, { sessions: [] });
}

export function uuid(): string {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return crypto.randomUUID();
  // Repli (anciens navigateurs) : UUID v4 à partir de Math.random.
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
  });
}
