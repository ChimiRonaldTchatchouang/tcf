import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { setLocale } from '../src/i18n';
import { mockApi, renderAt } from './render';

const verified = {
  admin: true,
  verified: true,
  first_name: 'Chimi',
  email: 'chef@example.com',
  verify_ttl_minutes: 240,
};

const windows = { today: 1, week: 3, month: 9 };
const skill = {
  week: { count: 120, success_rate: 0.62, avg_score_20: null },
  learners: 10,
  at_target: 4,
  distribution: { '3': 0, '4': 1, '5': 2, '6': 3, '7': 3, '8': 1, '9': 0, '10': 0 },
};
const overview = {
  kpis: {
    users: { total: 48, ...windows },
    active: windows,
    practice: windows,
    exams: windows,
    ee: windows,
    eo: windows,
  },
  series: Array.from({ length: 30 }, (_, i) => ({
    date: `2026-11-${String(i + 1).padStart(2, '0')}`,
    signups: i % 3,
    active: 5 + (i % 4),
  })),
  skills: { co: skill, ce: skill, ee: skill, eo: skill },
  progression: {
    co: { learners: 3, avg_gain: 1.2 },
    ce: { learners: 0, avg_gain: null },
    ee: { learners: 0, avg_gain: null },
    eo: { learners: 0, avg_gain: null },
  },
  alerts: {
    failed_jobs: 2,
    corrections_failed: 0,
    corrections_stuck: 0,
    cron_stale: false,
    ai_key_missing: true,
  },
};

const userRow = {
  id: 7,
  first_name: 'Awa',
  email: 'awa@example.com',
  role: 'learner',
  status: 'suspended',
  target_exam: 'tcf',
  target_nclc: 7,
  exam_date: '2027-03-01',
  created_at: '2026-12-01T10:00:00Z',
  last_active_at: null,
  nclc: { ce: 6 },
  access: { status: 'none', ends_at: null, since: null },
};

const userDetail = {
  user: {
    ...userRow,
    status: 'active',
    locale: 'fr',
    timezone: 'Africa/Douala',
    minutes_per_day: 20,
    study_time: '19:00',
    suspended_at: null,
    settings: { email_daily: true, email_reminders: false },
  },
  estimates: [],
  plan: null,
  totals: { answers: 0, success_rate: null, practice_sessions: 0, exams: 0, ee: 0, eo: 0 },
  practice: [],
  exams: [],
  writing: [],
  speaking: [],
  passes: [],
};

const paymentRequest = {
  id: 3,
  kind: 'payment',
  status: 'new',
  name: 'Awa Ndiaye',
  email: 'awa@example.com',
  phone: null,
  payer_phone: '690000000',
  transaction_ref: 'PP261213',
  amount_xaf: 3000,
  message: null,
  has_proof: false,
  created_at: '2026-12-13T08:00:00Z',
  handled_at: null,
  user: { id: 7, first_name: 'Awa', email: 'awa@example.com', access: userRow.access },
};

beforeEach(() => setLocale('fr'));
afterEach(() => vi.unstubAllGlobals());

describe('Espace admin', () => {
  it('demande la connexion à un visiteur', async () => {
    mockApi({
      'GET /admin/session': () => ({ status: 401, json: { message: 'Unauthenticated.' } }),
    });
    renderAt('/admin');
    expect(await screen.findByRole('heading', { name: 'Connecte-toi' })).toBeInTheDocument();
    expect(screen.getByLabelText('Mot de passe')).toBeInTheDocument();
  });

  it('refuse un compte candidat', async () => {
    mockApi({
      'GET /admin/session': () => ({ json: { ...verified, admin: false, verified: false } }),
    });
    renderAt('/admin');
    expect(
      await screen.findByRole('heading', { name: "Ce compte n'est pas administrateur" }),
    ).toBeInTheDocument();
  });

  it('envoie le code puis ouvre l’espace admin', async () => {
    let session = { ...verified, verified: false };
    const calls = mockApi({
      'GET /admin/session': () => ({ json: session }),
      'POST /admin/auth/code': () => ({
        status: 202,
        json: { sent_to: 'chef@example.com', debug_code: '123456' },
      }),
      'POST /admin/auth/verify': () => {
        session = verified;
        return { json: { verified: true } };
      },
      'GET /admin/overview': () => ({ json: overview }),
    });
    renderAt('/admin');
    await userEvent.click(await screen.findByRole('button', { name: 'Recevoir le code' }));
    expect(await screen.findByText(/Code de test/)).toHaveTextContent('123456');
    await userEvent.type(screen.getByLabelText('Code à 6 chiffres'), '123456');
    await userEvent.click(screen.getByRole('button', { name: "Ouvrir l'espace admin" }));
    expect(await screen.findByRole('heading', { name: 'Bonjour, Chimi' })).toBeInTheDocument();
    expect(calls.find((c) => c.route === 'POST /admin/auth/verify')?.body).toEqual({
      code: '123456',
    });
  });

  it('affiche la vue d’ensemble avec ses alertes', async () => {
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/overview': () => ({ json: overview }),
    });
    renderAt('/admin');
    expect(await screen.findByRole('heading', { name: "Vue d'ensemble" })).toBeInTheDocument();
    expect(screen.getByText('Tâches échouées')).toBeInTheDocument();
    expect(screen.getByText('Clé IA absente : corrections indisponibles')).toBeInTheDocument();
    expect(screen.getAllByText('NCLC 7 atteint : 4 / 10')).toHaveLength(4);
    expect(screen.getByRole('img', { name: 'Candidats actifs par jour' })).toBeInTheDocument();
    await userEvent.click(screen.getByRole('radio', { name: 'Inscriptions' }));
    expect(screen.getByRole('img', { name: 'Inscriptions par jour' })).toBeInTheDocument();
  });

  it('affiche l’état d’erreur et réessaie', async () => {
    let fail = true;
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/overview': () => (fail ? { status: 500, json: {} } : { json: overview }),
    });
    renderAt('/admin');
    const retry = await screen.findByRole('button', { name: 'Réessayer' });
    fail = false;
    await userEvent.click(retry);
    expect(await screen.findByRole('heading', { name: 'Bonjour, Chimi' })).toBeInTheDocument();
  });

  it('liste les candidats et gère la liste vide', async () => {
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/users?sort=recent&page=1': () => ({
        json: { data: [userRow], meta: { page: 1, pages: 1, total: 1 } },
      }),
      'GET /admin/users?q=zzz&sort=recent&page=1': () => ({
        json: { data: [], meta: { page: 1, pages: 1, total: 0 } },
      }),
    });
    const { router } = renderAt('/admin/candidats');
    expect((await screen.findAllByText('awa@example.com')).length).toBeGreaterThan(0);
    expect(screen.getAllByText('Suspendu').length).toBeGreaterThan(0);
    await router.navigate('/admin/candidats?q=zzz');
    expect(await screen.findByText('Aucun résultat avec ces filtres.')).toBeInTheDocument();
  });

  it('suspend un candidat après confirmation', async () => {
    const detail = {
      user: {
        ...userRow,
        status: 'active',
        locale: 'fr',
        timezone: 'Africa/Douala',
        minutes_per_day: 20,
        study_time: '19:00',
        suspended_at: null,
        settings: { email_daily: true, email_reminders: false },
      },
      estimates: [
        { skill: 'ce', source: 'diagnostic', nclc: 6, score: 400, at: '2026-12-01T10:00:00Z' },
      ],
      plan: null,
      totals: { answers: 10, success_rate: 0.5, practice_sessions: 1, exams: 0, ee: 0, eo: 0 },
      practice: [],
      exams: [],
      writing: [],
      speaking: [],
      passes: [],
    };
    const calls = mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/users/7': () => ({ json: detail }),
      'POST /admin/users/7/suspend': () => ({
        json: { user: { ...userRow, status: 'suspended' } },
      }),
    });
    renderAt('/admin/candidats/7');
    expect(await screen.findByRole('heading', { name: 'Awa', level: 1 })).toBeInTheDocument();
    expect(screen.getByText("Aucun examen blanc pour l'instant.")).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Suspendre' }));
    await userEvent.type(screen.getByLabelText(/Motif/), 'test');
    const dialog = screen.getByRole('dialog');
    await userEvent.click(within(dialog).getByRole('button', { name: 'Suspendre' }));
    await waitFor(() =>
      expect(calls.find((c) => c.route === 'POST /admin/users/7/suspend')?.body).toEqual({
        reason: 'test',
      }),
    );
  });

  it('bloque la relance des corrections sans clé IA', async () => {
    const ai = {
      provider: {
        driver: 'claude',
        key_configured: false,
        model: 'claude-opus-5-5',
        last_success_at: null,
        daily_limit_ee: 10,
        daily_limit_eo: 10,
      },
      queues: {
        ee: { pending: 0, queued: 0, grading: 0, done: 0, failed: 3 },
        eo: { pending: 0, queued: 0, grading: 0, done: 0, failed: 0 },
      },
      failed_reasons: { unavailable: 3 },
      cost: {
        month_usd: 0,
        month_xaf: 0,
        today_usd: 0,
        copies_month: 0,
        avg_per_copy_usd: null,
        usd_to_xaf: 600,
        series: overview.series.map((s) => ({
          date: s.date,
          copies: 0,
          input_tokens: 0,
          output_tokens: 0,
          usd: 0,
        })),
      },
      transcription: { avg_confidence: null, near_empty: 0, total: 0 },
    };
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/ai': () => ({ json: ai }),
      'GET /admin/ai/submissions?kind=ee&status=failed&page=1': () => ({
        json: { data: [], meta: { page: 1, pages: 1, total: 0 } },
      }),
    });
    renderAt('/admin/ia');
    expect(await screen.findByText(/Clé absente/)).toBeInTheDocument();
    expect(
      screen.getByRole('button', { name: /Relancer toutes les copies en échec/ }),
    ).toBeDisabled();
  });

  it('active l’accès complet d’un candidat depuis sa fiche', async () => {
    const calls = mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/users/7': () => ({ json: userDetail }),
      'POST /admin/users/7/access': () => ({
        status: 201,
        json: { access: { status: 'active', ends_at: '2027-01-12T10:00:00Z', since: null } },
      }),
    });
    renderAt('/admin/candidats/7');
    expect(await screen.findByText('Non activé')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Activer 1 mois' }));
    const dialog = screen.getByRole('dialog');
    await userEvent.click(within(dialog).getByRole('button', { name: 'Activer 1 mois' }));
    await waitFor(() =>
      expect(calls.some((c) => c.route === 'POST /admin/users/7/access')).toBe(true),
    );
  });

  it('liste les demandes, active l’accès depuis une preuve et gère la liste vide', async () => {
    let pending = true;
    const calls = mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/requests?status=new&page=1': () => ({
        json: {
          data: pending ? [paymentRequest] : [],
          meta: { page: 1, pages: 1, total: pending ? 1 : 0 },
          counts: pending ? { payment: 1 } : {},
        },
      }),
      'POST /admin/requests/3/approve': () => {
        pending = false;
        return { json: { request: { ...paymentRequest, status: 'done' } } };
      },
    });
    renderAt('/admin/demandes');
    expect(await screen.findByRole('heading', { name: 'Awa Ndiaye' })).toBeInTheDocument();
    expect(screen.getByText('PP261213')).toBeInTheDocument();
    await userEvent.click(
      screen.getByRole('button', { name: 'Activer l’accès'.replace('’', "'") }),
    );
    await userEvent.click(
      within(screen.getByRole('dialog')).getByRole('button', { name: "Activer l'accès" }),
    );
    expect(
      await screen.findByText('Aucune demande à traiter. Tout est à jour.'),
    ).toBeInTheDocument();
    expect(calls.some((c) => c.route === 'POST /admin/requests/3/approve')).toBe(true);
  });

  it('affiche l’erreur des demandes et réessaie', async () => {
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/requests?status=new&page=1': () => ({ status: 500, json: {} }),
    });
    renderAt('/admin/demandes');
    expect(await screen.findByText('Le chargement a échoué.')).toBeInTheDocument();
  });

  it('affiche la comptabilité, les chiffres par apprenant et la liste vide', async () => {
    const finances = {
      currency: 'XAF',
      offer: { price_xaf: 3000, days: 30 },
      summary: {
        month_xaf: 9000,
        prev_month_xaf: 6000,
        total_xaf: 15000,
        passes: 5,
        offered: 1,
        paying_learners: 4,
        per_learner_xaf: 3750,
        refunded_xaf: 3000,
        refunded: 1,
        active: 3,
        expiring_7d: 1,
      },
      series: Array.from({ length: 12 }, (_, i) => ({
        date: `2026-${String(i + 1).padStart(2, '0')}-01`,
        amount_xaf: i * 1000,
        passes: i,
      })),
      by_source: [{ source: 'manual', passes: 5, amount_xaf: 15000 }],
    };
    const row = {
      user: { id: 7, first_name: 'Awa', email: 'awa@example.com' },
      email: 'awa@example.com',
      passes: 2,
      total_xaf: 6000,
      first_at: '2026-11-01T10:00:00Z',
      last_at: '2026-12-01T10:00:00Z',
      ends_at: '2027-01-01T10:00:00Z',
      unlimited: false,
      days_left: 19,
      state: 'active',
    };
    let rows = [row];
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/finances': () => ({ json: finances }),
      'GET /admin/finances/learners?sort=total&page=1': () => ({
        json: { data: rows, meta: { page: 1, pages: 1, total: rows.length } },
      }),
      'GET /admin/finances/learners?q=zz&sort=total&page=1': () => ({
        json: { data: [], meta: { page: 1, pages: 1, total: 0 } },
      }),
    });
    renderAt('/admin/finances');
    expect(await screen.findByText('Recette totale')).toBeInTheDocument();
    expect(screen.getByText(/15\s000 FCFA/)).toBeInTheDocument();
    expect(await screen.findByText('19 jours restants')).toBeInTheDocument();
    expect(screen.getAllByText(/6\s000 FCFA/).length).toBeGreaterThan(0);
    rows = [];
    await userEvent.type(
      screen.getByRole('searchbox', { name: 'Chercher un apprenant' }),
      'zz{Enter}',
    );
    expect(await screen.findByText('Aucun résultat avec ces filtres.')).toBeInTheDocument();
  });

  it('liste les abonnements avec les jours restants et propose d’écrire au groupe', async () => {
    const sub = (id: number, name: string, days: number, state: string) => ({
      user: { id, first_name: name, email: `${name.toLowerCase()}@example.com`, status: 'active' },
      since: '2026-12-01T10:00:00Z',
      passes: 1,
      total_xaf: 3000,
      ends_at: '2026-12-20T10:00:00Z',
      unlimited: false,
      days_left: days,
      state,
    });
    mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/finances': () => ({ status: 500, json: {} }),
      'GET /admin/subscriptions?state=active&page=1': () => ({
        json: {
          counts: { active: 2, expiring: 1, expired: 0 },
          data: [sub(7, 'Paul', 3, 'expiring'), sub(8, 'Awa', 20, 'active')],
          meta: { page: 1, pages: 1, total: 2 },
        },
      }),
      'GET /admin/subscriptions?state=expired&page=1': () => ({
        json: {
          counts: { active: 2, expiring: 1, expired: 0 },
          data: [],
          meta: { page: 1, pages: 1, total: 0 },
        },
      }),
    });
    renderAt('/admin/finances?vue=abonnements');
    expect(await screen.findByText('3 jours restants')).toBeInTheDocument();
    expect(screen.getByText('20 jours restants')).toBeInTheDocument();
    expect(screen.getByRole('link', { name: 'Écrire à ce groupe' })).toHaveAttribute(
      'href',
      '/admin/emails/ecrire?audience=active',
    );
    await userEvent.click(screen.getByRole('radio', { name: /Expirés/ }));
    expect(await screen.findByText('Aucun accès expiré récemment.')).toBeInTheDocument();
  });

  it('écrit à un groupe seulement après avoir recopié le nombre de destinataires', async () => {
    const calls = mockApi({
      'GET /admin/session': () => ({ json: verified }),
      'GET /admin/messages': () => ({
        json: {
          audiences: { all: 12, active: 3, expiring: 1, expired: 2, none: 6, inactive: 4 },
          data: [],
          meta: { page: 1, pages: 1, total: 0 },
        },
      }),
      'POST /admin/messages/preview': () => ({
        json: { recipients: 2, subject: 'Reviens Chimi', html: '<p>Bonjour Chimi</p>' },
      }),
      'POST /admin/messages': () => ({ status: 201, json: { id: 1, recipients: 2 } }),
    });
    renderAt('/admin/emails/ecrire?audience=expired');
    expect(await screen.findByRole('radio', { name: /Accès expiré/ })).toHaveAttribute(
      'aria-checked',
      'true',
    );
    await userEvent.type(screen.getByLabelText('Objet'), 'Reviens {{prenom}');
    await userEvent.type(screen.getByLabelText('Texte'), 'Bonjour');
    await userEvent.click(screen.getByRole('button', { name: 'Aperçu' }));
    expect(await screen.findByTitle('Aperçu')).toBeInTheDocument();
    await userEvent.click(screen.getByRole('button', { name: 'Envoyer à 2 personnes' }));
    const dialog = screen.getByRole('dialog');
    const confirm = within(dialog).getByRole('button', { name: 'Envoyer maintenant' });
    expect(confirm).toBeDisabled();
    await userEvent.type(within(dialog).getByLabelText(/Recopie le nombre/), '2');
    await userEvent.click(confirm);
    await waitFor(() =>
      expect(calls.find((c) => c.route === 'POST /admin/messages')?.body).toEqual({
        audience: 'expired',
        subject: 'Reviens {prenom}',
        body: 'Bonjour',
        cta: 'app',
        confirm_count: 2,
      }),
    );
  });
});
