import { useSyncExternalStore } from 'react';
import { load, save } from '../../lib/storage';
import type { Answer, DiagnosticResult, Feedback, McqSkill, Profile, Question } from './types';

/**
 * État du diagnostic, gardé dans le navigateur (aucun compte) : la reprise après fermeture de l'app
 * retombe exactement sur la même question, avec la même correction affichée si elle l'était.
 */
export type Phase = McqSkill | 'ee' | 'done';

export interface DiagnosticState {
  profile: Profile | null;
  phase: Phase;
  answers: Record<McqSkill, Answer[]>;
  current: Question | null;
  /** Question suivante, reçue avec la correction et affichée après « Continuer ». */
  upcoming: Question | null;
  feedback: Feedback | null;
  writing: string;
  result: DiagnosticResult | null;
}

const KEY = 'cap7.diagnostic.v1';
export const PER_SKILL = 10;
export const TOTAL_ITEMS = 21;
export const ORDER: McqSkill[] = ['co', 'ce'];

const initial: DiagnosticState = {
  profile: null,
  phase: 'co',
  answers: { co: [], ce: [] },
  current: null,
  upcoming: null,
  feedback: null,
  writing: '',
  result: null,
};

let state: DiagnosticState = load(KEY, initial);
const listeners = new Set<() => void>();

export function getDiagnostic(): DiagnosticState {
  return state;
}

export function updateDiagnostic(patch: Partial<DiagnosticState>): void {
  state = { ...state, ...patch };
  save(KEY, state);
  listeners.forEach((l) => l());
}

export function resetDiagnostic(keepProfile = true): void {
  updateDiagnostic({ ...initial, profile: keepProfile ? state.profile : null });
}

export function useDiagnostic(): DiagnosticState {
  return useSyncExternalStore(
    (cb) => {
      listeners.add(cb);
      return () => listeners.delete(cb);
    },
    () => state,
    () => state,
  );
}

/** Pour les tests : recharge l'état depuis le stockage. */
export function reloadDiagnostic(): void {
  state = load(KEY, initial);
  listeners.forEach((l) => l());
}
