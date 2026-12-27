# Trust Learning · tcfacile.com

Plateforme de préparation au TCF Canada (puis au TEF Canada) pour les candidats qui visent le NCLC 7.

- Conception : [docs/CONCEPTION.md](docs/CONCEPTION.md) · règles de code : [CLAUDE.md](CLAUDE.md) · décisions : [docs/decisions/](docs/decisions/)
- Charte : [docs/design/tokens.json](docs/design/tokens.json) (source unique ; `frontend/scripts/tokens.mjs` en génère les variables CSS et le thème Tailwind)

## Démarrer en local

```bash
# API (Laravel 13, PHP 8.3+)
cd backend
composer install
cp .env.example .env && php artisan key:generate   # adapter DB_* (MySQL) ou DB_CONNECTION=sqlite
php artisan migrate --seed
php artisan serve                                    # http://localhost:8000

# Interface (React 19 + Vite), dans un autre terminal
cd frontend
npm ci
npm run dev                                          # http://localhost:5173/app/ (l'API est relayée vers :8000)
```

`npm run build` compile l'interface dans `backend/public/app`, servie par Laravel sous `/app`.

## Tests et qualité

| | Commande |
| --- | --- |
| Back | `cd backend && ./vendor/bin/pest && ./vendor/bin/pint --test` |
| Front | `cd frontend && npm test && npm run lint` |
| Budget JS | `cd frontend && npm run build && npm run budget` (< 150 Ko gzip) |

## Déploiement

Voir [docs/decisions/0002-deploiement-o2switch.md](docs/decisions/0002-deploiement-o2switch.md). Chaque push sur `main` compile l'app dans la branche `deploy-staging` ; le serveur o2switch la récupère seul en une minute environ.

Installation, une seule fois, depuis cPanel > Terminal :

```bash
curl -fsSL https://raw.githubusercontent.com/ChimiRonaldTchatchouang/tcf/main/deploy/setup.sh -o ~/setup-tcf.sh
bash ~/setup-tcf.sh
```
