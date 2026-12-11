<?php

/*
 * Paramètres métier de Cap7. Les valeurs « approchées » sont à calibrer avec les premiers utilisateurs
 * ayant passé le vrai test (voir docs/CONCEPTION.md §4). Rien ici n'est un barème officiel.
 */
return [
    'content_path' => env('CAP7_CONTENT_PATH'),

    // Ordre des niveaux CECR et barème approché par question (somme = 699 sur une session de 39 items).
    'otp' => [
        // log = aucun envoi réel (tests, staging) ; le fournisseur SMS ou WhatsApp sera branché ici.
        'driver' => env('OTP_DRIVER', 'log'),
        // Affiche le code dans la réponse de l'API : jamais en production.
        'expose_code' => (bool) env('OTP_EXPOSE_CODE', env('APP_ENV') !== 'production'),
        'ttl_minutes' => 10,
        'max_attempts' => 5,
        'resend_after_seconds' => 60,
        'max_per_hour' => 3,
    ],

    'cefr_levels' => ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'],
    'weights' => ['A1' => 3, 'A2' => 9, 'B1' => 15, 'B2' => 21, 'C1' => 26, 'C2' => 33],
    'distribution' => ['A1' => 4, 'A2' => 6, 'B1' => 9, 'B2' => 10, 'C1' => 6, 'C2' => 4],
    'max_score' => 699,

    'diagnostic' => [
        'items_per_skill' => 10,
        'start_level' => 'B1',
        // Le diagnostic n'utilise pas les items à image ou à propositions entendues (ressources non encore produites).
        'exclude_image_items' => true,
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
        'sessions_per_skill' => 20,
    ],
];
