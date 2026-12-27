<?php

return [
    'skills' => ['co' => 'compréhension orale', 'ce' => 'compréhension écrite', 'ee' => 'expression écrite', 'eo' => 'expression orale'],
    'phases' => [
        'foundations' => 'les bases',
        'consolidation' => 'la consolidation',
        'simulation' => 'les examens blancs',
        'final' => 'la dernière ligne droite',
    ],
    'footer' => 'Tu reçois cet e-mail parce que tu prépares le TCF Canada avec Trust Learning.',
    'unsubscribe' => 'Ne plus recevoir ces e-mails',
    'open_app' => 'Ouvrir Trust Learning',
    'hello' => 'Bonjour :name,',
    'tip_title' => 'Le conseil du jour',

    'otp' => [
        'subject' => 'Ton code Trust Learning : :code',
        'intro' => 'Voici ton code pour créer ton compte Trust Learning :',
        'intro_admin' => 'Voici ton code pour ouvrir l’espace administrateur de Trust Learning :',
        'expires' => 'Il expire dans 10 minutes. Ne le partage avec personne.',
        'ignore' => 'Si tu n’as rien demandé, ignore simplement cet e-mail.',
    ],

    'plan' => [
        'subject_welcome' => 'Ton programme jusqu’au :date',
        'subject_welcome_nodate' => 'Bienvenue sur Trust Learning',
        'intro_welcome_nodate' => 'Bienvenue sur Trust Learning ! Ton compte est prêt. Pour commencer, fais ton test de niveau (environ 20 minutes) et indique la date de ton examen : on te prépare ensuite un programme jour par jour.',
        'cta_test' => 'Faire mon test de niveau',
        'subject_updated' => 'Ton programme a été recalculé',
        'intro_welcome' => 'Bienvenue sur Trust Learning. Voici ton programme pour viser le NCLC :target le :date.',
        'intro_updated' => 'Tu as changé ton objectif ou ta date : voici ton nouveau programme pour viser le NCLC :target le :date.',
        'scores' => 'Ton NCLC estimé au diagnostic',
        'below4' => 'sous 4',
        'unknown' => 'à mesurer',
        'ee_pending' => 'Ton texte du diagnostic sera corrigé bientôt : tu recevras ta note par e-mail.',
        'unrealistic' => 'Ton objectif est ambitieux pour le temps qui reste. Vise d’abord le NCLC :suggested, puis monte.',
        'weeks' => ':count semaines, :minutes minutes par jour.',
        'week_line' => 'Semaine :n (à partir du :date) : :phase, :skills',
        'mock_line' => 'examen blanc :skill le :date',
        'calendar_title' => 'Mets ton programme dans ton agenda',
        'calendar_text' => 'Un clic suffit : Google Agenda te rappellera chaque séance.',
        'calendar_daily' => 'Ajouter mes séances quotidiennes',
        'calendar_exam' => 'Ajouter le jour de l’examen',
        'calendar_ics' => 'Autre agenda (Apple, Outlook) : ouvre le fichier programme-cap7.ics joint à cet e-mail.',
    ],

    'daily' => [
        'subject' => 'Ta séance du jour : :skills',
        'intro' => 'Aujourd’hui : :minutes minutes de :skills (semaine :week, :phase).',
        'days_left' => '{1} Il reste :count jour avant ton examen.|[2,*] Il reste :count jours avant ton examen.',
        'next_mock' => 'Prochain examen blanc : :skill le :date.',
        'cta' => 'Commencer ma séance',
    ],

    'reminder' => [
        'subject_2' => ':name, ta séance t’attend',
        'subject_5' => 'On garde ton cap vers le NCLC :target ?',
        'intro_2' => 'Tu n’as pas pratiqué depuis 2 jours. Même 10 minutes aujourd’hui gardent ta progression.',
        'intro_5' => 'Cela fait 5 jours. Ton examen est dans :days jours : reprends avec une courte séance, ton plan s’ajuste.',
        'cta' => 'Reprendre maintenant',
    ],

    'score' => [
        'subject' => 'Examen blanc :skill : NCLC :nclc estimé',
        'intro' => 'Voici ta note à l’examen blanc de :skill.',
        'score' => 'Score',
        'nclc' => 'NCLC estimé',
        'reached' => 'Objectif NCLC :target atteint sur cette épreuve. Confirme-le au prochain examen blanc.',
        'gap' => '{1} Il te manque :count niveau pour le NCLC :target.|[2,*] Il te manque :count niveaux pour le NCLC :target.',
        'below' => 'Tu es encore sous le NCLC 4 : ton plan insiste sur les bases de cette épreuve.',
        'correct' => ':correct bonnes réponses sur :total',
        'cta' => 'Revoir mes réponses',
        'disclaimer' => 'Estimation Trust Learning sur un barème approché : seul le vrai TCF Canada donne un score officiel.',
    ],

    'ee' => [
        'subject' => 'Ta production écrite est corrigée : :score/20',
        'intro' => 'Ta production écrite est corrigée.',
        'intro_task' => 'Ta production écrite (tâche :task) est corrigée.',
        'steps' => 'Pour progresser',
        'cta' => 'Voir la correction détaillée',
        'empty' => 'Ton texte était vide : écris au moins le nombre de mots demandé pour être noté.',
        'disclaimer' => 'Correction automatique par IA, sur la grille du TCF Canada : seul le vrai test donne une note officielle.',
    ],

    'eo' => [
        'subject' => 'Ta prise de parole est corrigée : :score/20',
        'intro' => 'Ta prise de parole est corrigée.',
        'intro_task' => 'Ta prise de parole (tâche :task) est corrigée.',
        'empty' => 'Nous n’avons rien entendu : vérifie ton micro et parle pendant tout le temps prévu.',
        'disclaimer' => 'Correction automatique par IA à partir de la transcription de ta voix : seul le vrai test donne une note officielle.',
    ],

    'calendar' => [
        'daily_title' => 'Trust Learning : séance TCF (:minutes min)',
        'daily_details' => 'Ta séance du jour sur Trust Learning : :url',
        'mock_title' => 'Trust Learning : examen blanc de :skill',
        'mock_details' => 'Conditions réelles : chrono officiel, sans pause. :url',
        'exam_title' => 'Examen :exam',
        'exam_details' => 'Pièce d’identité, convocation, arrive en avance. Bonne chance !',
    ],

    'test' => ['subject' => 'Trust Learning : test d’envoi réussi', 'body' => 'Si tu lis ceci, les e-mails de Trust Learning partent bien depuis tcfacile.com.'],

    'unsubscribed' => [
        'title' => 'C’est noté',
        'daily' => 'Tu ne recevras plus l’e-mail quotidien. Tu peux le réactiver dans ton profil.',
        'reminders' => 'Tu ne recevras plus de relances. Tu peux les réactiver dans ton profil.',
        'news' => 'Tu ne recevras plus les nouvelles de l’équipe Trust Learning. Les e-mails liés à ton compte continuent d’arriver.',
    ],

    'signature' => [
        'team' => 'L’équipe Trust Learning',
        'tagline' => 'Préparation au TCF Canada, objectif NCLC 7',
        'phone' => 'Tél.',
        'whatsapp' => 'Écrire sur WhatsApp',
        'encouragements' => [
            'Chaque séance compte : 20 minutes aujourd’hui te rapprochent du NCLC 7.',
            'Ton projet Canada avance à chaque exercice. Continue, tu es sur la bonne voie.',
            'Les progrès se voient sur la durée : reste régulier, le résultat suivra.',
            'Une erreur comprise aujourd’hui, c’est un point gagné le jour de l’examen.',
            'Tu n’as pas besoin d’être parfait, seulement d’être régulier. On avance ensemble.',
        ],
    ],

    'access' => [
        'subject' => 'Ton accès complet Trust Learning est activé',
        'intro' => 'Bonne nouvelle : ton accès complet est activé. Les 20 examens blancs par épreuve sont ouverts, en conditions réelles.',
        'until' => 'Ton accès est valable jusqu’au :date.',
        'unlimited' => 'Ton accès est valable sans limite de durée.',
        'advice' => 'Notre conseil : passe un premier examen blanc cette semaine, puis suis le programme de ton plan.',
        'cta' => 'Ouvrir mes examens blancs',
    ],

    'contact' => [
        'ack_subject' => 'Nous avons bien reçu ton message',
        'ack_payment_subject' => 'Nous avons bien reçu ta preuve de paiement',
        'ack_intro' => 'Merci pour ton message. Nous te répondons sous 24 heures, souvent bien plus vite.',
        'ack_payment' => 'Merci. Nous vérifions ton paiement Orange Money et activons ton accès sous 24 heures. Tu recevras un e-mail de confirmation.',
        'ack_account' => 'Pense à créer ton compte avec cette même adresse e-mail si ce n’est pas encore fait : c’est lui que nous activons.',
        'cta_account' => 'Créer mon compte',
        'team_subject' => 'Nouvelle demande :kind : :name',
        'team_intro' => 'Une nouvelle demande est arrivée par le site. Traite-la depuis l’espace administrateur.',
        'team_cta' => 'Ouvrir les demandes',
        'kinds' => ['payment' => 'preuve de paiement', 'question' => 'question', 'whatsapp' => 'contact WhatsApp'],
        'fields' => [
            'name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'payer_phone' => 'Numéro qui a payé',
            'transaction_ref' => 'Référence', 'amount_xaf' => 'Montant (FCFA)', 'message' => 'Message', 'proof' => 'Capture jointe',
        ],
        'account_found' => 'Compte trouvé : :email',
        'account_missing' => 'Aucun compte avec cette adresse pour l’instant.',
    ],

    'message' => [
        'cta' => [
            'app' => 'Ouvrir Trust Learning',
            'offer' => 'Voir l’offre',
            'exams' => 'Passer un examen blanc',
        ],
    ],
];
