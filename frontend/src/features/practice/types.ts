import type { Label, McqSkill, Question } from '../diagnostic/types';

export interface PracticeQuestion extends Question {
  answer: Label;
  explanation: string | null;
  rule: string | null;
}

export interface SessionInfo {
  uuid: string;
  skill: McqSkill;
  kind: 'plan' | 'skill' | 'review';
  total: number;
}

export interface LocalAnswer {
  client_uuid: string;
  item: string;
  choice: Label | null;
  correct: boolean;
  time_ms: number;
  answered_at: string;
  session: string;
}

/** Séance gardée sur le téléphone : elle se joue et se termine sans réseau. */
export interface LocalSession {
  session: SessionInfo;
  questions: PracticeQuestion[];
  answers: LocalAnswer[];
  finished: boolean;
  synced: boolean;
}

export interface PracticeOverview {
  today_skill: McqSkill;
  skills: Array<{ skill: McqSkill; answered: number; accuracy: number | null; due: number }>;
  reviews_due: number;
  streak_days: number;
}
