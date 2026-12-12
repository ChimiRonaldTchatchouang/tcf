import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { reloadDiagnostic, resetDiagnostic } from '../src/features/diagnostic/store';
import { getSession, resetPractice, syncPractice } from '../src/features/practice/store';
import type { PracticeQuestion } from '../src/features/practice/types';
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

function q(n: number, level = 'B1'): PracticeQuestion {
  return {
    item: `ce-${n}`,
    skill: 'ce',
    level,
    stem: `Question ${n}`,
    document: { kind: 'texte', title: null, text: 'Un document.' },
    audio: null,
    choices: (['A', 'B', 'C', 'D'] as const).map((label) => ({
      label,
      text: `Réponse ${n}${label}`,
    })),
    answer: 'A',
    explanation: `Explication ${n}`,
    rule: null,
  };
}

const session = {
  uuid: '11111111-1111-4111-8111-111111111111',
  skill: 'ce',
  kind: 'plan',
  total: 2,
};
const overview = {
  today_skill: 'ce',
  skills: [
    { skill: 'co', answered: 0, accuracy: null, due: 0 },
    { skill: 'ce', answered: 24, accuracy: 62, due: 3 },
  ],
  reviews_due: 3,
  streak_days: 2,
};

beforeEach(() => {
  localStorage.clear();
  reloadDiagnostic();
  resetDiagnostic(false);
  resetPractice();
  setLocale('fr');
});

afterEach(() => vi.unstubAllGlobals());

describe('Entraînement', () => {
  it('montre la séance du jour, les épreuves et les révisions', async () => {
    mockApi({ ...signedIn, 'GET /practice': () => ({ json: overview }) });
    renderAt('/entrainement');
    expect(
      await screen.findByRole('button', { name: /Commencer la séance du jour/ }),
    ).toBeEnabled();
    expect(screen.getByText('24 questions faites · 62 % de réussite récente')).toBeInTheDocument();
    expect(screen.getByText('Pas encore commencé.')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Revoir 3 questions de CE/ })).toBeInTheDocument();
  });

  it('propose de réessayer si le serveur ne répond pas', async () => {
    mockApi({ ...signedIn, 'GET /practice': () => ({ status: 500, json: {} }) });
    renderAt('/entrainement');
    expect(await screen.findByRole('button', { name: /Réessayer/ })).toBeInTheDocument();
  });

  it('joue une séance avec feedback, puis affiche le bilan et envoie les réponses', async () => {
    const calls = mockApi({
      ...signedIn,
      'GET /practice': () => ({ json: overview }),
      'POST /practice/sessions': () => ({
        status: 201,
        json: { session, questions: [q(1), q(2, 'B2')] },
      }),
      'POST /answers/batch': () => ({ json: { accepted: 1, duplicates: 0, unknown: 0 } }),
      [`POST /practice/sessions/${session.uuid}/finish`]: () => ({ json: { session } }),
    });
    renderAt('/entrainement');
    await userEvent.click(
      await screen.findByRole('button', { name: /Commencer la séance du jour/ }),
    );

    expect(await screen.findByText('Question 1')).toBeInTheDocument();
    expect(screen.getByText('Question 1 sur 2')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: /Réponse 1A/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Valider' }));
    expect(await screen.findByText('Explication 1')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Continuer' }));

    await userEvent.click(await screen.findByRole('button', { name: /Réponse 2C/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Valider' }));
    await userEvent.click(await screen.findByRole('button', { name: 'Voir mon bilan' }));

    expect(await screen.findByText('1 bonne réponse sur 2')).toBeInTheDocument();
    expect(screen.getByText(/1 erreur à revoir/)).toBeInTheDocument();
    expect(screen.getByText('Réponse 2C')).toBeInTheDocument();
    await waitFor(() =>
      expect(calls.some((c) => c.route === `POST /practice/sessions/${session.uuid}/finish`)).toBe(
        true,
      ),
    );
    const sent = calls.filter((c) => c.route === 'POST /answers/batch').at(-1)?.body as {
      answers: Array<{ item: string; choice: string }>;
    };
    expect(sent.answers.map((a) => [a.item, a.choice])).toEqual([
      ['ce-1', 'A'],
      ['ce-2', 'C'],
    ]);
    expect(getSession(session.uuid)?.synced).toBe(true);
  });

  it('termine une séance hors ligne et l’envoie au retour du réseau', async () => {
    const calls = mockApi({
      ...signedIn,
      'GET /practice': () => ({ json: overview }),
      'POST /practice/sessions': () => ({ status: 201, json: { session, questions: [q(1)] } }),
      [`POST /practice/sessions/${session.uuid}/finish`]: () => ({ json: { session } }),
      'POST /answers/batch': () => ({ json: { accepted: 1, duplicates: 0, unknown: 0 } }),
    });
    renderAt('/entrainement');
    await userEvent.click(
      await screen.findByRole('button', { name: /Commencer la séance du jour/ }),
    );
    await screen.findByText('Question 1');

    // Mode avion : plus de réseau à partir d'ici.
    vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);
    window.dispatchEvent(new Event('offline'));
    await userEvent.click(screen.getByRole('button', { name: /Réponse 1A/ }));
    await userEvent.click(screen.getByRole('button', { name: 'Valider' }));
    await userEvent.click(await screen.findByRole('button', { name: 'Voir mon bilan' }));
    expect(await screen.findByText('1 bonne réponse sur 1')).toBeInTheDocument();
    expect(screen.getByText(/Séance gardée sur ton téléphone/)).toBeInTheDocument();
    expect(calls.some((c) => c.route === 'POST /answers/batch')).toBe(false);

    vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(true);
    await syncPractice();
    expect(calls.filter((c) => c.route === 'POST /answers/batch')).toHaveLength(1);
    expect(getSession(session.uuid)?.synced).toBe(true);
  });
});
