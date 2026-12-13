# 0002 : Déploiement sur o2switch par récupération côté serveur

Date : 11/12/2026. Statut : adoptée, à valider au premier déploiement.

**Contexte.** Hébergement mutualisé o2switch (nœud `rateau`). SSH n'accepte que des adresses IP autorisées (5 au plus), or celles de GitHub Actions changent. Les jetons d'API cPanel sont « expérimentaux » chez o2switch et la création n'est pas proposée sur ce compte. L'environnement de développement de Claude ne joint pas cPanel.

**Décision : le serveur va chercher le code ; rien n'entre sur le serveur.**
1. GitHub Actions compile (front Vite + `composer install --no-dev`) et pousse le résultat sur la branche `deploy-staging` (`deploy.yml`).
2. Sur o2switch, une tâche cron lance chaque minute `pull.sh` : si `deploy-staging` a changé, `git reset` puis `activate.sh` (copie vers `~/apps/staging`, migrations, seed des données de référence, `optimize`). Verrou `flock` contre les chevauchements, journal dans `~/logs/cap7-deploy-<staging|production>.log` (un par environnement depuis que la production existe).
3. `deploy/setup.sh`, lancé une seule fois depuis cPanel > Terminal (ou SSH), prépare tout avec l'outil `uapi` du compte, sans jeton : sous-domaine `staging.tcfacile.com` (racine `~/apps/staging/public`), base MySQL et utilisateur, `.env` (mot de passe et `APP_KEY` générés sur place, jamais affichés), clone de la branche, cron (`pull.sh` et `schedule:run`), AutoSSL. Il est idempotent.

**Conséquences.** Aucun secret GitHub nécessaire pour le staging. Délai de mise en ligne : environ une minute après la fin du build. Si le dépôt passe en privé, `setup.sh` crée une clé de déploiement en lecture seule et affiche la clé publique à ajouter dans GitHub > Deploy keys. La production (J8) reprendra le même schéma avec `deploy-production` et `~/apps/production`.
