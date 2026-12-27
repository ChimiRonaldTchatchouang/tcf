import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { clearExam, getExam, saveExam } from '../src/features/exam/store';
import { getDraft } from '../src/features/writing/drafts';
import type { EeSubmission, EeTask } from '../src/features/writing/types';
import { setLocale } from '../src/i18n';
import { mockApi, renderAt } from './render';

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
const subUuid = '33333333-3333-4333-8333-333333333333';
const examUuid = '44444444-4444-4444-8444-444444444444';

function task(no: 1 | 2 | 3): EeTask {
  return {
    ref: `tcf-ee-s11-t${no}`,
    task_no: no,
    genre: 'courriel',
    prompt: `Consigne ${no}`,
    documents: no === 3 ? [{ title: 'Document 1', text: 'Pour le télétravail.' }] : [],
    split_hint: null,
    min_words: 3,
    max_words: 10,
    level: 'B1',
    useful_expressions: ['Je viens de'],
  };
}

function submission(status: EeSubmission['status']): EeSubmission {
  const done = status === 'done';
  return {
    uuid: subUuid,
    context: 'practice',
    status,
    error: status === 'failed' ? 'unavailable' : null,
    word_count: 4,
    text: 'Salut Paul, ça va',
    score_20: done ? 11 : null,
    nclc: done ? 7 : null,
    feedback: done
      ? {
          score_20: 11,
          criteria: (['task', 'coherence', 'lexicon', 'grammar'] as const).map((key) => ({
            key,
            score: 3,
            comment: `Commentaire ${key}`,
          })),
          summary: 'Bon début.',
          strengths: ['Registre adapté'],
          annotations: [
            {
              excerpt: 'il faut que tu vas',
              problem: 'Subjonctif attendu',
              correction: 'il faut que tu ailles',
              rule: 'Il faut que + subjonctif.',
            },
          ],
          improved_version: 'Texte amélioré.',
          next_steps: ['Conseil 1', 'Conseil 2', 'Conseil 3'],
        }
      : null,
    submitted_at: '2026-12-12T10:00:00Z',
    graded_at: done ? '2026-12-12T10:01:00Z' : null,
    task: { ...task(1), model_answer: done ? 'Corrigé.' : null, expected_points: [] },
  };
}

beforeEach(() => {
  localStorage.clear();
  clearExam();
  setLocale('fr');
});

afterEach(() => vi.unstubAllGlobals());

describe('Expression écrite', () => {
  it('liste les tâches par type et les corrections restantes', async () => {
    mockApi({
      ...signedIn,
      'GET /ee/tasks': () => ({
        json: {
          groups: [1, 2, 3].map((no) => ({
            task_no: no,
            tasks:
              no === 1
                ? [{ ...task(1), last: { uuid: subUuid, status: 'done', score_20: 12 } }]
                : [],
          })),
          recent: [],
          remaining_today: 9,
          daily_limit: 10,
        },
      }),
    });
    renderAt('/ee');
    expect(
      await screen.findByText("9 corrections restantes aujourd'hui sur 10."),
    ).toBeInTheDocument();
    expect(screen.getByText('Dernière note : 12/20')).toBeInTheDocument();
    expect(screen.getByText('Tâche 3 : synthèse et opinion')).toBeInTheDocument();
  });

  it('garde le brouillon, compte les mots, envoie le texte puis affiche la correction', async () => {
    let polls = 0;
    const calls = mockApi({
      ...signedIn,
      'GET /ee/tasks/tcf-ee-s11-t1': () => ({ json: { task: task(1) } }),
      'POST /ee/submissions': () => ({ status: 202, json: { submission: submission('queued') } }),
      [`GET /ee/submissions/${subUuid}`]: () => {
        polls++;
        return { json: { submission: submission('done') } };
      },
    });
    renderAt('/ee/tcf-ee-s11-t1');
    const box = await screen.findByLabelText('Ton texte (3 à 10 mots)');
    expect(screen.getByRole('button', { name: 'Envoyer pour correction' })).toBeDisabled();
    await userEvent.type(box, 'Salut Paul, ça va');
    expect(screen.getByText('4 mots · objectif 3 à 10')).toBeInTheDocument();
    expect(getDraft('tcf-ee-s11-t1').text).toBe('Salut Paul, ça va');

    await userEvent.click(screen.getByRole('button', { name: 'Envoyer pour correction' }));
    const body = calls.find((c) => c.route === 'POST /ee/submissions')?.body as Record<
      string,
      string
    >;
    expect(body.task).toBe('tcf-ee-s11-t1');
    expect(body.text).toBe('Salut Paul, ça va');
    expect(body.client_uuid).toMatch(/^[0-9a-f-]{36}$/);

    expect(
      await screen.findByText('Correction en cours', {}, { timeout: 1000 }),
    ).toBeInTheDocument();
    await waitFor(() => expect(screen.getByText('11/20')).toBeInTheDocument(), { timeout: 6000 });
    expect(polls).toBeGreaterThan(0);
    expect(screen.getByText('Bon début.')).toBeInTheDocument();
    expect(screen.getByText('il faut que tu ailles')).toBeInTheDocument();
    expect(screen.getByText('Conseil 3')).toBeInTheDocument();
    expect(getDraft('tcf-ee-s11-t1').text).toBe(''); // brouillon effacé après l'envoi
  }, 10000);

  it('insère les caractères spéciaux et bloque la saisie au-delà du maximum', async () => {
    mockApi({ ...signedIn, 'GET /ee/tasks/tcf-ee-s11-t1': () => ({ json: { task: task(1) } }) });
    renderAt('/ee/tcf-ee-s11-t1');
    const box = await screen.findByLabelText('Ton texte (3 à 10 mots)');
    expect(screen.getByRole('toolbar', { name: 'Caractères spéciaux' })).toBeInTheDocument();
    await userEvent.type(box, 'Il ');
    await userEvent.click(screen.getByRole('button', { name: 'Insérer é' }));
    await userEvent.type(box, 'tait');
    expect(box).toHaveValue('Il était');
    await userEvent.click(screen.getByRole('button', { name: 'Majuscules' }));
    expect(screen.getByRole('button', { name: 'Majuscules' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    await userEvent.click(screen.getByRole('button', { name: 'Insérer É' }));
    expect(box).toHaveValue('Il étaitÉ');
    await userEvent.clear(box);

    // Un collage trop long est coupé à la limite, puis la frappe d'un mot de plus est refusée.
    await userEvent.click(box);
    await userEvent.paste('un deux trois quatre cinq six sept huit neuf dix onze douze');
    expect(box).toHaveValue('un deux trois quatre cinq six sept huit neuf dix ');
    expect(
      screen.getByText('10 mots · objectif 3 à 10 · limite de 10 mots atteinte'),
    ).toBeInTheDocument();
    await userEvent.type(box, 'x');
    expect(box).toHaveValue('un deux trois quatre cinq six sept huit neuf dix ');
    await userEvent.type(box, '{Backspace}{Backspace}');
    expect(box).toHaveValue('un deux trois quatre cinq six sept huit neuf di');
    expect(screen.getByText('10 mots · objectif 3 à 10')).toBeInTheDocument();
  });
  it('explique un échec de correction sans perdre le texte', async () => {
    mockApi({
      ...signedIn,
      [`GET /ee/submissions/${subUuid}`]: () => ({ json: { submission: submission('failed') } }),
    });
    renderAt(`/ee/correction/${subUuid}`);
    expect(await screen.findByRole('alert')).toHaveTextContent(/ne compte pas dans ta limite/);
    expect(screen.getByRole('button', { name: 'Réessayer' })).toBeInTheDocument();
  });

  it('signale la limite du jour atteinte et garde le brouillon', async () => {
    mockApi({
      ...signedIn,
      'GET /ee/tasks/tcf-ee-s11-t1': () => ({ json: { task: task(1) } }),
      'POST /ee/submissions': () => ({ status: 429, json: { reason: 'daily_limit' } }),
    });
    renderAt('/ee/tcf-ee-s11-t1');
    await userEvent.type(await screen.findByLabelText('Ton texte (3 à 10 mots)'), 'Bonjour à toi');
    await userEvent.click(screen.getByRole('button', { name: 'Envoyer pour correction' }));
    expect(await screen.findByText(/toutes tes corrections du jour/)).toBeInTheDocument();
    expect(getDraft('tcf-ee-s11-t1').text).toBe('Bonjour à toi');
  });
});

describe('Examen blanc d’expression écrite', () => {
  it('rédige les 3 tâches au chrono et remet les textes', async () => {
    const now = new Date();
    const calls = mockApi({
      ...signedIn,
      [`POST /exams/attempts/${examUuid}/submit`]: () => ({
        json: {
          attempt: {
            uuid: examUuid,
            skill: 'ee',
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
        skill: 'ee',
        number: 1,
        duration_seconds: 3600,
        deadline_at: new Date(now.getTime() + 3600_000).toISOString(),
        server_now: now.toISOString(),
      },
      questions: [],
      tasks: [task(1), task(2), task(3)],
      texts: {},
      answers: {},
      current: 0,
      offset: 0,
    });
    renderAt(`/examen/${examUuid}`);
    expect(await screen.findByText('Consigne 1')).toBeInTheDocument();
    expect(screen.getByRole('timer')).toBeInTheDocument();
    await userEvent.type(screen.getByLabelText('Ton texte (3 à 10 mots)'), 'Texte de la tâche un');
    await userEvent.click(screen.getByRole('button', { name: 'Tâche 3' }));
    expect(screen.getByText('Pour le télétravail.')).toBeInTheDocument();
    expect(getExam(examUuid)?.texts?.['tcf-ee-s11-t1']).toBe('Texte de la tâche un');

    await userEvent.click(screen.getByRole('button', { name: 'Terminer' }));
    expect(
      screen.getByText('2 tâches sont vides et vaudront 0. Remettre quand même ?'),
    ).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Remettre ma copie' }));

    expect(await screen.findByText(/Tes 3 textes sont corrigés/)).toBeInTheDocument();
    const body = calls.find((c) => c.route === `POST /exams/attempts/${examUuid}/submit`)?.body;
    expect(body).toEqual({
      texts: [
        { task: 'tcf-ee-s11-t1', text: 'Texte de la tâche un' },
        { task: 'tcf-ee-s11-t2', text: '' },
        { task: 'tcf-ee-s11-t3', text: '' },
      ],
    });
    expect(getExam(examUuid)).toBeNull();
  });
});
