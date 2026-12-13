import type { Label, McqSkill, Question } from '../diagnostic/types';
import type { EoSubmission, EoTask, Recording } from '../speaking/types';
import type { EeSubmission, EeTask } from '../writing/types';

export type ExamSkill = McqSkill | 'ee' | 'eo';

export interface ExamListItem {
  id: string;
  skill: ExamSkill;
  number: number;
  duration_seconds: number;
  best: { score: number; nclc: number | null; uuid: string } | null;
  in_progress: string | null;
  planned_on: string | null;
}

export interface Access {
  status: 'active' | 'expired' | 'none';
  ends_at: string | null;
  since: string | null;
}

export interface ExamList {
  sessions: ExamListItem[];
  next: { skill: string; session: number; due_on: string } | null;
  /** Examens visibles mais verrouillés tant que l'accès complet n'est pas activé. */
  access: Access & {
    locked: boolean;
    price_xaf: number;
    days: number;
    orange_money: string;
    whatsapp_url: string;
    contact_url: string;
  };
}

export interface AttemptInfo {
  uuid: string;
  skill: ExamSkill;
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
  /** Examen d'EE : les 3 tâches et les textes en cours. */
  tasks?: EeTask[];
  texts?: Record<string, string>;
  /** Examen d'EO : les 3 tâches et ce qui a été dit. */
  speakingTasks?: EoTask[];
  recordings?: Record<string, Recording>;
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

/** Résultat d'un examen blanc d'EE ou d'EO : note quand les 3 corrections sont faites. */
export interface WritingExamResult {
  attempt: {
    uuid: string;
    skill: 'ee' | 'eo';
    number: number;
    status: 'grading' | 'done' | 'failed';
    score: number | null;
    nclc: number | null;
    late: boolean;
    submitted_at: string;
    target_nclc: number;
  };
  submissions: Array<EeSubmission | EoSubmission>;
}
