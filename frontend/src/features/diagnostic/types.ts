import type { ScriptLine } from '../../lib/speech';

export type McqSkill = 'co' | 'ce';
export type Label = 'A' | 'B' | 'C' | 'D';

export interface Question {
  item: string;
  skill: McqSkill;
  level: string;
  stem: string;
  document: {
    kind: string | null;
    title: string | null;
    text: string | null;
    image?: { url: string | null; description: string | null } | null;
  } | null;
  audio: {
    url: string | null;
    seconds: number | null;
    context: string | null;
    script: ScriptLine[];
  } | null;
  choices: Array<{ label: Label; text: string | null }>;
}

export interface Feedback {
  item: string;
  correct: boolean;
  answer: Label;
  explanation: string | null;
  rule: string | null;
}

export interface StepResponse {
  feedback: Feedback | null;
  next: Question | null;
  answered: number;
  total: number;
}

export interface Answer {
  item: string;
  choice: Label;
}

export interface Profile {
  exam: 'tcf';
  exam_date: string;
  target_nclc: number;
  minutes_per_day: 10 | 20 | 30;
}

export interface SkillEstimate {
  score: number;
  low: number;
  high: number;
  nclc: number | null;
  nclc_low: number | null;
  nclc_high: number | null;
  answered: number;
  correct: number;
}

export interface PlanWeek {
  week: number;
  starts_on: string;
  phase: 'foundations' | 'consolidation' | 'simulation' | 'final';
  focus: string[];
  daily_minutes: number;
  mock_exams: Array<{ skill: string; session: number; due_on: string }>;
}

export interface DiagnosticResult {
  target_nclc: number;
  skills: { co: SkillEstimate; ce: SkillEstimate; ee: { status: 'pending'; words: number | null } };
  plan: {
    exam_date: string;
    days_left: number;
    weeks: number;
    realistic: boolean;
    suggested_target: number | null;
    priorities: string[];
    schedule: PlanWeek[];
  };
}
