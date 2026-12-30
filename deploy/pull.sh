#!/usr/bin/env bash
# Lancé chaque minute par cron sur o2switch : si la branche compilée a changé sur GitHub, on l'active.
# Le serveur va chercher le code lui-même : aucun accès entrant (ni SSH, ni jeton cPanel) n'est nécessaire.
set -euo pipefail

# Tout est dans main() : bash lit ainsi le script en entier avant que git reset ne le remplace.
main() {
REPO_DIR=$(cd "$(dirname "$0")" && pwd)
BRANCH=$(git -C "$REPO_DIR" rev-parse --abbrev-ref HEAD)
# deploy-production → ~/apps/production ; toute autre branche → ~/apps/staging.
case "$BRANCH" in
  deploy-production) default_dir=$HOME/apps/production ;;
  deploy-demo) default_dir=$HOME/apps/demo ;;
  *) default_dir=$HOME/apps/staging ;;
esac
export APP_DIR=${APP_DIR:-$default_dir}
LOCK=$HOME/.cap7-${BRANCH}.lock

exec 9>"$LOCK"
flock -n 9 || exit 0

cd "$REPO_DIR"
git fetch -q origin "$BRANCH"
if [ "${FORCE:-0}" != "1" ] && [ "$(git rev-parse HEAD)" = "$(git rev-parse "origin/$BRANCH")" ]; then
  exit 0
fi
git reset -q --hard "origin/$BRANCH"
/bin/bash ./activate.sh
}

main "$@"
