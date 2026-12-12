import type { Label, McqSkill, Question } from '../diagnostic/types';

export interface ExamListItem {
  id: string;
  skill: McqSkill;
  number: number;
  duration_seconds: number;
  best: { score: number; nclc: number | null; uuid: string } | null;
  in_progress: string | null;
  planned_on: string | null;
}

export interface ExamList {
  sessions: ExamListItem[];
  next: { skill: string; session: number; due_on: string } | null;
}

export interface AttemptInfo {
  uuid: string;
  skill: McqSkill;
  number: number;
  duration_seconds: number;
  deadline_at: string;
  server_now: string;
}

/** Examen en cours, gardé sur le téléphone : un rechargement ou une coupure ne perd rien. */
export interface LocalExam {
  attempt: AttemptInfo;
  questions: Question[];
  answers: Record<string, Label>;
  current: number;
  /** Décalage horloge serveur − horloge du téléphone, en ms. */
  offset: number;
}

export interface ExamResult {
  attempt: {
    uuid: string;
    skill: McqSkill;
    number: number;
    score: number;
    nclc: number | null;
    correct: number;
    total: number;
    by_level: Record<string, { total: number; correct: number }>;
    late: boolean;
    submitted_at: string;
    target_nclc: number;
  };
  review: Array<{
    item: string;
    position: number;
    level: string;
    stem: string;
    choice: Label | null;
    answer: Label;
    choices: Array<{ label: Label; text: string | null }>;
    transcript: string | null;
    explanation: string | null;
  }>;
}
