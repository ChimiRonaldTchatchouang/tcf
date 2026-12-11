# 0002 : Déploiement sur o2switch par l'API cPanel

Date : 11/12/2026. Statut : adoptée, à valider sur le compte au premier déploiement.

**Contexte.** Hébergement mutualisé o2switch (nœud `rateau`). SSH n'accepte que des adresses IP autorisées, or celles de GitHub Actions changent. L'environnement de développement de Claude ne joint pas cPanel.

**Décision.**
1. Le code est compilé dans GitHub Actions (front Vite + `composer install --no-dev`) et poussé sur la branche `deploy-staging`.
2. Le workflow appelle l'API cPanel (HTTPS, jeton d'API) : `VersionControl::update` récupère la branche dans le dépôt Git du serveur, puis `VersionControlDeployment::create` exécute `.cpanel.yml` → `activate.sh` (copie vers `~/apps/staging`, migrations, seed des données de référence, caches).
3. Le workflow manuel « Configurer o2switch » prépare le serveur une fois : sous-domaine `staging.tcfacile.com` (racine `~/apps/staging/public`), base MySQL et utilisateur, `.env` (mot de passe et `APP_KEY` générés dans le workflow, jamais affichés), clone Git, cron `schedule:run` chaque minute, AutoSSL.
4. Secrets GitHub requis : `CPANEL_HOST`, `CPANEL_USER`, `CPANEL_API_TOKEN`. Variable facultative : `STAGING_URL`.

**Conséquences.** Aucun mot de passe de base de données ne transite par le dépôt ni par le chat. Le serveur clone le dépôt en HTTPS sans identifiant : si le dépôt passe en privé, il faudra ajouter une clé de déploiement (à traiter à ce moment-là). La production (jalon J8) reprendra le même schéma avec `deploy-production` et `~/apps/production`.
