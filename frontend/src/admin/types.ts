import type { SkillCode } from '../lib/skills';

export interface AdminSession {
  admin: boolean;
  verified: boolean;
  first_name: string;
  email: string;
  verify_ttl_minutes: number;
}

export interface Paged<T> {
  data: T[];
  meta: { page: number; pages: number; total: number };
}

export type Windows = { today: number; week: number; month: number };

export interface Overview {
  kpis: {
    users: Windows & { total: number };
    active: Windows;
    practice: Windows;
    exams: Windows;
    ee: Windows;
    eo: Windows;
  };
  series: Array<{ date: string; signups: number; active: number }>;
  skills: Record<
    SkillCode,
    {
      week: { count: number; success_rate: number | null; avg_score_20: number | null };
      learners: number;
      at_target: number;
      distribution: Record<string, number>;
    }
  >;
  progression: Record<SkillCode, { learners: number; avg_gain: number | null }>;
  alerts: {
    failed_jobs: number;
    corrections_failed: number;
    corrections_stuck: number;
    cron_stale: boolean;
    ai_key_missing: boolean;
  };
}

export interface UserRow {
  id: number;
  first_name: string;
  email: string | null;
  role: 'learner' | 'admin';
  status: 'active' | 'suspended';
  target_exam: string;
  target_nclc: number;
  exam_date: string | null;
  created_at: string | null;
  last_active_at: string | null;
  nclc?: Partial<Record<SkillCode, number | null>>;
  access: AccessState;
}

/** Accès complet (offre unique) : activé à la main après vérification du paiement Orange Money. */
export interface AccessState {
  status: 'active' | 'expired' | 'none';
  ends_at: string | null;
  since: string | null;
}

export interface ContactRequestRow {
  id: number;
  kind: 'payment' | 'question' | 'whatsapp';
  status: 'new' | 'done' | 'rejected';
  name: string;
  email: string | null;
  phone: string | null;
  payer_phone: string | null;
  transaction_ref: string | null;
  amount_xaf: number | null;
  message: string | null;
  has_proof: boolean;
  created_at: string | null;
  handled_at: string | null;
  user: { id: number; first_name: string; email: string; access: AccessState } | null;
}

export interface RequestsPage extends Paged<ContactRequestRow> {
  counts: Partial<Record<ContactRequestRow['kind'], number>>;
}

export interface Copy {
  id: number;
  context: string;
  status: string;
  error: string | null;
  score_20: number | null;
  nclc: number | null;
  word_count: number;
  created_at: string | null;
}

export interface UserDetail {
  passes: PassRow[];
  user: UserRow & {
    locale: string;
    timezone: string;
    minutes_per_day: number;
    study_time: string;
    suspended_at: string | null;
    settings: { email_daily: boolean; email_reminders: boolean };
  };
  estimates: Array<{
    skill: SkillCode;
    source: string;
    nclc: number | null;
    score: number | null;
    at: string;
  }>;
  plan: {
    exam_date: string;
    target_nclc: number;
    weeks: number;
    realistic: boolean;
    suggested_target: number | null;
    generated_at: string;
  } | null;
  totals: {
    answers: number;
    success_rate: number | null;
    practice_sessions: number;
    exams: number;
    ee: number;
    eo: number;
  };
  practice: Array<{
    skill: SkillCode;
    kind: string;
    total: number;
    correct: number | null;
    started_at: string;
    finished: boolean;
  }>;
  exams: Array<{
    uuid: string;
    skill: SkillCode;
    session: string;
    title: string | null;
    score: number | null;
    nclc: number | null;
    late: boolean;
    started_at: string;
    submitted_at: string | null;
  }>;
  writing: Copy[];
  speaking: Copy[];
}

export interface SessionRow {
  id: string;
  skill: SkillCode;
  number: number;
  title: string;
  status: string;
  content_version: number;
  use: 'exam' | 'practice';
  items: number;
  answers: number;
  success_rate: number | null;
  attempts: number;
  avg_score: number | null;
  flagged: number;
  imported_at: string | null;
}

export interface Flagged {
  ref: string;
  session: string;
  skill: SkillCode;
  level: string;
  stem: string;
  answers: number;
  success_rate: number;
  expected: [number, number] | null;
  flag: 'too_easy' | 'too_hard';
}

export interface QuestionDetail {
  ref: string;
  position: number | null;
  level: string;
  status: string;
  stem: string;
  document: {
    kind: string | null;
    title: string | null;
    text: string | null;
    image: { url: string | null; description: string | null } | null;
  } | null;
  audio: {
    url: string | null;
    seconds: number | null;
    script: Array<{ voice: string; text: string }>;
    missing: boolean;
  } | null;
  choices: Array<{ label: string; text: string | null; correct: boolean; picked: number }>;
  explanation: string | null;
  rule: string | null;
  stats: {
    answers: number;
    success_rate: number | null;
    avg_seconds: number | null;
    flag: 'too_easy' | 'too_hard' | null;
  };
}

export interface TaskDetail {
  ref: string;
  task_no: number;
  genre: string | null;
  prompt: string;
  documents: unknown;
  min_words: number | null;
  max_words: number | null;
  model_answer: string | null;
  prep_seconds?: number;
  speak_seconds?: number;
  submissions: number;
  avg_score_20: number | null;
}

export interface SessionDetail {
  session: {
    id: string;
    skill: SkillCode;
    number: number;
    title: string;
    status: string;
    content_version: number;
    duration_seconds: number;
  };
  questions: QuestionDetail[];
  tasks: TaskDetail[];
}

export interface AiOverview {
  provider: {
    driver: string;
    key_configured: boolean;
    model: string;
    last_success_at: string | null;
    daily_limit_ee: number;
    daily_limit_eo: number;
  };
  queues: Record<'ee' | 'eo', Record<string, number>>;
  failed_reasons: Record<string, number>;
  cost: {
    month_usd: number;
    month_xaf: number;
    today_usd: number;
    copies_month: number;
    avg_per_copy_usd: number | null;
    usd_to_xaf: number;
    series: Array<{
      date: string;
      copies: number;
      input_tokens: number;
      output_tokens: number;
      usd: number;
    }>;
  };
  transcription: { avg_confidence: number | null; near_empty: number; total: number };
}

export interface AiCopy {
  id: number;
  kind: 'ee' | 'eo';
  context: string;
  status: string;
  error: string | null;
  task: string | null;
  user: { id: number; email: string | null; first_name: string } | null;
  score_20: number | null;
  nclc: number | null;
  word_count: number;
  model: string | null;
  usd: number | null;
  created_at: string | null;
  graded_at: string | null;
}

export interface EmailsData extends Paged<{
  id: number;
  kind: string;
  sent_on: string;
  created_at: string | null;
  user: { id: number; email: string | null; first_name: string } | null;
}> {
  summary: {
    today: number;
    week: number;
    kinds: string[];
    opted_out_daily: number;
    opted_out_reminders: number;
    recipients: number;
  };
  series: Array<{ date: string; total: number }>;
}

export interface SystemData {
  heartbeat: { last_at: string | null; minutes_ago: number | null; stale: boolean };
  queue: { pending: number; oldest_minutes: number | null; failed: number };
  failed_jobs: Array<{
    uuid: string;
    queue: string;
    name: string | null;
    error: string;
    failed_at: string;
  }>;
  version: {
    revision: string | null;
    deployed_at: string | null;
    env: string;
    php: string;
    laravel: string;
  };
  content: { sessions: number; questions: number; version: number; last_import: string | null };
}

export interface AdminRow {
  id: number;
  first_name: string;
  email: string;
  status: string;
  last_active_at: string | null;
  created_at: string | null;
}

export interface AuditData extends Paged<{
  id: number;
  admin: string | null;
  action: string;
  target_type: string | null;
  target_id: string | null;
  target_label: string | null;
  meta: Record<string, unknown> | null;
  ip: string | null;
  created_at: string | null;
}> {
  actions: string[];
}

export interface Remaining {
  ends_at: string | null;
  unlimited: boolean;
  /** Jours restants (arrondis au-dessus) ; négatif : expiré depuis N jours. */
  days_left: number | null;
  state: 'active' | 'expiring' | 'expired' | 'none';
}

export interface FinanceOverview {
  currency: 'XAF';
  offer: { price_xaf: number; days: number };
  summary: {
    month_xaf: number;
    prev_month_xaf: number;
    total_xaf: number;
    passes: number;
    offered: number;
    paying_learners: number;
    per_learner_xaf: number;
    refunded_xaf: number;
    refunded: number;
    active: number;
    expiring_7d: number;
  };
  series: Array<{ date: string; amount_xaf: number; passes: number }>;
  by_source: Array<{ source: string; passes: number; amount_xaf: number }>;
}

export type FinanceLearners = Paged<
  Remaining & {
    user: { id: number; first_name: string; email: string } | null;
    email: string | null;
    passes: number;
    total_xaf: number;
    first_at: string | null;
    last_at: string | null;
  }
>;

export interface SubscriptionsPage extends Paged<
  Remaining & {
    user: { id: number; first_name: string; email: string; status: string };
    since: string | null;
    passes: number;
    total_xaf: number;
  }
> {
  counts: { active: number; expiring: number; expired: number };
}

export interface PassRow {
  id: number;
  amount_xaf: number;
  source: string;
  starts_at: string | null;
  ends_at: string | null;
  revoked_at: string | null;
  created_at: string | null;
  note: string | null;
}

export type Audience = 'user' | 'all' | 'active' | 'none' | 'expiring' | 'expired' | 'inactive';
export type Cta = 'none' | 'app' | 'offer' | 'exams';

export interface MessagesPage extends Paged<{
  id: number;
  audience: Audience;
  user: { id: number; first_name: string; email: string } | null;
  subject: string;
  recipients: number;
  sent_by: string | null;
  created_at: string | null;
}> {
  audiences: Record<Exclude<Audience, 'user'>, number>;
}
