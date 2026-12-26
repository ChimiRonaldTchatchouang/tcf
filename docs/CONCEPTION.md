# Trust Learning (ex-Cap7) : document de conception (V1)

> Depuis le 26/12/2026, la marque est « Trust Learning » (docs/decisions/0014) : lire « Trust Learning » là où ce document dit « Cap7 ».

> Brief de construction pour Claude Code. Ce fichier va dans le dépôt sous `docs/CONCEPTION.md`.
> Statut : proposition du 11/12/2026, à valider par chimi. « Cap7 » est un nom de travail.
> Documents liés : charte graphique (artifact « Cap7 », tokens dans `docs/design/tokens.json`), proposition UI/UX (Claude Doc), `CLAUDE.md` à la racine.

## 1. Le produit en une page

**Quoi.** Une application web installable (PWA) de préparation au TCF Canada, puis au TEF Canada. Le candidat fait un diagnostic gratuit, reçoit une feuille de route calée sur la date de son examen officiel, s'entraîne 15 minutes par jour, passe des examens blancs en conditions authentiques et se fait corriger à l'écrit comme à l'oral par IA.

**Pour qui.** Les Camerounais (et Afrique centrale francophone) qui visent le NCLC 7 pour Entrée express, francophones et anglophones. Téléphones Android d'entrée de gamme, data mobile chère, réseau instable. Paiement en Mobile Money.

**Promesse.** « Savoir où j'en suis par rapport au NCLC 7, et quoi faire aujourd'hui. »

**Périmètre V1.**

| Inclus en V1 | Reporté en V2 |
| --- | --- |
| TCF Canada : CO, CE, EE, EO | TEF Canada |
| Diagnostic gratuit sans compte | Coaching humain, classes |
| Feuille de route personnalisée selon la date d'examen | Application Android native |
| Séance du jour, entraînement par épreuve, revue des erreurs | Compte parent dédié |
| 20 examens blancs complets par épreuve, en conditions authentiques | Parrainage, codes promo avancés |
| Correction IA de l'EE ; moteur vocal pour l'EO (dernier jalon de la V1) | Back-office complet (V1 : back-office minimal) |
| Sons de feedback (bonne / mauvaise réponse) | |
| Passes 7 / 30 / 90 jours en Mobile Money | |
| Interface FR / EN, mode hors ligne, rapport partageable | |

**Ce qui n'est pas négociable.**
- Contenu 100 % original. Aucun sujet réel du TCF ou du TEF ne doit être copié (y compris ceux du dossier Drive « Examens de TCF », qui ne servent que de repère de format).
- Aucun prélèvement automatique. Un pass s'achète, il expire, on le rachète.
- Les scores affichés sont des **estimations**, présentées comme telles.

## 2. Contraintes d'hébergement : o2switch (offre unique)

L'app est déployée sur un hébergement mutualisé o2switch (cPanel). Cela fixe l'architecture :

- **PHP est natif et fiable** sur ce type d'hébergement ; Node.js existe (outil « Setup Node.js App » de cPanel) mais le rendu serveur (SSR) y est fragile et la compilation côté serveur gourmande. **Décision : pas de Node en production.** Le front est compilé en fichiers statiques ailleurs (CI) ; le serveur ne fait tourner que PHP.
- **Base de données : MySQL / MariaDB** créée depuis cPanel.
- **Pas de processus permanent** (pas de worker qui tourne en continu). Les tâches de fond passent par une **file d'attente en base** vidée par une **tâche cron** chaque minute.
- **Stockage des fichiers** (audios, exports) sur le disque du compte, servis par Apache avec un cache long.
- **HTTPS** par le certificat gratuit (AutoSSL / Let's Encrypt) de cPanel.
- **Accès SSH** : sur o2switch, il faut autoriser l'adresse IP qui se connecte (outil « Autorisation SSH » de cPanel). Les machines d'intégration continue changent d'IP : le déploiement automatique ne doit donc pas dépendre de SSH (voir §11). À vérifier sur le compte.

## 3. Architecture technique

```
Téléphone (PWA)                          o2switch (Apache + PHP 8.3 + MySQL)
┌──────────────────────────┐             ┌────────────────────────────────────┐
│ React + Vite (statique)  │  HTTPS JSON │ Laravel (API /api/*)                │
│ Service worker (Workbox) │ ──────────► │  ├─ Auth (Sanctum, cookie)          │
│ IndexedDB (Dexie)        │             │  ├─ Exercices, examens, scores      │
│  ├─ réponses en attente  │ ◄────────── │  ├─ Correction EE/EO → API Claude   │
│  └─ audios téléchargés   │             │  ├─ Paiements → agrégateur MoMo     │
└──────────────────────────┘             │  └─ File d'attente (table jobs)     │
                                         │ Cron : schedule:run chaque minute   │
                                         │ storage/ : audios, rapports         │
                                         └────────────────────────────────────┘
```

| Couche | Choix | Pourquoi |
| --- | --- | --- |
| Front | React 19, Vite, TypeScript strict, React Router | Fichiers statiques, rapides, aucune dépendance Node en prod |
| Style | Tailwind CSS v4 alimenté par les tokens de la charte | Une seule source de vérité visuelle |
| Composants | Radix UI (primitives accessibles) + composants maison | Accessibilité sans style imposé |
| Données front | TanStack Query ; Dexie (IndexedDB) pour l'hors ligne | Cache, reprise après coupure |
| PWA | vite-plugin-pwa (Workbox) | Installation, cache des écrans et des audios |
| i18n | react-i18next, `fr.json` / `en.json` ; Laravel lang files côté API | FR + EN |
| Back | Laravel 12, PHP 8.3 | Natif sur o2switch, mûr, file d'attente et cron intégrés |
| Auth | Laravel Sanctum (session cookie, même domaine) | Pas de jeton à stocker côté client |
| Base | MySQL / MariaDB | Fournie par cPanel |
| IA | API Claude (Anthropic) appelée depuis Laravel | Correction EE en JSON structuré |
| Paiement | Agrégateur camerounais MTN MoMo + Orange Money (NotchPay, CinetPay ou Campay : à comparer) | Pas de carte requise |
| Voix (EO) | Transcription (STT) + synthèse vocale (TTS) derrière des interfaces, examinateur joué par Claude | Oral tour par tour, compatible PHP |
| SMS | Fournisseur d'OTP (à choisir) derrière une interface `OtpSender` | Remplaçable (SMS ou WhatsApp) |
| Tests | Vitest + Testing Library (front), Pest (back), Playwright (parcours clés) | |
| CI/CD | GitHub Actions | Compile et déploie |

**Un seul domaine** (ex. `app.cap7.cm`, à définir) : Laravel sert l'API sous `/api`, les pages publiques sous `/` et l'app compilée sous `/app`. Même origine, donc pas de CORS et cookies simples.

### Structure du dépôt

```
cap7/
├─ CLAUDE.md
├─ docs/
│  ├─ CONCEPTION.md            ← ce fichier
│  ├─ design/tokens.json       ← copie des tokens de la charte
│  └─ decisions/               ← une note par décision (ADR)
├─ backend/                    ← Laravel
│  ├─ app/{Models,Http,Services,Jobs}
│  ├─ database/{migrations,seeders}
│  ├─ resources/views/         ← pages publiques (Blade) : accueil, tarifs, CGU
│  └─ tests/
├─ frontend/                   ← React + Vite
│  ├─ src/{app,screens,components,features,lib,i18n,styles}
│  └─ tests/
├─ content/                    ← banque de questions (JSON/YAML), audios sources
├─ .github/workflows/          ← ci.yml, deploy.yml
└─ .cpanel.yml                 ← étapes de déploiement côté serveur
```

## 4. Les examens : ce que l'app doit reproduire

Format TCF Canada (à revérifier sur le site de France Éducation international avant de produire le contenu) :

| Épreuve | Format | Durée | Notation |
| --- | --- | --- | --- |
| Compréhension orale (CO) | 39 QCM, difficulté croissante A1 → C2, chaque audio entendu une fois | 35 min | 0 à 699 |
| Compréhension écrite (CE) | 39 QCM, difficulté croissante | 60 min | 0 à 699 |
| Expression écrite (EE) | 3 tâches | 60 min | 0 à 20 |
| Expression orale (EO) | 3 tâches avec examinateur | 12 min environ | 0 à 20 |

Équivalence officielle TCF Canada → NCLC ([IRCC](https://www.canada.ca/fr/immigration-refugies-citoyennete/services/etudier-canada/travail/apres-obtention-diplome/admissibilite/resultats-linguistique.html)) :

| NCLC | CE | CO | EE | EO |
| --- | --- | --- | --- | --- |
| 10 | 549-699 | 549-699 | 16-20 | 16-20 |
| 9 | 524-548 | 523-548 | 14-15 | 14-15 |
| 8 | 499-523 | 503-522 | 12-13 | 12-13 |
| 7 | 453-498 | 458-502 | 10-11 | 10-11 |
| 6 | 406-452 | 398-457 | 7-9 | 7-9 |
| 5 | 375-405 | 369-397 | 6 | 6 |
| 4 | 342-374 | 331-368 | 4-5 | 4-5 |

Ce tableau est stocké en base (table `nclc_bands`), pas en dur : IRCC peut le modifier. Le tableau TEF Canada est ajouté en V2 ([IRCC, tableaux d'équivalence](https://www.canada.ca/fr/immigration-refugies-citoyennete/organisation/publications-guides/bulletins-guides-operationnels/exigences-normalisees/exigences-linguistiques/tableaux-equivalences-resultats-tests.html)).

### Estimation du score (non officielle)

- Chaque question porte un **niveau CECR** (A1 à C2) et un **poids** en points. Le score d'un examen blanc = somme des poids des bonnes réponses, ramenée sur 699. Les poids par niveau sont stockés en configuration et seront calibrés avec les premiers utilisateurs ayant passé le vrai test.
- Le **NCLC estimé** d'une épreuve = bande correspondant à la moyenne pondérée des 3 derniers examens blancs (le plus récent pèse 50 %), ou au diagnostic s'il n'y en a pas.
- Les séances d'entraînement ajustent l'estimation de façon légère (taux de réussite par niveau sur les 100 dernières réponses).
- L'interface écrit toujours « NCLC estimé » et donne une fourchette.

## 5. Parcours utilisateur

1. **Découverte** : pages publiques (Blade, SEO) → « Commencer mon diagnostic gratuit ».
2. **Diagnostic sans compte** (20 min) : objectif et **date de l'examen officiel** → 10 CO + 10 CE adaptatifs + 1 mini-EE (80 à 120 mots) + 1 question orale enregistrée (facultative) → résultat et feuille de route (§10 bis). Les réponses sont gardées dans le navigateur.
3. **Compte** : numéro de téléphone + code reçu par SMS + mot de passe. Le diagnostic est rattaché au compte.
4. **Boucle quotidienne** : accueil → séance du jour (15 min) → bilan → accueil.
5. **Examen blanc** : proposé chaque semaine sur l'accueil.
6. **Paiement** : quand l'essai gratuit est épuisé (proposition : 3 séances + 1 correction EE) ou qu'un contenu verrouillé est ouvert.
7. **Partage** : rapport de progression par lien (lecture seule, expirant) envoyé sur WhatsApp.

## 6. Écrans V1 et critères d'acceptation

Navigation : 4 onglets en bas (Accueil, S'entraîner, Examens, Profil) ; sur ordinateur, colonne à gauche et contenu centré de 640 px max. Chaque écran gère 5 états : chargement (squelettes), vide, erreur réseau (« Réessayer »), hors ligne (bandeau), verrouillé (aperçu + offre).

| # | Écran | Route | Critères d'acceptation |
| --- | --- | --- | --- |
| 1 | Bienvenue | `/app/bienvenue` | Choix FR/EN mémorisé ; un seul bouton principal ; charge en < 2 s en 3G simulée |
| 2 | Objectif | `/app/objectif` | Examen (TEF grisé « bientôt »), date prévue, NCLC visé (défaut 7), minutes/jour (10/20/30) |
| 3 | Diagnostic | `/app/diagnostic` | 21 items ; reprise exacte après fermeture de l'app ; pas de chrono visible ; audio jouable 2 fois en diagnostic |
| 4 | Résultat | `/app/diagnostic/resultat` | NCLC estimé par épreuve + fourchette ; écart au NCLC visé ; nombre de semaines proposé ; bouton « Créer mon compte » |
| 5 | Inscription / connexion | `/app/compte` | Numéro au format camerounais (+237) par défaut, autres indicatifs possibles ; code à 6 chiffres ; renvoi possible après 60 s ; 5 essais max |
| 6 | Accueil | `/app` | Carte séance du jour en premier ; 3 anneaux CO/CE/EE ; série de jours ; prochain examen blanc ; statut du pass |
| 7 | S'entraîner | `/app/entrainement` | Liste par épreuve et par niveau ; « Erreurs à revoir » (répétition espacée : J+1, J+3, J+7) |
| 8 | Séance | `/app/seance/:id` | Feedback immédiat (juste/faux + explication + règle) ; vitesse audio 0,75x/1x ; fonctionne hors ligne si préchargée |
| 9 | Bilan de séance | `/app/seance/:id/bilan` | Score, temps, erreurs, effet sur le NCLC estimé (± points) |
| 10 | Examen blanc | `/app/examen/:id/:epreuve` | Conditions authentiques : chrono officiel, audio entendu une seule fois, aucune pause, ordre des questions imposé, aucun feedback ni son de réponse avant la fin ; plein écran conseillé ; sauvegarde locale à chaque réponse ; soumission différée si hors ligne |
| 11 | Résultats d'examen | `/app/examen/:id/resultats` | Score /699 et NCLC par épreuve ; réussite par niveau A1-C2 ; comparaison avec l'examen précédent |
| 12 | Expression écrite | `/app/ee/:tache` | Compteur de mots avec bornes de la tâche ; brouillon sauvegardé ; correction rendue en < 60 s ou notification |
| 12 bis | Expression orale | `/app/eo/:session/:tache` | Autorisation micro expliquée avant la demande ; temps de préparation puis de parole affichés ; examinateur vocal ; correction en < 90 s |
| 12 ter | Feuille de route | `/app/feuille-de-route` | Semaines jusqu'à l'examen, objectif de chaque semaine, examens blancs planifiés ; recalculée après chaque examen blanc |
| 13 | Offres | `/app/offres` (feuille modale) | 3 passes en FCFA ; comparatif ; moyen de paiement ; jamais de prélèvement automatique |
| 14 | Paiement | `/app/paiement/:id` | Statut en direct (en attente → confirmé / échoué) ; reçu par SMS ou email ; pass actif dès la confirmation |
| 15 | Profil | `/app/profil` | Courbe NCLC dans le temps ; pass et historique d'achats ; langue ; lien de rapport ; suppression du compte |
| 16 | Rapport partagé | `/r/:token` (public) | Lecture seule, sans données personnelles hormis le prénom ; expire après 30 jours |

## 7. Modèle de données (MySQL)

```
users            id, phone (unique), phone_verified_at, password, first_name, locale (fr|en),
                 target_exam (tcf|tef), target_nclc (default 7), exam_date, minutes_per_day,
                 created_at, deleted_at
otp_codes        id, phone, code_hash, attempts, expires_at
passes           id, user_id, plan (d7|d30|d90), starts_at, ends_at, payment_id
payments         id, user_id, plan, amount_xaf, provider, provider_ref, method (mtn|orange|card),
                 status (pending|succeeded|failed|expired), raw_webhook (json), created_at
skills           code (co|ce|ee|eo), name_fr, name_en
questions        id, skill_code, cefr_level (A1..C2), weight, stem_fr, explanation_fr, explanation_en,
                 rule_fr, rule_en, audio_path, audio_seconds, passage_text, status (draft|published),
                 author, created_at
choices          id, question_id, label (A..D), text, is_correct
ee_tasks         id, task_no (1|2|3), prompt_fr, min_words, max_words, cefr_target, rubric_version
sessions         id, user_id, kind (diagnostic|daily|practice|review), skill_code, started_at, ended_at
answers          id, session_id|exam_attempt_id, question_id, choice_id, is_correct, ms_spent,
                 answered_at, client_uuid (unique, idempotence hors ligne)
exam_attempts    id, user_id, exam_session_id, skill_code, started_at, submitted_at, raw_score,
                 scaled_score, nclc
ee_submissions   id, user_id, ee_task_id, context (practice|exam), text, word_count, status
                 (queued|grading|done|failed), score_20, nclc, feedback_json, model, created_at
review_queue     user_id, question_id, due_at, interval_days
nclc_bands       exam (tcf|tef), skill_code, nclc, min_score, max_score
nclc_estimates   user_id, skill_code, nclc, score_low, score_high, computed_at
share_links      id, user_id, token, expires_at
exam_sessions    id (ex. tcf-ce-s01), exam, skill_code, number (1..20), title, duration_seconds,
                 calibration_json, status (draft|reviewed|published), content_version
                 (remplace mock_exams / mock_exam_items : une session = un examen blanc d'une épreuve)
eo_tasks         id, exam_session_id, task_no, kind, prep_seconds, speak_seconds, prompt_fr,
                 examiner_script_json, rubric_version
eo_submissions   id, user_id, eo_task_id, context, audio_path, transcript, turns_json, status,
                 score_20, nclc, feedback_json, stt_provider, model, created_at
study_plans      id, user_id, exam_date, target_nclc, start_nclc_json, weeks, status, generated_at
plan_weeks       id, study_plan_id, week_no, starts_on, phase, focus_skills, goal_text_fr, goal_text_en
plan_items       id, plan_week_id, kind (daily|mock_exam|ee|eo|review), skill_code,
                 exam_session_id, due_on, done_at
user_settings    user_id, sounds_enabled (default true), haptics_enabled (default true), audio_speed
jobs / failed_jobs   (Laravel)
```

## 8. API (préfixe `/api/v1`, JSON)

| Méthode et route | Rôle |
| --- | --- |
| `POST /auth/otp` | Envoie un code au numéro (limite : 3 par heure et par numéro) |
| `POST /auth/register` | Numéro + code + mot de passe + données du diagnostic local |
| `POST /auth/login`, `POST /auth/logout` | Session Sanctum |
| `GET /me`, `PATCH /me` | Profil, langue, objectif |
| `POST /diagnostic/items` | Prochain lot d'items adaptatifs (fonctionne sans compte) |
| `GET /home` | Tout l'accueil en un appel : séance du jour, anneaux, série, pass |
| `POST /sessions`, `GET /sessions/{id}` | Crée / lit une séance (questions + audios à précharger) |
| `POST /answers/batch` | Envoie des réponses (idempotent par `client_uuid`, pour l'hors ligne) |
| `GET /review` | Erreurs à revoir aujourd'hui |
| `GET /exam-sessions?skill=co`, `POST /exam-attempts`, `POST /exam-attempts/{id}/submit` | Examens blancs (20 sessions par épreuve) |
| `GET /exam-attempts/{id}/results` | Résultats détaillés |
| `POST /ee/submissions`, `GET /ee/submissions/{id}` | Dépôt et suivi d'une correction EE |
| `POST /eo/turns` | Un tour d'oral : audio → transcription → réplique de l'examinateur (texte + audio) |
| `POST /eo/submissions`, `GET /eo/submissions/{id}` | Fin d'une tâche d'EO et sa correction |
| `GET /study-plan`, `POST /study-plan/regenerate` | Feuille de route et recalcul |
| `GET /plans`, `POST /payments`, `GET /payments/{id}` | Offres, initiation et suivi de paiement |
| `POST /webhooks/payments/{provider}` | Confirmation par l'agrégateur (signature vérifiée) |
| `POST /share-links`, `GET /public/reports/{token}` | Rapport partagé |
| `DELETE /me` | Suppression du compte et des données |

Contenu verrouillé : l'API renvoie `402` avec `{ "reason": "pass_required" }` ; le front ouvre la feuille Offres.

## 9. Correction de l'expression écrite par IA

1. Le front envoie le texte → `ee_submissions` en `queued` → job `GradeEeSubmission`.
2. Le job appelle l'API Claude (modèle configurable par `ANTHROPIC_MODEL`, timeout 60 s, 2 essais) avec : la consigne, les bornes de mots, la grille d'évaluation de la tâche (versionnée dans `content/rubrics/`), le texte.
3. Réponse exigée en JSON validé par un schéma : `score_20`, `criteria` (adéquation à la tâche, cohérence, lexique, morphosyntaxe : note et commentaire chacun), `annotations` (extrait, problème, correction, règle), `improved_version`, `next_steps` (3 conseils).
4. Échec ou JSON invalide → `failed`, message clair et correction non décomptée du quota.
5. Coûts : 1 appel par soumission ; plafond quotidien par utilisateur en configuration ; journal des coûts.
6. Le texte de l'utilisateur n'est jamais réutilisé pour autre chose que sa correction.

## 9 bis. Moteur vocal pour l'expression orale

L'EO du TCF se passe face à un examinateur. L'app le simule tour par tour, ce qui fonctionne en requête/réponse sur o2switch (pas de streaming temps réel nécessaire).

1. **Consigne** : l'examinateur « parle » par un audio pré-enregistré ou synthétisé (TTS français) ; le texte s'affiche aussi.
2. **Préparation** : compte à rebours de la tâche (ex. 2 min pour la tâche 2), prise de notes possible.
3. **Prise de parole** : enregistrement par `MediaRecorder` (Opus, mono). Indicateur de niveau sonore, temps restant, arrêt automatique en fin de temps.
4. **Interaction (tâche 2)** : à chaque tour, l'audio est envoyé → transcription (STT) → Claude joue l'examinateur et répond selon la fiche de rôle de la tâche → réponse lue en TTS. Latence cible < 4 s par tour ; un message « L'examinateur réfléchit… » couvre l'attente.
5. **Correction** : transcription complète + durées + fiche de la tâche → Claude → JSON (`score_20`, critères, extraits annotés, prononciation signalée seulement si le STT donne une confiance faible, 3 conseils). L'audio est gardé 30 jours puis supprimé.

Fournisseurs derrière deux interfaces, choisis au jalon J8 en comparant qualité du français africain, prix et latence : `SpeechToText` (ex. Whisper d'OpenAI, Deepgram, Google) et `TextToSpeech` (ex. Google, Azure, ElevenLabs). Hors ligne : l'EO n'est pas disponible, l'écran le dit.

## 10. Paiement

> **En attendant l'agrégateur (ADR 0009)** : offre unique de 3 000 FCFA pour 1 mois, payée par Orange Money, preuve par WhatsApp ou formulaire, accès activé par l'admin (« Demandes »). Diagnostic et entraînement gratuits ; examens blancs verrouillés sans accès.

- Passes : 7 jours 2 000 FCFA, 30 jours 10 000 FCFA, 90 jours 25 000 FCFA (prix en configuration, non validés).
- Flux : `POST /payments` → l'agrégateur déclenche la demande sur le téléphone (USSD push) → l'écran Paiement interroge `GET /payments/{id}` toutes les 3 s pendant 2 min → le webhook confirme → le pass est créé (prolonge le pass actif s'il y en a un) → reçu envoyé.
- Le webhook est la seule source de vérité ; vérification de signature ; idempotence par `provider_ref`.
- Paiement resté `pending` plus de 15 min → `expired` (tâche planifiée).

## 10 bis. Feuille de route personnalisée

Générée à la fin du diagnostic, recalculée après chaque examen blanc ou changement de date.

- **Entrées** : date de l'examen officiel, NCLC visé par épreuve (défaut 7), NCLC estimé par épreuve, minutes par jour.
- **Phases**, réparties sur les semaines restantes : Fondations (30 %, points faibles du diagnostic) → Consolidation (40 %, séances mixtes, 1 examen blanc par semaine) → Simulation (20 %, 2 examens blancs complets par semaine) → Dernière ligne droite (dernière semaine : révision des erreurs, 1 examen blanc à J-4, repos la veille).
- **Priorité** : chaque semaine cible les épreuves au plus grand écart au NCLC visé.
- **Examens blancs** : les 20 sessions de chaque épreuve sont planifiées dans l'ordre de difficulté ; si le temps manque, on saute les premières.
- **Honnêteté** : si l'écart est irréaliste pour la date (règle de calibrage à fixer, ex. plus d'un NCLC par mois), l'app le dit et propose un objectif intermédiaire ou un report, sans culpabiliser.
- Les règles sont dans un service `PlanGenerator` testé unitairement ; leurs paramètres sont en configuration.

## 11. Déploiement sur o2switch

**Principe : on compile dans GitHub Actions, le serveur ne fait que récupérer et activer.**

1. `ci.yml` (chaque push et pull request) : lint, tests front et back, build.
2. `deploy.yml` (push sur `main`) :
   - compile le front (`npm ci && npm run build`) et installe le back (`composer install --no-dev --optimize-autoloader`) ;
   - pousse le résultat compilé sur une branche `deploy` ;
   - appelle l'API cPanel (UAPI, HTTPS, jeton API) pour que le dépôt Git du serveur récupère la branche `deploy` puis lance son déploiement. Ce mécanisme ne dépend pas de l'adresse IP. À tester sur le compte avant de s'y fier.
3. `.cpanel.yml` (exécuté par cPanel) : copie vers le dossier de l'app, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`, lien `storage`.
4. Cron cPanel : `* * * * * php /home/<user>/cap7/backend/artisan schedule:run` (le planificateur lance `queue:work --stop-when-empty` et les tâches d'expiration).
5. Racine web du domaine pointée sur `backend/public`.

Environnements : `staging` (sous-domaine, branche `deploy-staging`) puis `production`. Secrets uniquement dans les secrets GitHub et le `.env` du serveur, jamais dans le dépôt.

## 12. Performance, hors ligne, sécurité

- **Budgets** : JS initial < 150 Ko compressé ; accueil interactif < 2 s en « Fast 3G » ; Lighthouse ≥ 90 (performance, accessibilité, bonnes pratiques).
- **Audio** : AAC/Opus mono 48 kb/s ; préchargement de la séance du jour en Wi-Fi ; bouton « Télécharger pour hors ligne ».
- **Sons et vibrations** : voir §12 bis.
- **Hors ligne** : les écrans et la séance préchargée fonctionnent sans réseau ; réponses en IndexedDB puis `POST /answers/batch` au retour du réseau.
- **Sécurité** : mots de passe hachés (bcrypt) ; limites de débit sur OTP, connexion, correction EE ; protection CSRF Sanctum ; validation stricte des entrées ; signatures des webhooks ; journaux sans données personnelles ; suppression de compte réelle.
- **Données personnelles** : collecte minimale (numéro, prénom) ; politique de confidentialité ; conformité à la loi camerounaise sur la protection des données à vérifier avec un juriste.

## 12 bis. Sons de feedback

Les sons font partie du design, au même titre que les couleurs ; ils suivent les principes de la charte (calmes, précis, bienveillants).

| Événement | Son | Vibration (Android) | Où |
| --- | --- | --- | --- |
| Bonne réponse | Deux notes montantes, claires, 180 ms | 1 impulsion courte (15 ms) | Entraînement, diagnostic |
| Mauvaise réponse | Une note grave et douce, 200 ms, jamais un buzzer | 2 impulsions courtes | Entraînement, diagnostic |
| Série terminée / objectif atteint | Accord bref, 400 ms | aucune | Bilan de séance |
| Début / fin d'épreuve | Tonalité neutre, 300 ms | aucune | Examen blanc |
| 5 minutes restantes | Tonalité neutre unique | 1 impulsion | Examen blanc |

Règles : **aucun son de bonne ou mauvaise réponse pendant un examen blanc** (conditions authentiques) ; aucun son pendant la lecture d'un audio de CO ou l'enregistrement de l'EO ; volume bas et mixé à -18 LUFS environ ; fichiers < 15 Ko préchargés et joués par la Web Audio API ; activés par défaut, désactivables dans Profil (`sounds_enabled`, `haptics_enabled`) ; le son ne porte jamais seul le sens (couleur, icône et mot l'accompagnent). Les sons sont créés pour Cap7 (ou sous licence libre de droits documentée), jamais repris d'une autre application.

## 13. Mesures

Événements suivis (outil respectueux de la vie privée, ex. Plausible ou Matomo auto-hébergé sur o2switch) : `diagnostic_started`, `diagnostic_completed`, `account_created`, `session_completed`, `mock_exam_completed`, `ee_submitted`, `paywall_shown`, `payment_started`, `payment_succeeded`. Cibles V1 : voir la proposition UI/UX.

## 14. Plan de construction (jalons)

Chaque jalon = une branche, une pull request, une démo sur `staging`.

| Jalon | Contenu | Fini quand |
| --- | --- | --- |
| J0 Fondations | Dépôt, Laravel + React, tokens → Tailwind, catalogue de composants, CI, déploiement staging | Page catalogue visible sur staging |
| J1 Diagnostic | Écrans 1 à 4, banque de 60 questions de démo, estimation NCLC, feuille de route, sons de feedback | Diagnostic complet sans compte, en FR et EN, avec feuille de route |
| J2 Compte et accueil | OTP, inscription, accueil, profil | Un testeur crée un compte depuis son téléphone |
| J3 Entraînement | Séances, feedback, bilan, révision espacée, hors ligne | Une séance se termine en mode avion |
| J4 Examens blancs | Import des sessions (`content:import`), examen authentique CO/CE, résultats | Les 20 sessions CO et CE importées et jouables |
| J5 Expression écrite | 3 tâches, correction IA, file d'attente | Correction rendue en < 60 s sur staging |
| J6 Paiement | Offres, agrégateur en sandbox, passes, reçus | Paiement test MTN et Orange confirmé par webhook |
| J7 Expression orale | Moteur vocal (STT, TTS, examinateur IA), 20 sessions EO | Une session EO complète corrigée sur staging |
| J8 Lancement | Pages publiques, rapport partagé, mesures, tests avec 5 utilisateurs, production | Bêta ouverte |

## 15. Contenu : format des sessions d'examen

Le contenu est produit à part (thread « Créer les 20 sessions d'examen TCF ») et chargé par `php artisan content:import`, qui valide chaque fichier contre un schéma JSON (`content/schema/*.schema.json`) et refuse tout fichier invalide.

**Volume V1 : 20 sessions complètes par épreuve** (CO, CE, EE, EO), soit 80 examens blancs, plus une banque d'entraînement. Chaque session reproduit une vraie session du TCF Canada : même nombre de questions, même progression de difficulté, mêmes durées. Les sujets sont **originaux**, inspirés du format et du niveau des examens existants, jamais copiés.

```
content/
├─ schema/                session.schema.json, question.schema.json, ee-task.schema.json, eo-task.schema.json
├─ sessions/tcf/
│  ├─ co/session-01.json … session-20.json
│  ├─ ce/session-01.json … session-20.json
│  ├─ ee/session-01.json … session-20.json
│  └─ eo/session-01.json … session-20.json
├─ practice/              questions d'entraînement, même format que les items
├─ audio/co/              tcf-co-s01-q01.m4a …
├─ audio/eo/              consignes et voix de l'examinateur
└─ rubrics/               grilles EE et EO versionnées
```

**Session CO ou CE** (39 items, difficulté croissante) :

```json
{
  "id": "tcf-ce-s01",
  "exam": "tcf_canada",
  "skill": "ce",
  "number": 1,
  "duration_seconds": 3600,
  "content_version": 1,
  "status": "draft",
  "calibration": {
    "cefr_distribution": { "A1": 4, "A2": 6, "B1": 9, "B2": 10, "C1": 6, "C2": 4 },
    "weights": { "A1": 3, "A2": 9, "B1": 15, "B2": 21, "C1": 26, "C2": 33 },
    "difficulty_rank": 1,
    "notes": "Barème approché, non officiel (total 699) ; voir §4"
  },
  "items": [
    {
      "id": "tcf-ce-s01-q01",
      "position": 1,
      "cefr": "A1",
      "weight": 3,
      "document": { "kind": "affiche", "text": "...", "image": null },
      "audio": null,
      "stem": "...",
      "choices": [ { "label": "A", "text": "..." }, { "label": "B", "text": "..." },
                   { "label": "C", "text": "..." }, { "label": "D", "text": "..." } ],
      "answer": "B",
      "explanation_fr": "...",
      "explanation_en": "...",
      "rule_fr": "...",
      "tags": ["vie_quotidienne", "inference"],
      "author": "...",
      "review_status": "to_review"
    }
  ]
}
```

En CO, `document` est `null` et `audio` vaut `{ "file": "audio/co/tcf-co-s01-q01.m4a", "seconds": 24, "transcript": "...", "speakers": 2, "accents": ["fr-FR"], "plays": 1 }`. La transcription n'est montrée qu'après correction.

**Session EE** (3 tâches, 60 min) : `tasks[]` avec `task_no`, `prompt_fr`, `documents` (tâche 3 : deux documents à comparer), `min_words`, `max_words`, `cefr_target`, `model_answer_fr`, `rubric_id`.

**Session EO** (3 tâches, environ 12 min) : `tasks[]` avec `task_no`, `kind` (`entretien_dirige`, `interaction`, `point_de_vue`), `prep_seconds`, `speak_seconds`, `prompt_fr`, `examiner` (`opening_fr`, `role_card_fr` pour l'interaction, `follow_ups_fr[]`, `audio_files[]`), `cefr_target`, `rubric_id`.

**Champs complémentaires** (retenus avec le fil de production du contenu ; tous à inclure dans les schémas) :

- Session : `title`, `modes` (entraînement / examen), `nclc_bands`, `calibration.weights`, `audio_rules`.
- Item : `nclc_hint` (ex. « NCLC 5-6 ») ; `choices_spoken` (CO questions 1 à 10 : les propositions sont seulement entendues, pas affichées) ; `document.title`, `document.source` ; en CO questions 1 à 4, `document` = `{ "kind": "image", "image": { "file", "description" } }`.
- Audio : `script[]` (`{ "voix": "F1|F2|H1|H2|N", "texte" }`, pour générer l'audio en TTS), `context`, `ambiance`.
- Tâche EE : `genre`, `split_hint_fr`, `expected_points_fr[]`, `useful_expressions_fr[]`, `model_answer_words`.
- Tâche EO : `name_fr`, `expected_points_fr[]`, `useful_expressions_fr[]`.
- `explanation_en` vaut `null` en V1 ; une passe de traduction le remplira (l'app affiche alors l'explication en français).

Bornes retenues : EE tâche 1 de 60 à 120 mots, tâche 2 de 120 à 150, tâche 3 de 120 à 180 ; EO tâche 1 120 s sans préparation, tâche 2 330 s avec 120 s de préparation, tâche 3 270 s sans préparation. Production du contenu : `/mnt/project-files/contenu-tcf/content/`.

Les poids, la distribution par niveau et les bornes de mots / durées des tâches sont à vérifier sur la documentation officielle de France Éducation international avant production ; ce sont des champs, pas des constantes de code.

## 16. Questions ouvertes

- Nom définitif et domaine.
- Budget et délai V1 (hypothèse : 1,5 M FCFA, 3 mois).
- Agrégateur de paiement et fournisseur SMS.
- Qui relit le contenu pédagogique (un enseignant de FLE est recommandé avant publication).
- Fournisseurs de transcription (STT) et de synthèse vocale (TTS) pour l'EO.
- Prix et durée de l'essai gratuit.
