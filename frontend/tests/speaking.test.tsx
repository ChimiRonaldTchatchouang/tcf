import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { clearExam, getExam, saveExam } from '../src/features/exam/store';
import type { EoTask } from '../src/features/speaking/types';
import { setLocale } from '../src/i18n';
import { mockApi, renderAt } from './render';

// Voix et micro simulés : le « candidat » dit la phrase suivante de la liste à chaque prise de parole.
const said: string[] = [];
vi.mock('../src/lib/speech', async (orig) => ({
  ...(await orig<typeof import('../src/lib/speech')>()),
  speakLine: vi.fn(() => Promise.resolve()),
  stopSpeech: vi.fn(),
}));
vi.mock('../src/lib/stt', () => ({
  sttAvailable: () => true,
  createRecognizer: (events: { onText?: (t: string) => void }) => {
    let current = '';
    return {
      start() {
        current = said.shift() ?? '';
        events.onText?.(current);
      },
      stop: () => ({ text: current, confidence: 0.9 }),
      dispose() {},
    };
  },
}));

const user = {
  id: 1,
  first_name: 'Awa',
  email: 'awa@example.com',
  locale: 'fr',
  target_exam: 'tcf',
  target_nclc: 7,
  exam_date: '2027-03-01',
  minutes_per_day: 20,
  study_time: '19:00',
  settings: { sounds: false, haptics: false, email_daily: true, email_reminders: true },
};
const signedIn = { 'GET /me': () => ({ json: { user } }) };
const subUuid = '55555555-5555-4555-8555-555555555555';
const examUuid = '66666666-6666-4666-8666-666666666666';

function task(no: 1 | 2 | 3, prep = 0): EoTask {
  return {
    ref: `tcf-eo-s11-t${no}`,
    task_no: no,
    kind: no === 2 ? 'interaction' : no === 1 ? 'entretien_dirige' : 'point_de_vue',
    name: `Tâche ${no}`,
    prompt: `Consigne orale ${no}`,
    prep_seconds: prep,
    speak_seconds: 120,
    opening: `Bonjour, tâche ${no}.`,
    follow_ups: ['Avec qui vivez-vous ?'],
    level: 'B1',
    useful_expressions: [],
  };
}

beforeEach(() => {
  localStorage.clear();
  clearExam();
  setLocale('fr');
  said.length = 0;
});
afterEach(() => vi.unstubAllGlobals());

describe('Expression orale', () => {
  it('prépare, échange avec l’examinateur IA, puis envoie la transcription', async () => {
    said.push('Quels sont vos horaires ?', 'Merci, au revoir.');
    const calls = mockApi({
      ...signedIn,
      'GET /eo/tasks/tcf-eo-s11-t2': () => ({ json: { task: task(2, 120) } }),
      'POST /eo/turns': () => ({ json: { reply: 'Nous ouvrons à 6 h.' } }),
      'POST /eo/submissions': () => ({
        status: 202,
        json: { submission: { uuid: subUuid, status: 'queued', task: null } },
      }),
      [`GET /eo/submissions/${subUuid}`]: () => ({
        json: { submission: { uuid: subUuid, status: 'queued', task: null } },
      }),
    });
    renderAt('/eo/tcf-eo-s11-t2');
    expect(await screen.findByText('Consigne orale 2')).toBeInTheDocument();
    expect(screen.getByText(/l'audio n'est pas enregistré/)).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Commencer' }));
    expect(screen.getByText('Préparation')).toBeInTheDocument();
    await userEvent.type(screen.getByLabelText('Tes notes (seulement pour toi)'), 'horaires, prix');
    await userEvent.click(screen.getByRole('button', { name: 'Je suis prêt, on commence' }));

    expect(await screen.findByText('Bonjour, tâche 2.')).toBeInTheDocument();
    expect(await screen.findByText('À toi de parler')).toBeInTheDocument();
    expect(screen.getAllByText('Quels sont vos horaires ?').length).toBeGreaterThan(0);
    await userEvent.click(screen.getByRole('button', { name: "J'ai fini de répondre" }));
    expect(await screen.findByText('Nous ouvrons à 6 h.')).toBeInTheDocument();
    const turn = calls.find((c) => c.route === 'POST /eo/turns')?.body as { turns: unknown[] };
    expect(turn.turns).toEqual([
      { role: 'examiner', text: 'Bonjour, tâche 2.' },
      { role: 'candidate', text: 'Quels sont vos horaires ?' },
    ]);

    await screen.findByText('À toi de parler');
    await userEvent.click(screen.getByRole('button', { name: 'Terminer la tâche' }));
    await waitFor(() => expect(calls.some((c) => c.route === 'POST /eo/submissions')).toBe(true));
    const body = calls.find((c) => c.route === 'POST /eo/submissions')?.body as {
      task: string;
      turns: Array<{ role: string; text: string }>;
      confidence: number;
    };
    expect(body.task).toBe('tcf-eo-s11-t2');
    expect(body.turns.map((t) => t.text)).toEqual([
      'Bonjour, tâche 2.',
      'Quels sont vos horaires ?',
      'Nous ouvrons à 6 h.',
      'Merci, au revoir.',
    ]);
    expect(body.confidence).toBe(0.9);
    expect(await screen.findByText('Correction en cours')).toBeInTheDocument();
  });

  it('enchaîne les relances prévues hors interaction', async () => {
    said.push('Je m’appelle Awa.', 'Avec ma sœur.');
    mockApi({
      ...signedIn,
      'GET /eo/tasks/tcf-eo-s11-t1': () => ({ json: { task: task(1) } }),
    });
    renderAt('/eo/tcf-eo-s11-t1');
    await userEvent.click(await screen.findByRole('button', { name: 'Commencer' }));
    await screen.findByText('À toi de parler');
    await userEvent.click(screen.getByRole('button', { name: "J'ai fini de répondre" }));
    expect(await screen.findByText('Avec qui vivez-vous ?')).toBeInTheDocument();
  });
});

describe('Examen blanc d’oral', () => {
  it('passe les 3 tâches à la suite sans afficher la transcription, puis remet', async () => {
    said.push('Réponse un', 'Question deux', 'Avis trois');
    const now = new Date();
    const calls = mockApi({
      ...signedIn,
      'POST /eo/turns': () => ({ json: { reply: 'Oui.' } }),
      [`POST /exams/attempts/${examUuid}/submit`]: () => ({
        json: {
          attempt: {
            uuid: examUuid,
            skill: 'eo',
            number: 1,
            status: 'grading',
            score: null,
            nclc: null,
            late: false,
            submitted_at: now.toISOString(),
            target_nclc: 7,
          },
          submissions: [],
        },
      }),
    });
    saveExam({
      attempt: {
        uuid: examUuid,
        skill: 'eo',
        number: 1,
        duration_seconds: 720,
        deadline_at: new Date(now.getTime() + 1e6).toISOString(),
        server_now: now.toISOString(),
      },
      questions: [],
      answers: {},
      speakingTasks: [task(1), task(2), task(3)],
      recordings: {},
      current: 0,
      offset: 0,
    });
    renderAt(`/examen/${examUuid}`);
    for (const n of [1, 2, 3]) {
      expect(await screen.findByText(`Consigne orale ${n}`)).toBeInTheDocument();
      await userEvent.click(screen.getByRole('button', { name: 'Commencer' }));
      await screen.findByText('À toi de parler');
      expect(screen.getByText("On t'entend.")).toBeInTheDocument();
      expect(screen.queryByText(/Réponse un|Question deux|Avis trois/)).not.toBeInTheDocument();
      await userEvent.click(screen.getByRole('button', { name: 'Terminer la tâche' }));
    }
    expect(await screen.findByText(/Tes 3 prises de parole sont corrigées/)).toBeInTheDocument();
    const body = calls.find((c) => c.route === `POST /exams/attempts/${examUuid}/submit`)?.body as {
      recordings: Array<{ task: string; turns: Array<{ text: string }> }>;
    };
    expect(body.recordings.map((r) => r.task)).toEqual([
      'tcf-eo-s11-t1',
      'tcf-eo-s11-t2',
      'tcf-eo-s11-t3',
    ]);
    expect(body.recordings[2]!.turns[1]!.text).toBe('Avis trois');
    expect(getExam(examUuid)).toBeNull();
  });
});
