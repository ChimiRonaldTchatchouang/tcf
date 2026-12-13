# 0010 : Production sur tcfacile.com, même mécanique que le staging

Date : 13/12/2026. Statut : accepté (demande de Chimi : « déploie sur le nom de domaine »).

**Décision.**
- Même principe que l'ADR 0002 : GitHub Actions compile, pousse une branche compilée, le serveur la récupère seul par cron. Rien n'entre sur le serveur.
- Le staging suit `main` automatiquement (branche `deploy-staging`). La production ne bouge que sur demande : Actions > Déploiement > Run workflow, cible `production`, qui pousse `deploy-production`. On met donc en production une version déjà vue sur le staging.
- Installation unique : `bash ~/setup-tcf.sh production`. Le script crée :
  - le dossier `~/apps/production` et une base séparée `<compte>_cap7prod` ;
  - un `.env` de production (`APP_ENV=production`, donc pas de `debug_code` pour l'OTP ni de correction factice), dont le mot de passe et `APP_KEY` sont générés sur place ;
  - la reprise, sans les afficher, des réglages e-mail (Resend), contact et paiement du staging ;
  - la tâche cron de la production.
- Racine du site : l'ancien dossier racine de `tcfacile.com` est mis de côté (`…avant-cap7-<date>`) et remplacé par un lien vers `~/apps/production/public`. On peut donc revenir en arrière en remettant le dossier.
- `.htaccess` : `www.` est redirigé vers le domaine nu et HTTP vers HTTPS, pour une seule adresse et des cookies de session sûrs. Hors production, `robots.txt` interdit l'indexation (le staging n'est pas référencé).

**Conséquences.** Deux bases indépendantes : les comptes du staging ne passent pas en production. Le premier admin de production se crée après l'inscription, avec `artisan cap7:admin`. La clé IA n'est pas branchée et le paiement reste manuel (ADR 0009).
