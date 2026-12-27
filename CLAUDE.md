# Trust Learning : instructions pour Claude Code

Plateforme PWA (domaine : tcfacile.com ; marque : Trust Learning, ex-Cap7, voir docs/decisions/0014) de préparation au TCF Canada (puis TEF Canada) pour candidats camerounais visant le NCLC 7. Lis `docs/CONCEPTION.md` avant toute tâche : il fait foi sur le périmètre, les écrans, les données, l'API et le déploiement. La charte graphique est dans `docs/design/tokens.json`.

## Stack (ne pas en changer sans note dans docs/decisions/)

- `backend/` : Laravel 13 (voir docs/decisions/0001), PHP 8.3, MySQL, Sanctum, file d'attente `database`. Tests : Pest.
- `frontend/` : React 19, Vite, TypeScript strict, Tailwind v4, Radix UI, TanStack Query, Dexie, vite-plugin-pwa, react-i18next. Tests : Vitest + Testing Library ; Playwright pour les parcours.
- Production : hébergement mutualisé o2switch. **Aucun processus Node en production**, aucun worker permanent : tâches de fond via la file `database` + cron `schedule:run`. Pas de Redis, pas de Docker, pas de WebSocket.

## Commandes

- Back : `cd backend && composer install && php artisan migrate --seed && php artisan serve` ; tests `./vendor/bin/pest`
- Front : `cd frontend && npm ci && npm run dev` ; tests `npm test` ; build `npm run build`
- Lint : `npm run lint` (ESLint + Prettier), `./vendor/bin/pint`

## Règles UI (issues de la charte)

- Uniquement les tokens (`bg`, `surface`, `line`, `ink`, `ink-muted`, `accent`, `on-accent`, `accent-soft`, `sun`, états, `skill-*`, `space-*`, `radius-*`). Jamais de couleur, taille ou espacement en dur.
- Police système, corps 17 px. Chiffres des scores en `tabular-nums`.
- Une seule action principale (`accent`) par écran, bouton de 52 px, pleine largeur, en bas, à portée de pouce.
- Cibles tactiles ≥ 48 px ; focus visible ; contraste AA ; la couleur ne porte jamais seule le sens (icône + mot).
- Profondeur par les fonds (`surface`), pas par les ombres. `shadow-float` seulement pour ce qui flotte.
- Icônes Lucide, trait 1,75, 20 ou 24 px. Pas d'emoji, pas d'illustration décorative, pas de confettis.
- Mouvement ≤ 250 ms (anneau : 600 ms une fois) ; respecter `prefers-reduced-motion`.
- Sons de feedback (charte, §12 bis de CONCEPTION.md) : courts, doux, préchargés, Web Audio API ; désactivables ; jamais pendant un audio de CO, un enregistrement d'EO ou un examen blanc (sauf début, fin, 5 min restantes).
- Examen blanc = conditions authentiques : chrono officiel, audio joué une fois, pas de pause, pas de feedback avant la fin.
- Chaque écran gère : chargement (squelettes), vide, erreur réseau, hors ligne, verrouillé.
- Mobile 360 px d'abord ; vérifier 768 et 1280 px (contenu centré, 640 px max).

## Règles de contenu et de langue

- Aucun texte en dur : tout passe par `fr.json` / `en.json` (front) et `lang/` (back).
- Contenu d'examen toujours en français ; explications dans la langue de l'interface.
- Ton : tutoiement dans l'app, phrases courtes, chiffres réels, jamais « Faux ! ». Écrire « NCLC estimé ».
- Contenu 100 % original. Ne jamais copier ni reformuler de près un sujet réel du TCF ou du TEF.

## Règles de code

- Budgets : JS initial < 150 Ko compressé ; accueil interactif < 2 s en Fast 3G.
- Réponses hors ligne : `client_uuid` sur chaque réponse ; `POST /answers/batch` idempotent.
- Le webhook de paiement est la seule source de vérité d'un paiement ; vérifier la signature.
- Secrets uniquement dans `.env` (jamais commité) et les secrets GitHub. Ne jamais afficher un secret dans un log ou une PR.
- Le contenu des sessions vient de `content/` via `php artisan content:import` (validation par schéma JSON) ; jamais de contenu d'examen écrit dans le code.
- STT, TTS, IA, SMS et paiement sont derrière des interfaces (`SpeechToText`, `TextToSpeech`, `OtpSender`, `PaymentGateway`) avec une implémentation factice pour les tests.
- Le barème NCLC vit en base (`nclc_bands`), jamais en dur.
- Toute nouvelle route API a un test Pest ; tout nouvel écran a un test de rendu de ses états.
- Un jalon = une branche + une pull request + une démo sur staging (voir §14 de CONCEPTION.md).

## Déploiement

Ne jamais déployer à la main en production. `main` → GitHub Actions compile et pousse sur la branche `deploy-staging` ; sur o2switch, un cron lance `deploy/pull.sh` qui récupère la branche et exécute `deploy/activate.sh` (installation initiale : `deploy/setup.sh`, voir docs/decisions/0002). Migrations avec `--force` uniquement via ce pipeline.
