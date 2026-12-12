import type { EeFeedback, EeStatus } from '../writing/types';

export type EoKind = 'entretien_dirige' | 'interaction' | 'point_de_vue';

export interface EoTask {
  ref: string;
  task_no: 1 | 2 | 3;
  kind: EoKind;
  name: string | null;
  prompt: string;
  prep_seconds: number;
  speak_seconds: number;
  opening: string;
  follow_ups: string[];
  level: string | null;
  useful_expressions: string[];
}

export interface Turn {
  role: 'examiner' | 'candidate';
  text: string;
  seconds?: number | null;
}

/** Ce qu'une tâche d'oral produit, envoyé pour correction. */
export interface Recording {
  task: string;
  turns: Turn[];
  speaking_seconds: number;
  confidence: number | null;
}

export interface EoSubmission {
  uuid: string;
  context: 'practice' | 'exam';
  status: EeStatus;
  error: string | null;
  word_count: number;
  speaking_seconds: number;
  turns: Turn[];
  text: string;
  score_20: number | null;
  nclc: number | null;
  feedback: EeFeedback | null;
  submitted_at: string;
  graded_at: string | null;
  task: (EoTask & { model_answer: null; expected_points: string[] }) | null;
}

export interface SpeakingOverview {
  groups: Array<{
    task_no: 1 | 2 | 3;
    tasks: Array<{
      ref: string;
      name: string | null;
      prompt: string;
      speak_seconds: number;
      last: { uuid: string; status: EeStatus; score_20: number | null } | null;
    }>;
  }>;
  remaining_today: number;
  daily_limit: number;
}
