export interface EeDocument {
  title: string | null;
  text: string;
}

export interface EeTask {
  ref: string;
  task_no: 1 | 2 | 3;
  genre: string | null;
  prompt: string;
  documents: EeDocument[];
  split_hint: string | null;
  min_words: number;
  max_words: number;
  level: string | null;
  useful_expressions: string[];
}

export type CriterionKey = 'task' | 'coherence' | 'lexicon' | 'grammar';

export interface EeFeedback {
  score_20: number;
  criteria: Array<{ key: CriterionKey; score: number; comment: string }>;
  summary: string;
  strengths: string[];
  annotations: Array<{ excerpt: string; problem: string; correction: string; rule: string }>;
  improved_version: string;
  next_steps: string[];
}

export type EeStatus = 'pending' | 'queued' | 'grading' | 'done' | 'failed';

export interface EeSubmission {
  uuid: string;
  context: 'diagnostic' | 'practice' | 'exam';
  status: EeStatus;
  error: string | null;
  word_count: number;
  text: string;
  score_20: number | null;
  nclc: number | null;
  /** null si le texte était vide (0/20 sans correction détaillée). */
  feedback: EeFeedback | null;
  submitted_at: string;
  graded_at: string | null;
  task: (EeTask & { model_answer: string | null; expected_points: string[] }) | null;
}

export interface WritingOverview {
  groups: Array<{
    task_no: 1 | 2 | 3;
    tasks: Array<{
      ref: string;
      genre: string | null;
      prompt: string;
      min_words: number;
      max_words: number;
      last: { uuid: string; status: EeStatus; score_20: number | null } | null;
    }>;
  }>;
  recent: EeSubmission[];
  remaining_today: number;
  daily_limit: number;
}

export function isFinal(status: EeStatus): boolean {
  return status === 'done' || status === 'failed';
}

/** Ce qu'il faut pour afficher une correction (écrit ou oral). */
export interface GradedProduction {
  score_20: number | null;
  nclc: number | null;
  word_count: number;
  text: string;
  feedback: EeFeedback | null;
  turns?: Array<{ role: 'examiner' | 'candidate'; text: string }>;
  task: { model_answer: string | null } | null;
}
