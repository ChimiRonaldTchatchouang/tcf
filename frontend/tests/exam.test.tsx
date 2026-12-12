import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { reloadDiagnostic, resetDiagnostic } from '../src/features/diagnostic/store';
import type { Question } from '../src/features/diagnostic/types';
import { clearExam, getExam, saveExam, secondsLeft } from '../src/features/exam/store';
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
const uuid = '22222222-2222-4222-8222-222222222222';

function q(n: number): Question {
  return {
    item: `tcf-ce-s02-q${n}`,
    skill: 'ce',
    level: 'B1',
    stem: `Question ${n}`,
    document: { kind: 'texte', title: null, text: `Document ${n}` },
    audio: null,
    choices: (['A', 'B', 'C', 'D'] as const).map((label) => ({
      label,
      text: `Réponse ${n}${label}`,
    })),
  };
}

function attempt(deadlineInSeconds: number) {
  const now = new Date();
  return {
    uuid,
    skill: 'ce' as const,
    number: 2,
    duration_seconds: 3600,
    deadline_at: new Date(now.getTime() + deadlineInSeconds * 1000).toISOString(),
    server_now: now.toISOString(),
  };
}

const result = {
  attempt: {
    uuid,
    skill: 'ce',
    number: 2,
    score: 411,
    nclc: 6,
    correct: 1,
    total: 2,
    by_level: { B1: { total: 2, correct: 1 } },
    late: false,
    submitted_at: '2026-12-12T10:00:00Z',
    target_nclc: 7,
  },
  review: [
    {
      item: 'tcf-ce-s02-q1',
      position: 1,
      level: 'B1',
      stem: 'Question 1',
      choice: 'A',
      answer: 'A',
      choices: q(1).choices,
      transcript: null,
      explanation: 'Car 1',
    },
    {
      item: 'tcf-ce-s02-q2',
      position: 2,
      level: 'B1',
      stem: 'Question 2',
      choice: null,
      answer: 'B',
      choices: q(2).choices,
      transcript: null,
      explanation: 'Car 2',
    },
  ],
};

beforeEach(() => {
  localStorage.clear();
  reloadDiagnostic();
  resetDiagnostic(false);
  clearExam();
  setLocale('fr');
});

afterEach(() => vi.unstubAllGlobals());

describe('Examens blancs', () => {
  it('liste les sessions avec le meilleur score et l’examen prévu', async () => {
    mockApi({
      ...signedIn,
      'GET /exams': () => ({
        json: {
          sessions: [
            {
              id: 'tcf-ce-s01',
              skill: 'ce',
              number: 1,
              duration_seconds: 3600,
              best: { score: 452, nclc: 6, uuid },
              in_progress: null,
              planned_on: null,
            },
            {
              id: 'tcf-ce-s02',
              skill: 'ce',
              number: 2,
              duration_seconds: 3600,
              best: null,
              in_progress: null,
              planned_on: null,
            },
          ],
          next: { skill: 'ce', session: 2, due_on: '2027-01-10' },
        },
      }),
    });
    renderAt('/examens');
    expect(await screen.findByText('Meilleur score 452 · NCLC 6')).toBeInTheDocument();
    expect(
      screen.getByText(/Prochain examen blanc prévu : Compréhension écrite, session 2/),
    ).toBeInTheDocument();
    expect(screen.getByText('60 minutes')).toBeInTheDocument();
  });

  it('passe un examen sans correction, puis remet la copie et affiche le résultat', async () => {
    const calls = mockApi({
      ...signedIn,
      'POST /exams/tcf-ce-s02/start': () => ({
        status: 201,
        json: { attempt: attempt(3600), questions: [q(1), q(2)] },
      }),
      [`POST /exams/attempts/${uuid}/submit`]: () => ({ json: result }),
    });
    renderAt('/examens/tcf-ce-s02/consignes');
    expect(await screen.findByText(/Pas de pause/)).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: "Commencer l'examen" }));

    expect(await screen.findByText('Document 1')).toBeInTheDocument();
    expect(screen.getByRole('timer')).toHaveTextContent(/59:5\d|60:00/);
    await userEvent.click(screen.getByRole('button', { name: /Réponse 1A/ }));
    expect(screen.queryByText('Juste')).not.toBeInTheDocument(); // aucun feedback pendant l'examen
    await userEvent.click(screen.getByRole('button', { name: /Question suivante/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Question 1' })); // retour possible en CE
    expect(screen.getByRole('button', { name: /Réponse 1A/ })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    await userEvent.click(screen.getByRole('button', { name: 'Question 2' }));
    await userEvent.click(screen.getByRole('button', { name: 'Terminer' }));
    expect(
      screen.getByText('Il te reste 1 question sans réponse. Remettre quand même ?'),
    ).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Remettre ma copie' }));

    expect(await screen.findByText('411 / 699')).toBeInTheDocument();
    expect(screen.getByText(/Il te manque 1 niveau pour le NCLC 7/)).toBeInTheDocument();
    const body = calls.find((c) => c.route === `POST /exams/attempts/${uuid}/submit`)?.body;
    expect(body).toEqual({
      answers: [
        { item: 'tcf-ce-s02-q1', choice: 'A' },
        { item: 'tcf-ce-s02-q2', choice: null },
      ],
    });
    expect(getExam(uuid)).toBeNull();
  });

  it('remet la copie tout seul quand le chrono atteint zéro', async () => {
    const calls = mockApi({
      ...signedIn,
      [`POST /exams/attempts/${uuid}/submit`]: () => ({ json: result }),
    });
    saveExam({ attempt: attempt(-1), questions: [q(1), q(2)], answers: {}, current: 0, offset: 0 });
    renderAt(`/examen/${uuid}`);
    await waitFor(
      () => expect(calls.some((c) => c.route === `POST /exams/attempts/${uuid}/submit`)).toBe(true),
      {
        timeout: 3000,
      },
    );
    expect(await screen.findByText('411 / 699')).toBeInTheDocument();
  });

  it('compte le temps avec l’horloge du serveur', () => {
    const exam = { attempt: attempt(600), questions: [], answers: {}, current: 0, offset: 0 };
    expect(secondsLeft(exam)).toBeGreaterThanOrEqual(599);
    // Téléphone en avance de 2 minutes sur le serveur : il reste bien 10 minutes.
    expect(secondsLeft({ ...exam, offset: -120_000 }, Date.now() + 120_000)).toBeGreaterThanOrEqual(
      599,
    );
  });
});
