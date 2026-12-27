import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import {
  reloadDiagnostic,
  resetDiagnostic,
  updateDiagnostic,
} from '../src/features/diagnostic/store';
import { setLocale } from '../src/i18n';
import { mockApi, renderAt } from './render';

const profile = {
  exam: 'tcf' as const,
  exam_date: '2027-03-01',
  target_nclc: 7,
  minutes_per_day: 20 as const,
};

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
  settings: { sounds: true, haptics: true, email_daily: true, email_reminders: true },
};

const home = {
  first_name: 'Awa',
  target_nclc: 7,
  exam_date: '2027-03-01',
  days_left: 80,
  today: {
    focus: ['ce', 'ee'],
    minutes: 20,
    phase: 'foundations',
    week: 1,
    available: true,
    done: false,
  },
  skills: { co: { nclc: 6 }, ce: { nclc: 5 }, ee: null },
  ee_pending: true,
  streak_days: 0,
  next_mock_exam: null,
  plan: { weeks: 11, realistic: true, suggested_target: null },
  pass: { status: 'none', ends_at: null },
};

const anonymous = { 'GET /me': () => ({ status: 401, json: { message: 'Unauthenticated.' } }) };
const signedIn = { 'GET /me': () => ({ json: { user } }) };

beforeEach(() => {
  localStorage.clear();
  reloadDiagnostic();
  resetDiagnostic(false);
  setLocale('fr');
});

afterEach(() => vi.unstubAllGlobals());

describe('Compte', () => {
  it('crée le compte avec un seul formulaire puis le code reçu, sans test préalable', async () => {
    const calls = mockApi({
      ...anonymous,
      'POST /auth/otp': () => ({
        status: 202,
        json: { email: 'awa@example.com', exists: false, resend_after: 60, debug_code: '123456' },
      }),
      'POST /auth/register': () => ({ status: 201, json: { user: { ...user, exam_date: null } } }),
      'GET /home': () => ({
        json: {
          ...home,
          exam_date: null,
          days_left: null,
          skills: { co: null, ce: null, ee: null },
          ee_pending: false,
          plan: null,
        },
      }),
    });
    renderAt('/compte');

    expect(await screen.findByRole('heading', { name: 'Crée ton compte' })).toBeInTheDocument();
    const send = screen.getByRole('button', { name: 'Recevoir mon code' });
    await userEvent.type(screen.getByLabelText('Ton prénom'), 'Awa');
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), ' awa@example.com ');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'court');
    expect(send).toBeDisabled(); // 8 caractères au moins
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse');
    await userEvent.click(send);

    expect(await screen.findByText(/Code envoyé à awa@example.com/)).toBeInTheDocument();
    expect(screen.getByText('123456')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: /Renvoyer dans \d+ s/ })).toBeDisabled();

    await userEvent.type(screen.getByLabelText('Code à 6 chiffres'), '123456');
    await userEvent.click(screen.getByRole('button', { name: 'Créer mon compte' }));

    expect(await screen.findByRole('heading', { name: 'Bonjour Awa' })).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Fais ton test de niveau' })).toBeInTheDocument();
    const otp = calls.find((c) => c.route === 'POST /auth/otp');
    expect(otp?.body).toEqual({ email: 'awa@example.com' });
    const register = calls.find((c) => c.route === 'POST /auth/register');
    expect(register?.body).toMatchObject({
      code: '123456',
      first_name: 'Awa',
      password: 'courtmotdepasse',
      profile: null,
      diagnostic: null,
    });
  });

  it('rattache un diagnostic fait avant l’inscription', async () => {
    updateDiagnostic({ profile, answers: { co: [{ item: 'q1', choice: 'A' }], ce: [] } });
    const calls = mockApi({
      ...anonymous,
      'POST /auth/otp': () => ({
        status: 202,
        json: { email: 'awa@example.com', exists: false, resend_after: 60, debug_code: '123456' },
      }),
      'POST /auth/register': () => ({ status: 201, json: { user } }),
      'GET /home': () => ({ json: home }),
    });
    renderAt('/compte');
    await userEvent.type(await screen.findByLabelText('Ton prénom'), 'Awa');
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), 'awa@example.com');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse');
    await userEvent.click(screen.getByRole('button', { name: 'Recevoir mon code' }));
    await userEvent.type(await screen.findByLabelText('Code à 6 chiffres'), '123456');
    await userEvent.click(screen.getByRole('button', { name: 'Créer mon compte' }));
    await screen.findByRole('heading', { name: 'Bonjour Awa' });
    expect(screen.queryByRole('heading', { name: 'Fais ton test de niveau' })).toBeNull();
    const register = calls.find((c) => c.route === 'POST /auth/register');
    expect(register?.body).toMatchObject({ profile, diagnostic: { writing: null } });
  });

  it('affiche l’erreur de validation de l’adresse', async () => {
    mockApi({
      ...anonymous,
      'POST /auth/otp': () => ({
        status: 422,
        json: { message: 'invalid', errors: { email: ['Cette adresse n’est pas valide.'] } },
      }),
    });
    renderAt('/compte');
    await userEvent.type(await screen.findByLabelText('Ton prénom'), 'Awa');
    await userEvent.type(screen.getByLabelText('Adresse e-mail'), 'awa@');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse');
    await userEvent.click(screen.getByRole('button', { name: 'Recevoir mon code' }));
    expect(await screen.findByText('Cette adresse n’est pas valide.')).toBeInTheDocument();
  });

  it('affiche le panneau de marque à côté du formulaire de connexion', async () => {
    mockApi(anonymous);
    renderAt('/compte?mode=login');
    expect(
      await screen.findByRole('heading', { name: 'Content de te revoir' }),
    ).toBeInTheDocument();
    const aside = screen.getByRole('complementary', {
      name: 'Trust Learning, préparation au TCF Canada',
    });
    expect(aside).toHaveTextContent('20 examens blancs par épreuve');
    expect(screen.getByAltText('Deux jeunes adultes souriants.')).toBeInTheDocument();
  });

  it('affiche ou masque le mot de passe et propose l’autre formulaire en bas', async () => {
    mockApi(anonymous);
    renderAt('/compte?mode=login');
    const input = await screen.findByLabelText('Mot de passe');
    expect(input).toHaveAttribute('type', 'password');
    await userEvent.click(screen.getByRole('button', { name: 'Afficher le mot de passe' }));
    expect(input).toHaveAttribute('type', 'text');
    expect(screen.getByRole('button', { name: 'Masquer le mot de passe' })).toHaveAttribute(
      'aria-pressed',
      'true',
    );
    expect(screen.getByText('Pas encore de compte ?')).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Créer un compte' })).toBeInTheDocument();
  });

  it('connecte un compte existant', async () => {
    const calls = mockApi({
      ...anonymous,
      'POST /auth/login': () => ({ json: { user } }),
      'GET /home': () => ({ json: home }),
    });
    renderAt('/compte?mode=login');
    await userEvent.type(await screen.findByLabelText('Adresse e-mail'), 'awa@example.com');
    await userEvent.type(screen.getByLabelText('Mot de passe'), 'motdepasse');
    await userEvent.click(screen.getByRole('button', { name: 'Me connecter' }));
    expect(await screen.findByRole('heading', { name: 'Bonjour Awa' })).toBeInTheDocument();
    expect(calls.find((c) => c.route === 'POST /auth/login')?.body).toEqual({
      email: 'awa@example.com',
      password: 'motdepasse',
    });
  });
});

describe('Accueil', () => {
  it('renvoie vers la bienvenue sans compte', async () => {
    mockApi(anonymous);
    renderAt('/accueil');
    expect(
      await screen.findByRole('heading', { name: 'Ton cap vers le NCLC 7' }),
    ).toBeInTheDocument();
  });

  it('montre les squelettes puis le plan du jour', async () => {
    mockApi({ ...signedIn, 'GET /home': () => ({ json: home }) });
    renderAt('/accueil');
    expect(await screen.findByRole('heading', { name: 'Bonjour Awa' })).toBeInTheDocument();
    expect(screen.getByText('80 jours avant ton examen')).toBeInTheDocument();
    expect(screen.getByText('Ton texte du diagnostic attend sa correction.')).toBeInTheDocument();
    expect(
      screen.getByText('Examens blancs verrouillés : débloque l’accès complet'.replace('’', "'")),
    ).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Commencer ma séance' })).toBeEnabled();
    expect(screen.getByRole('navigation')).toBeInTheDocument();
  });

  it('propose de réessayer en cas d’erreur réseau', async () => {
    mockApi({ ...signedIn, 'GET /home': () => ({ status: 500, json: {} }) });
    renderAt('/accueil');
    expect(await screen.findByRole('button', { name: /Réessayer/ })).toBeInTheDocument();
  });

  it('dirige la racine vers l’accueil quand le compte est connecté', async () => {
    mockApi({ ...signedIn, 'GET /home': () => ({ json: home }) });
    renderAt('/');
    expect(await screen.findByRole('heading', { name: 'Bonjour Awa' })).toBeInTheDocument();
  });
});

describe('Profil', () => {
  it('change l’objectif et se déconnecte', async () => {
    const calls = mockApi({
      ...signedIn,
      'PATCH /me': (body) => ({ json: { user: { ...user, ...(body as object) } } }),
      'POST /auth/logout': () => ({ status: 204, json: null }),
    });
    renderAt('/profil');
    expect(await screen.findByRole('heading', { name: 'Awa' })).toBeInTheDocument();

    await userEvent.click(screen.getByRole('button', { name: '8' }));
    await waitFor(() =>
      expect(calls.find((c) => c.route === 'PATCH /me')?.body).toEqual({ target_nclc: 8 }),
    );

    await userEvent.click(screen.getByRole('button', { name: /Me déconnecter/ }));
    expect(
      await screen.findByRole('heading', { name: 'Ton cap vers le NCLC 7' }),
    ).toBeInTheDocument();
  });

  it('se déconnecte même si la session a déjà expiré côté serveur', async () => {
    let tries = 0;
    const calls = mockApi({
      ...signedIn,
      'POST /auth/logout': () => {
        tries += 1;
        return { status: 419, json: { message: 'CSRF token mismatch.' } };
      },
    });
    renderAt('/profil');
    await userEvent.click(await screen.findByRole('button', { name: /Me déconnecter/ }));
    expect(
      await screen.findByRole('heading', { name: 'Ton cap vers le NCLC 7' }),
    ).toBeInTheDocument();
    // Un nouveau jeton CSRF puis un second essai, avant de sortir quand même de l'app.
    expect(tries).toBe(2);
    expect(calls.filter((c) => c.route === 'GET /me')).toHaveLength(1);
  });

  it('propose l’agenda et règle les e-mails', async () => {
    const calls = mockApi({
      ...signedIn,
      'GET /study-plan': () => ({
        json: {
          calendar: {
            google_daily: 'https://calendar.google.com/calendar/render?action=TEMPLATE',
            google_exam: null,
          },
        },
      }),
      'PATCH /me': () => ({ json: { user } }),
    });
    renderAt('/profil');
    const google = await screen.findByRole('link', { name: /Ajouter à Google Agenda/ });
    expect(google).toHaveAttribute('href', expect.stringContaining('calendar.google.com'));
    expect(screen.getByRole('link', { name: /Télécharger le programme/ })).toHaveAttribute(
      'href',
      '/api/v1/study-plan/calendar.ics',
    );
    await userEvent.click(screen.getByRole('switch', { name: 'Relances si je décroche' }));
    await waitFor(() =>
      expect(calls.find((c) => c.route === 'PATCH /me')?.body).toEqual({
        settings: { email_reminders: false },
      }),
    );
  });

  it('demande confirmation avant de supprimer le compte', async () => {
    mockApi(signedIn);
    renderAt('/profil');
    await userEvent.click(await screen.findByRole('button', { name: /Supprimer mon compte/ }));
    expect(
      screen.getByText(
        'Ton compte et ta progression seront effacés. C’est définitif.'.replace('’', "'"),
      ),
    ).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Supprimer définitivement' })).toBeInTheDocument();
  });
});
