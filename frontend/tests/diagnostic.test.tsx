import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {
  reloadDiagnostic,
  resetDiagnostic,
  updateDiagnostic,
} from '../src/features/diagnostic/store';
import type { DiagnosticResult, Question } from '../src/features/diagnostic/types';
import { setLocale } from '../src/i18n';
import { mockApi, renderAt } from './render';

const profile = {
  exam: 'tcf' as const,
  exam_date: '2027-03-01',
  target_nclc: 7,
  minutes_per_day: 20 as const,
};

function question(item: string, level = 'B1'): Question {
  return {
    item,
    skill: 'ce',
    level,
    stem: `Question ${item}`,
    document: { kind: 'texte', title: null, text: 'Un document à lire.' },
    audio: null,
    choices: (['A', 'B', 'C', 'D'] as const).map((label) => ({ label, text: `Réponse ${label}` })),
  };
}

beforeEach(() => {
  localStorage.clear();
  reloadDiagnostic();
  resetDiagnostic(false);
  setLocale('fr');
});

afterEach(() => vi.unstubAllGlobals());

describe('Bienvenue', () => {
  it('propose de créer un compte et change de langue', async () => {
    renderAt('/bienvenue');
    expect(
      screen.getByRole('heading', { level: 1, name: 'Ton cap vers le NCLC 7' }),
    ).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'English' }));
    expect(screen.getByRole('button', { name: 'Create my free account' })).toBeInTheDocument();
  });
});

describe('Objectif', () => {
  it('exige une date future puis mémorise le profil', async () => {
    mockApi({
      'POST /diagnostic/step': () => ({
        json: { feedback: null, next: question('q1'), answered: 0, total: 10 },
      }),
    });
    const { router } = renderAt('/objectif');
    const next = screen.getByRole('button', { name: 'Continuer' });
    expect(next).toBeDisabled();
    expect(screen.getByRole('button', { name: /TEF Canada/ })).toBeDisabled();

    const date = new Date();
    date.setMonth(date.getMonth() + 3);
    await userEvent.type(
      screen.getByLabelText('Date de ton examen officiel'),
      date.toISOString().slice(0, 10),
    );
    await userEvent.click(screen.getByRole('button', { name: '8' }));
    await userEvent.click(next);

    expect(router.state.location.pathname).toBe('/diagnostic');
    expect(JSON.parse(localStorage.getItem('cap7.diagnostic.v1')!).profile).toMatchObject({
      target_nclc: 8,
    });
  });
});

describe('Diagnostic', () => {
  it('renvoie vers l’objectif sans profil', async () => {
    const { router } = renderAt('/diagnostic');
    await waitFor(() => expect(router.state.location.pathname).toBe('/objectif'));
  });

  it('corrige la réponse, explique, puis passe à la question suivante', async () => {
    const co = Array.from({ length: 10 }, (_, i) => ({ item: `co${i}`, choice: 'A' as const }));
    updateDiagnostic({ profile, phase: 'ce', answers: { co, ce: [] } });
    const calls = mockApi({
      'POST /diagnostic/step': (body) => {
        const answers = (body as { answers: unknown[] }).answers;
        return answers.length === 0
          ? { json: { feedback: null, next: question('q1'), answered: 0, total: 10 } }
          : {
              json: {
                feedback: {
                  item: 'q1',
                  correct: false,
                  answer: 'C',
                  explanation: 'Le texte dit C.',
                  rule: 'Lis la question.',
                },
                next: question('q2', 'A2'),
                answered: 1,
                total: 10,
              },
            };
      },
    });
    renderAt('/diagnostic');

    expect(await screen.findByText('Question q1')).toBeInTheDocument();
    expect(screen.getByText('Question 11 sur 21')).toBeInTheDocument();
    const validate = screen.getByRole('button', { name: 'Valider' });
    expect(validate).toBeDisabled();

    await userEvent.click(screen.getByRole('button', { name: /Réponse B/ }));
    await userEvent.click(validate);

    expect(
      await screen.findByText('Pas tout à fait. La bonne réponse était C.'),
    ).toBeInTheDocument();
    expect(screen.getByText('Le texte dit C.')).toBeInTheDocument();
    expect(calls.at(-1)?.body).toMatchObject({
      skill: 'ce',
      answers: [{ item: 'q1', choice: 'B' }],
    });

    await userEvent.click(screen.getByRole('button', { name: 'Continuer' }));
    expect(await screen.findByText('Question q2')).toBeInTheDocument();
  });

  it('reprend exactement là où on s’était arrêté', async () => {
    updateDiagnostic({
      profile,
      phase: 'ce',
      current: question('q7'),
      answers: { co: [], ce: [] },
    });
    const calls = mockApi({});
    renderAt('/diagnostic');
    expect(await screen.findByText('Question q7')).toBeInTheDocument();
    expect(calls).toHaveLength(0);
  });

  it('affiche une erreur réseau avec « Réessayer »', async () => {
    updateDiagnostic({ profile, phase: 'ce' });
    mockApi({ 'POST /diagnostic/step': () => ({ status: 500, json: {} }) });
    renderAt('/diagnostic');
    expect(await screen.findByRole('button', { name: 'Réessayer' })).toBeInTheDocument();
  });

  it('compte les mots de la mini-expression écrite et bloque au-delà du maximum', async () => {
    updateDiagnostic({ profile, phase: 'ee' });
    mockApi({
      'GET /diagnostic/writing': () => ({
        json: { task: 'd', prompt: 'Écrivez à un ami.', min_words: 3, max_words: 5 },
      }),
    });
    renderAt('/diagnostic');
    const box = await screen.findByLabelText('Ton texte (3 à 5 mots)');
    const submit = screen.getByRole('button', { name: 'Voir mon résultat' });
    expect(submit).toBeDisabled();
    await userEvent.type(box, "Bonjour, j'espère que tu vas bien");
    // Saisie bloquée au 6e mot : le compteur reste à 5.
    expect(box).toHaveValue("Bonjour, j'espère que tu vas ");
    expect(
      screen.getByText('5 mots · objectif 3 à 5 · limite de 5 mots atteinte'),
    ).toBeInTheDocument();
    await waitFor(() => expect(submit).toBeEnabled());
  });
});

describe('Résultat', () => {
  const result: DiagnosticResult = {
    target_nclc: 7,
    skills: {
      co: {
        score: 470,
        low: 432,
        high: 508,
        nclc: 7,
        nclc_low: 6,
        nclc_high: 8,
        answered: 10,
        correct: 7,
      },
      ce: {
        score: 380,
        low: 342,
        high: 418,
        nclc: 5,
        nclc_low: 4,
        nclc_high: 6,
        answered: 10,
        correct: 4,
      },
      ee: { status: 'pending', words: 95 },
    },
    plan: {
      exam_date: '2027-03-01',
      days_left: 80,
      weeks: 12,
      realistic: false,
      suggested_target: 6,
      priorities: ['ce', 'ee', 'co'],
      schedule: [
        {
          week: 1,
          starts_on: '2026-12-14',
          phase: 'foundations',
          focus: ['ce', 'ee'],
          daily_minutes: 20,
          mock_exams: [],
        },
        {
          week: 2,
          starts_on: '2026-12-21',
          phase: 'final',
          focus: ['ce', 'ee'],
          daily_minutes: 20,
          mock_exams: [{ skill: 'ce', session: 1, due_on: '2027-02-25' }],
        },
      ],
    },
  };

  it('montre le NCLC estimé, l’écart et la feuille de route', async () => {
    updateDiagnostic({ profile, phase: 'done', result });
    renderAt('/diagnostic/resultat');

    expect(await screen.findByText('Il te manque 2 niveaux pour le NCLC 7.')).toBeInTheDocument();
    expect(screen.getByText('Objectif atteint, à confirmer en examen blanc.')).toBeInTheDocument();
    expect(screen.getByText(/95 mots écrits/)).toBeInTheDocument();
    expect(screen.getByRole('note')).toHaveTextContent('Vise d’abord le NCLC 6'.replace('’', "'"));
    expect(screen.getByText('Cette semaine : CE + EE, 20 minutes par jour.')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Créer mon compte' })).toBeInTheDocument();
  });

  it('enregistre sur le compte un test fait après l’inscription', async () => {
    updateDiagnostic({
      profile,
      phase: 'done',
      result,
      answers: { co: [{ item: 'q1', choice: 'A' }], ce: [] },
    });
    const me = {
      id: 1,
      first_name: 'Awa',
      email: 'awa@example.com',
      locale: 'fr',
      target_exam: 'tcf',
      target_nclc: 7,
      exam_date: '2027-03-01',
      minutes_per_day: 20,
      study_time: '19:00',
      settings: { sounds: true, haptics: true, email_daily: true, email_reminders: true },
    };
    const calls = mockApi({
      'GET /me': () => ({ json: { user: { ...me, exam_date: null } } }),
      'POST /me/diagnostic': () => ({ json: { user: me } }),
      'GET /home': () => ({ status: 500, json: {} }),
    });
    const { router } = renderAt('/diagnostic/resultat');

    await userEvent.click(
      await screen.findByRole('button', { name: 'Enregistrer et voir mon accueil' }),
    );
    await waitFor(() => expect(router.state.location.pathname).toBe('/accueil'));
    const save = calls.find((c) => c.route === 'POST /me/diagnostic');
    expect(save?.body).toMatchObject({ profile, diagnostic: { writing: null } });
  });
});
