#!/usr/bin/env bash
# Copie la version compilée dans le dossier de l'app puis lance migrations et caches.
# Lancé par pull.sh depuis la racine du dépôt cloné sur o2switch.
set -euo pipefail

APP_DIR=${APP_DIR:?APP_DIR manquant}
# Un journal par environnement : staging et production se déploient souvent en même temps (chacun son verrou).
LOG="$HOME/logs/cap7-deploy-$(basename "$APP_DIR").log"
mkdir -p "$(dirname "$LOG")" "$APP_DIR"
exec >>"$LOG" 2>&1
echo "=== $(date -Is) déploiement $(cat REVISION 2>/dev/null || echo '?') vers $APP_DIR"

# shellcheck source=find-php.sh
source ./find-php.sh
if [ -z "$PHP" ]; then
  echo "Aucun PHP >= 8.3 complet. ${PHP_MISSING}"
  echo "Active les extensions manquantes dans cPanel > Sélectionner une version de PHP."
  exit 1
fi
echo "PHP : $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

[ -f "$APP_DIR/.env" ] || { echo "Fichier $APP_DIR/.env absent : lancer d'abord deploy/setup.sh"; exit 1; }

# Code : remplacé ; .env et storage/ : conservés.
rsync -a --delete --exclude '.env' --exclude '.php-bin' --exclude 'storage/' backend/ "$APP_DIR/"
rsync -a --ignore-existing backend/storage/ "$APP_DIR/storage/"
cp REVISION "$APP_DIR/REVISION"
# Chemin du PHP retenu, réutilisé par la tâche cron.
echo "$PHP" > "$APP_DIR/.php-bin"
# Changement de marque (ADR 0014) : le nom écrit dans le .env à l'installation suit, sans toucher au reste.
sed -i -E 's/^(APP_NAME|MAIL_FROM_NAME)="?Cap7"?$/\1="Trust Learning"/' "$APP_DIR/.env"

cd "$APP_DIR"
# Seule la production est indexée par les moteurs de recherche.
grep -q '^APP_ENV=production' .env || printf 'User-agent: *\nDisallow: /\n' > public/robots.txt
"$PHP" artisan down --retry=15 || true
# Quoi qu'il arrive ensuite, le site ne doit pas rester en maintenance (503) : on le rouvre et on note l'étape fautive.
trap 'code=$?; [ $code -eq 0 ] || echo "!!! échec (code $code) à la ligne $LINENO : $BASH_COMMAND"; "$PHP" artisan up >/dev/null 2>&1 || true' EXIT
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --force
"$PHP" artisan content:import || echo "Contenu : des fichiers ont été refusés (détail ci-dessus) ; le reste est en ligne."
"$PHP" artisan storage:link || true
"$PHP" artisan optimize
"$PHP" artisan up
echo "=== terminé"
