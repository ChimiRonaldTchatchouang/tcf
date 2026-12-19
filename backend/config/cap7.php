<?php

/*
 * Paramètres métier de Cap7. Les valeurs « approchées » sont à calibrer avec les premiers utilisateurs
 * ayant passé le vrai test (voir docs/CONCEPTION.md §4). Rien ici n'est un barème officiel.
 */
return [
    'content_path' => env('CAP7_CONTENT_PATH'),

    // Ordre des niveaux CECR et barème approché par question (somme = 699 sur une session de 39 items).
    'otp' => [
        // Le code part par e-mail (Resend). Tant que MAIL_MAILER=log (staging sans Resend), l'API renvoie
        // aussi le code pour pouvoir tester. Jamais en production.
        'expose_code' => (bool) env('OTP_EXPOSE_CODE', env('APP_ENV') !== 'production'),
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        'resend_after_seconds' => 60,
        'max_per_hour' => 3,
    ],

    // E-mails automatiques (heures locales de l'apprenant).
    'mail' => [
        'daily_hour' => 7,
        'reminder_days' => [2, 5],
        'reply_to' => env('MAIL_REPLY_TO'),
        // Couleurs du thème clair de la charte (docs/design/tokens.json) : les e-mails n'ont pas de CSS partagé.
        'theme' => [
            'bg' => '#FFFFFF', 'surface' => '#F5F5F7', 'line' => '#E5E5EA', 'ink' => '#1D1D1F',
            'ink_muted' => '#6E6E73', 'accent' => '#2350E6', 'on_accent' => '#FFFFFF', 'accent_soft' => '#EAF0FF',
        ],
    ],

    // Correction de l'expression écrite par l'API Claude (clé dans .env : ANTHROPIC_API_KEY).
    'ai' => [
        // claude | fake (correction factice : tests et développement sans clé).
        'driver' => env('AI_DRIVER', 'claude'),
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'effort' => env('ANTHROPIC_EFFORT', 'medium'),
        'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 16000),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 150),
        // Corrections par apprenant et par jour (le diagnostic et les examens blancs comptent).
        'daily_limit' => (int) env('EE_DAILY_LIMIT', 10),
        'daily_limit_eo' => (int) env('EO_DAILY_LIMIT', 10),
        // L'examinateur de l'oral répond à voix haute : effort bas pour répondre en quelques secondes.
        'examiner_effort' => env('ANTHROPIC_EXAMINER_EFFORT', 'low'),
        // Répliques de l'examinateur par tâche d'interaction (garde-fou de coût).
        'examiner_max_turns' => 30,
    ],

    // Espace administrateur.
    'admin' => [
        // Durée de validité du code e-mail admin dans une session (minutes).
        'verify_ttl_minutes' => (int) env('ADMIN_VERIFY_TTL', 240),
        // E-mails de l'équipe : envois par seconde (limite de débit de Resend : 2 par seconde par défaut).
        'mail_per_second' => (int) env('ADMIN_MAIL_PER_SECOND', 2),
        // Statistiques par question : nombre de réponses à partir duquel on signale un décalage de calibrage.
        'calibration_min_answers' => (int) env('ADMIN_CALIBRATION_MIN_ANSWERS', 30),
        // Taux de réussite attendu par niveau CECR (fourchette approchée, à ajuster avec les vrais résultats).
        'expected_success' => [
            'A1' => [0.75, 1.0], 'A2' => [0.65, 0.98], 'B1' => [0.5, 0.92],
            'B2' => [0.35, 0.82], 'C1' => [0.2, 0.7], 'C2' => [0.1, 0.6],
        ],
        // Prix publics de l'API Claude en dollars par million de jetons (entrée, sortie) : coût estimé seulement.
        'ai_prices' => [
            'claude-opus-5-5' => [4.0, 20.0],
            'claude-sonnet-5-5' => [2.0, 10.0],
            'claude-haiku-5-5' => [0.10, 0.50],
        ],
        'usd_to_xaf' => (float) env('USD_TO_XAF', 600),
        // Le cron schedule:run passe chaque minute : au-delà, il est considéré comme arrêté.
        'heartbeat_stale_minutes' => 5,
    ],

    // Offre unique et paiement manuel par Orange Money (en attendant l'agrégateur, ADR 0009).
    'offer' => [
        'price_xaf' => (int) env('OFFER_PRICE_XAF', 3000),
        // Durée de l'accès en jours (0 : sans limite).
        'days' => (int) env('OFFER_DAYS', 30),
        'orange_money' => env('PAY_ORANGE_NUMBER', '695850956'),
        'orange_money_name' => env('PAY_ORANGE_NAME'),
    ],

    // Coordonnées affichées sur le site, dans les e-mails et pour l'assistant WhatsApp (numéros camerounais à 9 chiffres).
    'contact' => [
        'phone' => env('CONTACT_PHONE', '688862707'),
        'whatsapp' => env('CONTACT_WHATSAPP', '688862707'),
        'country_code' => '237',
        'email' => env('CONTACT_EMAIL', 'bonjour@tcfacile.com'),
        // Adresse qui reçoit les demandes du formulaire (preuves de paiement, questions).
        // Choisi par chimi : les demandes arrivent sur la boîte contact du domaine (à créer dans cPanel > Comptes de messagerie).
        'notify' => env('CONTACT_NOTIFY_EMAIL', 'contact@tcfacile.com'),
        // Capture de paiement : taille maximale en Ko.
        'proof_max_kb' => 5120,
    ],

    'cefr_levels' => ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'],
    'weights' => ['A1' => 3, 'A2' => 9, 'B1' => 15, 'B2' => 21, 'C1' => 26, 'C2' => 33],
    'distribution' => ['A1' => 4, 'A2' => 6, 'B1' => 9, 'B2' => 10, 'C1' => 6, 'C2' => 4],
    'max_score' => 699,

    'diagnostic' => [
        'items_per_skill' => 10,
        'start_level' => 'B1',
        // Items à image ou à propositions entendues : inclus depuis que leurs audios et images existent (ADR 0007).
        'exclude_image_items' => false,
        // Demi-largeur de la fourchette affichée : round(uncertainty / sqrt(n)).
        'uncertainty' => 120,
        // Probabilité de réussite supposée sur un niveau non testé : écart par niveau, bornes.
        'extrapolation_step' => 0.2,
        'p_floor' => 0.25,
        'p_ceiling' => 0.95,
    ],

    'plan' => [
        // Répartition des semaines avant la dernière : fondations, consolidation, simulation.
        'phases' => ['foundations' => 0.3, 'consolidation' => 0.4, 'simulation' => 0.2],
        'mock_exams_per_week' => ['foundations' => 0, 'consolidation' => 1, 'simulation' => 2, 'final' => 1],
        // Progression jugée réaliste : au plus 1 NCLC par mois.
        'max_nclc_per_month' => 1.0,
        'focus_skills_per_week' => 2,
        // Sessions réservées aux examens blancs (jamais vues en entraînement) : 1 à 10, puis 21 à 30
        // (recomposées à partir des questions des sessions 1 à 10, voir tools/content/recompose.py).
        'mock_sessions' => array_merge(range(1, 10), range(21, 30)),
    ],

    'practice' => [
        // L'entraînement puise dans les sessions 11 à 20.
        'first_session' => 11,
        'last_session' => 20,
        // Questions par séance selon le temps choisi par jour.
        'items_by_minutes' => [10 => 8, 20 => 12, 30 => 16],
        // Part maximale de révisions (erreurs à revoir) dans une séance du plan.
        'review_share' => 0.4,
        // Révision espacée (boîtes de Leitner) : jours avant de revoir une question selon sa boîte.
        'review_intervals' => [1 => 1, 2 => 3, 3 => 7, 4 => 16, 5 => 35],
        // Questions à image ou à propositions entendues : incluses (audios et images produits, ADR 0007).
        'exclude_media_items' => false,
    ],
];
