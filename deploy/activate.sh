#!/usr/bin/env bash
# Copie la version compilée dans le dossier de l'app puis lance migrations et caches.
# Lancé par .cpanel.yml depuis la racine du dépôt cloné sur o2switch.
set -euo pipefail

APP_DIR=${APP_DIR:?APP_DIR manquant}
LOG="$HOME/logs/cap7-deploy.log"
mkdir -p "$(dirname "$LOG")" "$APP_DIR"
exec >>"$LOG" 2>&1
echo "=== $(date -Is) déploiement $(cat REVISION 2>/dev/null || echo '?') vers $APP_DIR"

# PHP 8.3 ou plus récent (chemins CloudLinux d'o2switch, puis PHP par défaut).
PHP=""
for candidate in /opt/alt/php85/usr/bin/php /opt/alt/php84/usr/bin/php /opt/alt/php83/usr/bin/php /usr/local/bin/php /usr/bin/php; do
  if [ -x "$candidate" ] && "$candidate" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then
    PHP=$candidate
    break
  fi
done
[ -n "$PHP" ] || { echo "Aucun PHP >= 8.3 trouvé"; exit 1; }
echo "PHP : $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

[ -f "$APP_DIR/.env" ] || { echo "Fichier $APP_DIR/.env absent : lancer d'abord le workflow « Configurer o2switch »"; exit 1; }

# Code : remplacé ; .env et storage/ : conservés.
rsync -a --delete --exclude '.env' --exclude '.php-bin' --exclude 'storage/' backend/ "$APP_DIR/"
rsync -a --ignore-existing backend/storage/ "$APP_DIR/storage/"
cp REVISION "$APP_DIR/REVISION"
# Chemin du PHP retenu, réutilisé par la tâche cron.
echo "$PHP" > "$APP_DIR/.php-bin"

cd "$APP_DIR"
"$PHP" artisan down --retry=15 || true
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --force
"$PHP" artisan storage:link || true
"$PHP" artisan optimize
"$PHP" artisan up
echo "=== terminé"
