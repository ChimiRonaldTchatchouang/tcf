<?php

/*
 * Textes du site public (accueil, conseils et FAQ, contact). Conseils rédigés pour Cap7 à partir des fiches
 * fournies par chimi, reformulés (aucune reprise de texte de tiers). Résultats : vrais résultats d'élèves,
 * anonymisés (scores, ville et mois seulement).
 */
return [
    'meta' => [
        'title' => 'Cap7 : prépare le TCF Canada et vise le NCLC 7',
        'description' => 'Diagnostic gratuit, entraînement quotidien et 20 examens blancs par épreuve en conditions réelles. Préparation au TCF Canada pensée pour les candidats camerounais.',
        'tips_title' => 'Conseils et FAQ pour réussir le TCF Canada · Cap7',
        'tips_description' => 'Format des 4 épreuves, méthodes pour la compréhension et l’expression, connecteurs logiques, ponctuation et réponses à tes questions.',
        'contact_title' => 'Contact et paiement · Cap7',
        'contact_description' => 'Débloque l’accès complet à Cap7 par Orange Money, ou pose-nous ta question sur WhatsApp.',
    ],

    'period' => [
        'unlimited' => 'une durée illimitée',
        'months' => '{1} 1 mois|[2,*] :count mois',
        'days' => '{1} 1 jour|[2,*] :count jours',
    ],

    'nav' => [
        'label' => 'Navigation principale',
        'home' => 'Accueil',
        'tips' => 'Conseils et FAQ',
        'contact' => 'Contact',
        'app' => 'Mon espace',
        'menu' => 'Menu',
        'close' => 'Fermer le menu',
        'skip' => 'Aller au contenu',
    ],

    'cta' => [
        'start' => 'Faire mon diagnostic gratuit',
        'login' => 'J’ai déjà un compte',
        'unlock' => 'Débloquer l’accès complet',
        'tips' => 'Lire tous les conseils',
        'whatsapp' => 'Écrire sur WhatsApp',
    ],

    'home' => [
        'eyebrow' => 'TCF Canada · objectif NCLC 7',
        'title_1' => 'Vise le',
        'title_highlight' => 'NCLC 7',
        'title_2' => 'au TCF Canada, depuis ton téléphone.',
        'lead' => 'Un diagnostic gratuit de 20 minutes, un programme jusqu’à ta date d’examen et des examens blancs en conditions réelles. Pensé pour les candidats du Cameroun, même avec une petite connexion.',
        'trust' => [
            'free' => 'Diagnostic gratuit, sans carte',
            'offline' => 'Fonctionne hors ligne',
            'momo' => 'Paiement Orange Money',
        ],
        'preview' => [
            'label' => 'Aperçu de l’application',
            'title' => 'Ton NCLC estimé',
            'target' => 'Objectif NCLC 7',
            'note' => 'Données d’exemple',
            'today' => 'Séance du jour : 20 min de CO et EE',
        ],

        'skills_title' => 'Les 4 épreuves, travaillées comme le jour J',
        'skills_lead' => 'Chaque épreuve a son entraînement, sa correction et ses 20 examens blancs.',
        'skills' => [
            'co' => ['name' => 'Compréhension orale', 'text' => 'Audios en français, écoutés une seule fois, avec images et propositions comme au vrai test.', 'meta' => '39 questions · 35 min'],
            'ce' => ['name' => 'Compréhension écrite', 'text' => 'Textes de la vie courante jusqu’aux articles C2, avec l’explication de chaque réponse.', 'meta' => '39 questions · 60 min'],
            'ee' => ['name' => 'Expression écrite', 'text' => 'Les 3 tâches avec compteur de mots, corrigées sur la grille du TCF Canada.', 'meta' => '3 tâches · 60 min'],
            'eo' => ['name' => 'Expression orale', 'text' => 'Un examinateur vocal te pose les questions. Tu parles, ta prise de parole est corrigée.', 'meta' => '3 tâches · 12 min'],
        ],

        'steps_title' => 'Comment ça marche',
        'steps' => [
            ['title' => 'Fais ton diagnostic', 'text' => '20 minutes, sans compte. Tu obtiens ton NCLC estimé dans chaque épreuve.'],
            ['title' => 'Suis ton programme', 'text' => 'Une séance par jour, calée sur ta date d’examen et tes points faibles. Rappels par e-mail.'],
            ['title' => 'Passe tes examens blancs', 'text' => 'Chrono officiel, audio joué une fois, pas de pause. Tu sais où tu en es avant le jour J.'],
        ],

        'features_title' => 'Ce qui fait la différence',
        'features' => [
            ['icon' => 'target', 'title' => 'Scores honnêtes', 'text' => 'Un NCLC estimé avec une fourchette, jamais un chiffre flatteur.'],
            ['icon' => 'wifi-off', 'title' => 'Hors ligne', 'text' => 'Tes réponses sont gardées sur le téléphone et envoyées au retour du réseau.'],
            ['icon' => 'route', 'title' => 'Programme jusqu’au jour J', 'text' => 'Fondations, consolidation, examens blancs, dernière ligne droite.'],
            ['icon' => 'smartphone', 'title' => 'Léger', 'text' => 'S’installe comme une application, sans passer par le Play Store.'],
        ],

        'results_title' => 'De vrais résultats au TCF Canada',
        'results_lead' => 'Résultats réels d’élèves accompagnés par notre équipe. Anonymisés : nous gardons seulement les scores et, parfois, la ville et le mois de la session.',
        'results_pending' => 'expression en attente',
        'results_scale_qcm' => '/699',
        'results_scale_expr' => '/20',
        'results_badge' => 'Résultat réel',
        'results_note' => 'Scores officiels relevés sur les attestations ou les messages des élèves. Le niveau NCLC est calculé avec le barème d’IRCC.',
        'results_session' => 'Session de :month',
        'results_anon' => 'Élève anonyme',

        'price_title' => 'Une seule offre, simple',
        'price_lead' => 'Commence gratuitement. Débloque les examens blancs quand tu es prêt.',
        'free_title' => 'Gratuit dès l’inscription',
        'free' => [
            'Diagnostic complet et NCLC estimé',
            'Programme personnalisé jusqu’à ta date',
            'Entraînement quotidien dans les 4 épreuves',
            'Conseils et fiches de méthode',
        ],
        'paid_name' => 'Accès complet',
        'paid_period' => 'pour :period d’accès',
        'paid' => [
            '20 examens blancs par épreuve, en conditions réelles',
            'Correction de l’écrit et de l’oral sur la grille officielle',
            'Résultats détaillés et NCLC estimé après chaque examen',
            'Tout le gratuit, bien sûr',
        ],
        'paid_how' => 'Paiement par Orange Money, activation sous 24 h.',
        'no_auto' => 'Aucun prélèvement automatique.',

        'faq_title' => 'Questions fréquentes',
        'final_title' => 'Ton NCLC 7 commence par un diagnostic.',
        'final_lead' => '20 minutes, gratuit, sans compte. Tu sauras exactement où tu en es.',
    ],

    'tips' => [
        'title' => 'Conseils et FAQ',
        'lead' => 'Tout ce qu’il faut savoir pour préparer le TCF Canada : le format, les méthodes qui marchent et les outils de langue à maîtriser.',
        'toc' => 'Sommaire',
        'sections' => [
            'format' => 'Le format du test',
            'comprehension' => 'Réussir les compréhensions',
            'writing' => 'Réussir l’expression écrite',
            'speaking' => 'Réussir l’expression orale',
            'connectors' => 'Connecteurs logiques',
            'punctuation' => 'Ponctuation',
            'vocabulary' => 'Vocabulaire du voyage',
            'faq' => 'FAQ',
        ],

        'format' => [
            'lead' => 'Le TCF Canada compte 4 épreuves obligatoires. Les compréhensions sont des QCM notés sur 699, les expressions sont notées sur 20.',
            'head' => ['Épreuve', 'Format', 'Durée', 'NCLC 7'],
            'rows' => [
                'co' => ['Compréhension orale', '39 questions à 4 choix', '35 min'],
                'ce' => ['Compréhension écrite', '39 questions à 4 choix', '60 min'],
                'ee' => ['Expression écrite', '3 tâches', '60 min'],
                'eo' => ['Expression orale', '3 tâches, face à un examinateur', '12 min'],
            ],
            'band' => ':min à :max',
            'band_missing' => 'voir IRCC',
            'levels_title' => 'Score et niveaux CECRL (compréhensions)',
            'levels' => [
                ['A1', '100 à 199', 'Débutant'],
                ['A2', '200 à 299', 'Élémentaire'],
                ['B1', '300 à 399', 'Intermédiaire'],
                ['B2', '400 à 499', 'Intermédiaire avancé'],
                ['C1', '500 à 599', 'Avancé'],
                ['C2', '600 à 699', 'Maîtrise'],
            ],
            'progressive' => 'La difficulté monte question après question : les premières sont de niveau A1, les dernières de niveau C2, et elles rapportent beaucoup plus de points.',
            'source' => 'Le niveau NCLC exigé dépend de ton programme d’immigration. Vérifie toujours sur le site d’IRCC.',
        ],

        'comprehension' => [
            'ce_title' => 'Compréhension écrite : gère ton temps',
            'ce' => [
                'Lis d’abord la question, puis cherche la réponse dans le texte. Tu gagnes un temps précieux.',
                'Les premiers textes sont courts : vise environ 15 minutes pour les 15 premières questions, et garde le reste pour les textes longs.',
                'La bonne réponse est presque toujours reformulée. Méfie-toi d’une proposition qui reprend mot pour mot une phrase du texte.',
                'Élimine d’abord les propositions clairement fausses, puis compare les deux qui restent avec le texte.',
                'Ne reste jamais bloqué : réponds, note la question et reviens-y à la fin. Une réponse vide ne rapporte rien.',
            ],
            'co_title' => 'Compréhension orale : l’audio ne passe qu’une fois',
            'co' => [
                'Avant l’écoute, lis vite la question et les propositions pour savoir ce que tu cherches.',
                'Pendant l’écoute, arrête de lire et concentre-toi sur la voix. Tu ne pourras pas réécouter.',
                'Les 4 premières questions portent sur une image : regarde-la bien avant que l’audio commence.',
                'Viennent ensuite des échanges courts (messages, appels), puis des conversations et enfin des extraits de radio longs, de niveau C1 et C2.',
                'Repère le ton : une personne déçue, pressée ou ironique change souvent le sens de la réponse.',
            ],
            'habits_title' => 'Les bonnes habitudes au quotidien',
            'habits' => [
                'Écoute la radio en français chaque jour (RFI, par exemple), même 15 minutes.',
                'Regarde des journaux télévisés et des émissions en français, avec puis sans sous-titres.',
                'Lis un article par jour et résume-le en 3 phrases.',
                'Entraîne ta concentration : fais tes séances d’un seul bloc, téléphone en mode silencieux.',
            ],
        ],

        'writing' => [
            'lead' => 'L’épreuve dure 60 minutes pour 3 tâches. Respecte le nombre de mots demandé : un texte trop court ou hors sujet perd des points.',
            'criteria_title' => 'Ce que le correcteur regarde',
            'criteria' => [
                'Tu fais ce que demande la consigne (destinataire, but, informations demandées).',
                'Tes idées s’enchaînent avec des connecteurs logiques.',
                'Ton vocabulaire est précis et varié, adapté à la situation.',
                'Tes phrases sont correctes : accords, conjugaison, ponctuation.',
            ],
            'tasks' => [
                [
                    'title' => 'Tâche 1 : un message',
                    'meta' => '60 à 120 mots',
                    'text' => 'Tu écris un message (souvent un courriel) pour décrire, raconter ou expliquer quelque chose à une ou plusieurs personnes.',
                    'plan' => [
                        'Une formule de salutation adaptée au destinataire (tu ou vous).',
                        'La raison de ton message, dès la première phrase.',
                        'Les détails utiles : qui, quoi, quand, où, avec qui.',
                        'Ce que tu attends de la personne.',
                        'Un remerciement ou une proposition, puis une formule de fin.',
                    ],
                ],
                [
                    'title' => 'Tâche 2 : un article ou un récit',
                    'meta' => '120 à 150 mots',
                    'text' => 'Tu racontes une expérience pour plusieurs lecteurs (blog, journal, courrier) et tu donnes ton avis pour convaincre, recommander ou réconcilier.',
                    'plan' => [
                        'Un titre court qui donne envie de lire.',
                        'Un premier paragraphe qui présente le sujet.',
                        'Ton expérience, avec des détails concrets.',
                        'Ton opinion, justifiée.',
                        'Une recommandation aux lecteurs.',
                    ],
                ],
                [
                    'title' => 'Tâche 3 : comparer deux points de vue',
                    'meta' => '120 à 180 mots',
                    'text' => 'Tu lis deux courts documents qui donnent deux avis sur un fait de société. Tu les résumes, puis tu prends position.',
                    'plan' => [
                        'Partie 1 (40 à 60 mots) : résume les deux points de vue avec tes propres mots.',
                        'Partie 2 (80 à 120 mots) : donne ton avis avec 2 arguments et un exemple.',
                        'Relie les idées : d’une part, d’autre part, en revanche, c’est pourquoi.',
                        'Ne recopie pas les documents : reformule.',
                    ],
                ],
            ],
        ],

        'speaking' => [
            'lead' => 'L’épreuve dure environ 12 minutes, en 3 tâches. Seule la tâche 2 a un temps de préparation.',
            'tasks' => [
                [
                    'title' => 'Tâche 1 : entretien dirigé',
                    'meta' => '2 min · sans préparation',
                    'text' => 'Tu te présentes et tu réponds aux questions de l’examinateur sur ta vie.',
                    'plan' => [
                        'Qui tu es : prénom, âge, ville, situation familiale, langues parlées.',
                        'Ton parcours : études, diplômes, métier actuel.',
                        'Ta vie quotidienne : ta ville, tes loisirs, ce que tu aimes.',
                        'Ton projet : pourquoi le Canada, ce que tu veux y faire.',
                    ],
                    'tip' => 'Prépare ta présentation à l’avance et entraîne-toi à voix haute, mais ne la récite pas : l’examinateur peut t’interrompre avec une question.',
                ],
                [
                    'title' => 'Tâche 2 : exercice en interaction',
                    'meta' => '5 min 30 · dont 2 min de préparation',
                    'text' => 'Un jeu de rôle tiré de la vie courante (logement, voyage, achat, inscription). C’est toi qui mènes l’échange en posant les questions.',
                    'plan' => [
                        'Salue et présente la situation en une phrase.',
                        'Pose au moins 8 à 10 questions variées : prix, horaires, conditions, lieu, durée, options.',
                        'Rebondis sur les réponses : « D’accord, et dans ce cas… ? »',
                        'Respecte le registre de la consigne : tutoiement ou vouvoiement.',
                        'Termine en remerciant et en prenant congé.',
                    ],
                    'tip' => 'Pendant les 2 minutes de préparation, note seulement des mots-clés pour tes questions, pas des phrases entières.',
                ],
                [
                    'title' => 'Tâche 3 : expression d’un point de vue',
                    'meta' => '4 min 30 · sans préparation',
                    'text' => 'Tu donnes ton opinion sur un sujet de société et tu la défends.',
                    'plan' => [
                        'Reformule le sujet pour montrer que tu l’as compris.',
                        'Donne ta position clairement.',
                        'Développe 2 ou 3 arguments, chacun avec un exemple concret.',
                        'Nuance : reconnais un avantage de l’avis contraire.',
                        'Conclus en rappelant ta position.',
                    ],
                    'tip' => 'Si tu cherches tes mots, gagne du temps avec une formule : « C’est une question intéressante… », « Laissez-moi réfléchir un instant… ».',
                ],
            ],
            'attitude_title' => 'L’attitude qui aide',
            'attitude' => [
                'Reste positif et souriant : l’échange est plus naturel.',
                'Parle clairement, sans te presser.',
                'Remplis les silences avec des mots de liaison : d’accord, très bien, je vois.',
                'Si tu ne comprends pas, demande poliment de répéter.',
            ],
        ],

        'connectors' => [
            'lead' => 'Les connecteurs relient tes idées. À l’écrit comme à l’oral, ils font monter ta note. Attention : certains demandent le subjonctif.',
            'head' => ['Pour…', 'Connecteurs', 'Exemple'],
            'subj' => 'subjonctif',
            'rows' => [
                ['Ajouter une idée', 'de plus, en outre, par ailleurs, également, non seulement… mais aussi', 'De plus, le logement est proche du travail.'],
                ['Donner un exemple', 'par exemple, notamment, comme, ainsi', 'Plusieurs villes, notamment Montréal, recrutent.'],
                ['Expliquer une cause', 'car, parce que, puisque, en effet, étant donné que, grâce à, à cause de', 'Je pars tôt, car la route est longue.'],
                ['Annoncer une conséquence', 'donc, alors, par conséquent, c’est pourquoi, si bien que', 'Il a plu, c’est pourquoi le match est reporté.'],
                ['Opposer', 'mais, cependant, pourtant, en revanche, néanmoins, alors que, tandis que', 'Le loyer est bas ; en revanche, le quartier est loin.'],
                ['Concéder', 'bien que*, quoique*, même si, certes… mais, malgré', 'Bien qu’il soit fatigué, il continue.'],
                ['Exprimer un but', 'pour, afin de, pour que*, afin que*, de peur que*', 'J’économise afin que mes enfants puissent étudier.'],
                ['Poser une condition', 'si, à condition que*, pourvu que*, à moins que*, au cas où (+ conditionnel)', 'Je viendrai à condition que tu sois là.'],
                ['Ordonner ses idées', 'd’abord, ensuite, puis, de plus, enfin', 'D’abord je présente le sujet, ensuite mon avis.'],
                ['Conclure', 'en somme, en conclusion, finalement, en définitive, bref', 'En somme, cette mesure est utile.'],
                ['Situer dans le temps', 'quand, lorsque, pendant que, depuis que, dès que, avant que*', 'Appelle-moi dès que tu arrives.'],
            ],
            'note' => '* suivi du subjonctif.',
        ],

        'punctuation' => [
            'lead' => 'Au TCF Canada, tu écris sur ordinateur : une ponctuation propre montre que tu maîtrises la langue écrite.',
            'head' => ['Signe', 'Avant', 'Après'],
            'rows' => [
                ['Virgule , et point .', 'pas d’espace', 'une espace'],
                ['Point-virgule ; point d’exclamation ! point d’interrogation ?', 'une espace (insécable)', 'une espace'],
                ['Deux-points :', 'une espace (insécable)', 'une espace'],
                ['Points de suspension …', 'pas d’espace (collés au mot)', 'une espace'],
                ['Guillemets « »', 'une espace avant « ; une espace insécable avant »', 'une espace insécable après « ; une espace après »'],
                ['Parenthèses ( ) et crochets [ ]', 'une espace avant ( ; rien avant )', 'rien après ( ; une espace après )'],
                ['Apostrophe ’ et trait d’union -', 'pas d’espace', 'pas d’espace'],
            ],
            'note' => 'Une espace insécable empêche le signe de passer seul à la ligne suivante. Sur un clavier, une espace normale est acceptée.',
            'tip' => 'Le mot « espace » est féminin en typographie : on écrit « une espace ».',
        ],

        'vocabulary' => [
            'lead' => 'Voyages, transports et tourisme reviennent souvent, à l’oral comme à l’écrit. Voici les mots à connaître.',
            'items' => [
                ['Itinéraire', 'Le trajet prévu, avec ses étapes.'],
                ['Hébergement', 'Le lieu où l’on dort pendant un séjour : hôtel, auberge, location.'],
                ['Auberge de jeunesse', 'Hébergement bon marché, souvent en chambres partagées.'],
                ['Séjour tout compris', 'Formule où le logement, les repas et parfois les activités sont payés d’avance.'],
                ['Excursion', 'Sortie organisée d’une journée ou moins pour découvrir un lieu.'],
                ['Escapade', 'Court voyage de détente, souvent un week-end.'],
                ['Carte d’embarquement', 'Le document à présenter pour monter dans l’avion.'],
                ['Correspondance', 'Changement d’avion, de train ou de bus pour continuer son trajet.'],
                ['Transfert', 'Trajet entre l’aéroport et l’hébergement.'],
                ['Assurance voyage', 'Contrat qui couvre les imprévus : annulation, bagage perdu, soins.'],
                ['Haute saison', 'Période où il y a le plus de touristes et où les prix montent.'],
                ['Écotourisme', 'Tourisme qui respecte la nature et soutient les habitants.'],
            ],
        ],

        'cta_title' => 'Mets ces conseils en pratique',
        'cta_lead' => 'Le diagnostic gratuit te dit sur quelle épreuve commencer.',
    ],

    'faq' => [
        ['q' => 'Qu’est-ce que le NCLC 7 ?', 'a' => 'Les Niveaux de compétence linguistique canadiens (NCLC) vont de 1 à 12. Le NCLC 7 dans les 4 épreuves est le seuil demandé par plusieurs programmes d’immigration économique, comme Entrée express. Ton score au TCF Canada est converti en NCLC selon le barème d’IRCC.'],
        ['q' => 'Que puis-je faire gratuitement ?', 'a' => 'Dès ton inscription : le diagnostic complet, ton programme personnalisé, l’entraînement quotidien dans les 4 épreuves et tous les conseils. Seuls les examens blancs sont réservés à l’accès complet.'],
        ['q' => 'Combien coûte l’accès complet ?', 'a' => ':price pour :period d’accès à tous les examens blancs, avec correction de l’écrit et de l’oral. Aucun prélèvement automatique : à la fin, tu choisis de renouveler ou non.'],
        ['q' => 'Comment payer ?', 'a' => 'Envoie :price par Orange Money au :om, puis envoie la preuve (capture ou référence du SMS) sur WhatsApp ou par le formulaire de contact. Nous activons ton compte sous 24 heures et tu reçois un e-mail.'],
        ['q' => 'Le score affiché est-il officiel ?', 'a' => 'Non. Cap7 donne un NCLC estimé, avec une fourchette, pour suivre tes progrès. Seul le vrai TCF Canada, passé dans un centre agréé, donne un score officiel.'],
        ['q' => 'Les sujets sont-ils ceux du vrai test ?', 'a' => 'Non, et c’est voulu. Tous nos sujets sont originaux et calibrés sur le format et le niveau du TCF Canada. Copier de vrais sujets est interdit, et ce sont les méthodes qui te font progresser.'],
        ['q' => 'Puis-je travailler sans connexion ?', 'a' => 'Oui pour l’entraînement : tes réponses sont gardées sur ton téléphone et envoyées au retour du réseau. Les examens blancs et l’expression orale demandent une connexion.'],
        ['q' => 'Et le TEF Canada ?', 'a' => 'La préparation au TEF Canada arrive après le TCF Canada. Laisse-nous ton contact sur WhatsApp pour être prévenu.'],
    ],

    'contact' => [
        'title' => 'Contact et paiement',
        'lead' => 'Une question, ou prêt à débloquer les examens blancs ? Nous répondons sous 24 heures, souvent bien plus vite.',
        'channels' => [
            'whatsapp' => 'WhatsApp',
            'whatsapp_text' => 'Le plus rapide',
            'phone' => 'Téléphone',
            'phone_text' => 'Du lundi au samedi',
            'email' => 'E-mail',
            'email_text' => 'Réponse sous 24 h',
        ],
        'pay_title' => 'Débloquer l’accès complet',
        'pay_lead' => ':price pour :period. Paiement manuel par Orange Money, en attendant le paiement automatique.',
        'pay_steps' => [
            ['title' => 'Crée ton compte', 'text' => 'Fais le diagnostic gratuit et crée ton compte avec ton adresse e-mail.'],
            ['title' => 'Paie par Orange Money', 'text' => 'Envoie :price au :om.'],
            ['title' => 'Envoie ta preuve', 'text' => 'Capture d’écran ou référence du SMS de confirmation, sur WhatsApp ou avec le formulaire ci-dessous.'],
            ['title' => 'C’est activé', 'text' => 'Nous activons ton compte sous 24 h. Tu reçois un e-mail, et les examens blancs s’ouvrent.'],
        ],
        'om_label' => 'Numéro Orange Money',
        'om_name' => 'Au nom de :name',
        'amount_label' => 'Montant',
        'whatsapp_proof' => 'Envoyer ma preuve sur WhatsApp',
        'whatsapp_proof_text' => 'Bonjour Cap7, je viens de payer l’accès complet par Orange Money. Voici ma preuve. Mon e-mail de compte : ',
        'form' => [
            'title' => 'Écris-nous',
            'kind_label' => 'C’est pour…',
            'kinds' => ['payment' => 'Envoyer une preuve de paiement', 'question' => 'Poser une question'],
            'name' => 'Ton nom',
            'email' => 'L’e-mail de ton compte Cap7',
            'email_hint' => 'Nous activons le compte qui a cette adresse.',
            'email_question' => 'Ton e-mail',
            'phone' => 'Ton numéro WhatsApp',
            'phone_hint' => 'Pour te répondre plus vite.',
            'payer_phone' => 'Numéro qui a payé',
            'transaction_ref' => 'Référence de la transaction',
            'transaction_ref_hint' => 'Elle figure dans le SMS d’Orange Money.',
            'proof' => 'Capture du paiement',
            'proof_hint' => 'Image ou PDF, 5 Mo au plus.',
            'message' => 'Ton message',
            'optional' => 'facultatif',
            'submit' => 'Envoyer',
            'privacy' => 'Nous utilisons ces informations seulement pour te répondre et activer ton compte.',
            'attributes' => [
                'name' => 'nom', 'email' => 'e-mail', 'phone' => 'numéro', 'payer_phone' => 'numéro qui a payé',
                'transaction_ref' => 'référence', 'message' => 'message', 'proof' => 'capture',
            ],
        ],
        'errors_title' => 'Vérifie ces champs :',
        'sent' => [
            'payment_title' => 'Preuve reçue, merci',
            'payment' => 'Nous vérifions ton paiement et activons ton accès sous 24 heures. Tu recevras un e-mail de confirmation.',
            'question_title' => 'Message reçu, merci',
            'question' => 'Nous te répondons sous 24 heures, souvent bien plus vite.',
        ],
    ],

    'whatsapp' => [
        'open' => 'Assistant WhatsApp',
        'close' => 'Fermer l’assistant',
        'title' => 'On te répond sur WhatsApp',
        'lead' => 'Laisse ton prénom et ton numéro, choisis ton besoin : WhatsApp s’ouvre avec ton message déjà écrit.',
        'name' => 'Ton prénom',
        'phone' => 'Ton numéro WhatsApp',
        'need' => 'Ton besoin',
        'needs' => [
            'pay' => 'Payer mon accès complet',
            'question' => 'Poser une question sur Cap7',
            'advice' => 'Un conseil pour mon TCF',
        ],
        'submit' => 'Continuer sur WhatsApp',
        'prefill' => 'Bonjour Cap7, je suis :name. Je voudrais :need.',
        'attributes' => ['name' => 'prénom', 'phone' => 'numéro', 'need' => 'besoin'],
    ],

    'footer' => [
        'tagline' => 'Préparation au TCF Canada pour viser le NCLC 7, pensée pour les candidats du Cameroun.',
        'pages' => 'Pages',
        'contact' => 'Nous joindre',
        'disclaimer' => 'Cap7 est un service indépendant de préparation. Il n’est lié ni à France Éducation international, qui organise le TCF Canada, ni au gouvernement du Canada. Les scores affichés dans l’application sont des estimations.',
        'rights' => '© :year Cap7 · tcfacile.com',
    ],

    // Vrais résultats d'élèves (attestations fournies par chimi), anonymisés : aucun nom, numéro ni centre précis.
    'results' => [
        ['city' => 'Yaoundé', 'month' => 'juillet 2026', 'co' => 699, 'ce' => 699, 'eo' => 20, 'ee' => 17, 'quote' => 'Je vous remercie une fois de plus pour la formation.'],
        ['city' => 'Ngaoundéré', 'month' => 'septembre 2026', 'co' => 521, 'ce' => 646, 'eo' => 17, 'ee' => 17],
        ['city' => 'Douala', 'month' => 'octobre 2026', 'co' => 505, 'ce' => 502, 'eo' => 17, 'ee' => 13],
        ['city' => null, 'month' => null, 'co' => 524, 'ce' => 489, 'eo' => 17, 'ee' => 13],
        ['city' => null, 'month' => null, 'co' => 480, 'ce' => 646, 'eo' => 17, 'ee' => 13],
        ['city' => null, 'month' => null, 'co' => 547, 'ce' => 518, 'eo' => null, 'ee' => null],
    ],
];
