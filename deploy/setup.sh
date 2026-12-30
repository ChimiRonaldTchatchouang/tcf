#!/usr/bin/env bash
# Installation sur o2switch, à lancer UNE FOIS par environnement depuis cPanel > Terminal (ou en SSH) :
#   curl -fsSL https://raw.githubusercontent.com/ChimiRonaldTchatchouang/tcf/main/deploy/setup.sh -o ~/setup-tcf.sh
#   bash ~/setup-tcf.sh               # staging : staging.tcfacile.com
#   bash ~/setup-tcf.sh production    # production : tcfacile.com
#   bash ~/setup-tcf.sh demo          # présentation Cap7 : demo.tcfacile.com (autre domaine : ROOT_DOMAIN=… SUBDOMAIN=…)
# (le Terminal de cPanel ne gère pas « bash <(curl …) »).
# Idempotent : relançable sans risque ; ne remplace jamais un .env existant.
# Ce script n'affiche aucun mot de passe : le mot de passe MySQL et APP_KEY sont générés ici et écrits dans .env.
set -euo pipefail

TARGET=${1:-staging}
ROOT_DOMAIN=${ROOT_DOMAIN:-tcfacile.com}
GITHUB_REPO=${GITHUB_REPO:-ChimiRonaldTchatchouang/tcf}
case "$TARGET" in
  staging)
    SUBDOMAIN=${SUBDOMAIN:-staging}
    FQDN="${SUBDOMAIN}.${ROOT_DOMAIN}"
    DB="${USER}_cap7stg"
    APP_ENV_VALUE=staging
    ;;
  demo)
    SUBDOMAIN=${SUBDOMAIN:-demo}
    FQDN="${SUBDOMAIN}.${ROOT_DOMAIN}"
    DB="${USER}_cap7demo"
    APP_ENV_VALUE=demo
    ;;
  production)
    SUBDOMAIN=""
    FQDN="${ROOT_DOMAIN}"
    DB="${USER}_cap7prod"
    APP_ENV_VALUE=production
    ;;
  *) echo "Usage : bash setup-tcf.sh [staging|production|demo]" >&2; exit 1 ;;
esac
BRANCH="deploy-${TARGET}"
APP_DIR=$HOME/apps/${TARGET}
REPO_DIR=$HOME/repositories/cap7-${TARGET}

step() { printf '\n==> %s\n' "$*"; }
fail() { printf '\nERREUR : %s\n' "$*" >&2; exit 1; }

# uapi (outil cPanel du compte, sans jeton) : renvoie "data" en JSON, échoue si status != 1.
cp_api() {
  local out
  out=$(uapi --output=json "$@") || fail "uapi $1 $2"
  php -r '$j = json_decode(stream_get_contents(STDIN), true) ?? []; $r = $j["result"] ?? $j;
    if (($r["status"] ?? 0) != 1) { fwrite(STDERR, implode(" ", (array) ($r["errors"] ?? ["erreur inconnue"]))."\n"); exit(1); }
    echo json_encode($r["data"] ?? null);' <<<"$out" || fail "cPanel $1::$2 a échoué"
}
json_has() { php -r 'exit(str_contains(stream_get_contents(STDIN), $argv[1]) ? 0 : 1);' "$1"; }

step "PHP 8.3 ou plus récent"
# (pas de « source <(…) » : le Terminal de cPanel ne le gère pas)
eval "$(curl -fsSL "https://raw.githubusercontent.com/${GITHUB_REPO}/main/deploy/find-php.sh")"
[ -n "$PHP" ] || fail "aucun PHP >= 8.3 avec toutes les extensions. ${PHP_MISSING}. Dans cPanel > Sélectionner une version de PHP : choisis 8.4 (ou 8.3), coche les extensions manquantes, puis relance."
echo "$PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

step "Domaine ${ROOT_DOMAIN}"
domains=$(cp_api DomainInfo list_domains)
json_has "\"${ROOT_DOMAIN}\"" <<<"$domains" || fail "${ROOT_DOMAIN} n'est pas configuré sur l'hébergement (cPanel > Domaines). Ajoute-le puis relance."
if [ "$TARGET" = production ]; then
  echo "${FQDN} : la racine du site sera reliée à ${APP_DIR}/public après le premier déploiement."
elif json_has "\"${FQDN}\"" <<<"$domains"; then
  echo "${FQDN} existe déjà."
else
  # Un module interne d'o2switch peut afficher une erreur PHP ici : on vérifie le résultat plutôt que le message.
  uapi --output=json SubDomain addsubdomain "domain=${SUBDOMAIN}" "rootdomain=${ROOT_DOMAIN}" "dir=apps/${TARGET}/public" >/dev/null 2>&1 || true
  if json_has "\"${FQDN}\"" <<<"$(cp_api DomainInfo list_domains)"; then
    echo "${FQDN} créé (racine ~/apps/${TARGET}/public)."
  else
    fail "création automatique de ${FQDN} impossible. Crée-le dans cPanel > Domaines (racine du document : apps/${TARGET}/public), puis relance ce script."
  fi
fi
mkdir -p "$APP_DIR"

step "Code (branche ${BRANCH})"
if [ ! -d "$REPO_DIR/.git" ]; then
  mkdir -p "$(dirname "$REPO_DIR")"
  if ! git clone -q --single-branch -b "$BRANCH" "https://github.com/${GITHUB_REPO}.git" "$REPO_DIR" 2>/dev/null; then
    # Dépôt privé : clé de déploiement en lecture seule, sans phrase secrète (utilisée par la tâche cron).
    key=$HOME/.ssh/cap7_deploy
    if [ ! -f "$key" ]; then
      mkdir -p "$HOME/.ssh" && chmod 700 "$HOME/.ssh"
      ssh-keygen -q -t ed25519 -N '' -C "cap7-deploy@$(hostname)" -f "$key"
    fi
    export GIT_SSH_COMMAND="ssh -i $key -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new"
    if ! git clone -q --single-branch -b "$BRANCH" "git@github.com:${GITHUB_REPO}.git" "$REPO_DIR" 2>/dev/null; then
      echo
      echo "Le dépôt est privé (ou la branche ${BRANCH} n'existe pas encore)."
      echo "Ajoute cette clé publique sur GitHub : dépôt > Settings > Deploy keys > Add deploy key (lecture seule) :"
      echo
      cat "${key}.pub"
      echo
      fail "puis relance ce script."
    fi
    git -C "$REPO_DIR" config core.sshCommand "$GIT_SSH_COMMAND"
  fi
fi
echo "Dépôt prêt : ${REPO_DIR}"

step "Base MySQL et .env"
if [ -f "$APP_DIR/.env" ]; then
  echo ".env existe déjà : laissé tel quel."
else
  password=$(openssl rand -base64 33 | tr -d '/+=' | cut -c1-32)
  if ! json_has "\"${DB}\"" <<<"$(cp_api Mysql list_databases)"; then
    cp_api Mysql create_database "name=${DB}" >/dev/null
  fi
  if json_has "\"${DB}\"" <<<"$(cp_api Mysql list_users)"; then
    cp_api Mysql set_password "user=${DB}" "password=${password}" >/dev/null
  else
    cp_api Mysql create_user "name=${DB}" "password=${password}" >/dev/null
  fi
  cp_api Mysql set_privileges_on_database "user=${DB}" "database=${DB}" "privileges=ALL PRIVILEGES" >/dev/null
  umask 077
  cat >"$APP_DIR/.env" <<ENV
APP_NAME=Cap7
APP_ENV=${APP_ENV_VALUE}
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://${FQDN}
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr
LOG_CHANNEL=daily
LOG_LEVEL=info
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=${DB}
DB_USERNAME=${DB}
DB_PASSWORD=${password}
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
MAIL_MAILER=log
MAIL_FROM_ADDRESS=bonjour@tcfacile.com
MAIL_FROM_NAME="Cap7"
ENV
  # Production : reprend la configuration e-mail (Resend), contact et paiement du staging, sans rien afficher.
  staging_env=$HOME/apps/staging/.env
  if [ "$TARGET" = production ] && [ -f "$staging_env" ]; then
    keys='^(MAIL_MAILER|RESEND_API_KEY|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|MAIL_REPLY_TO|CONTACT_[A-Z_]+|PAY_[A-Z_]+|OFFER_[A-Z_]+)='
    if grep -qE "$keys" "$staging_env"; then
      grep -vE "$keys" "$APP_DIR/.env" > "$APP_DIR/.env.tmp"
      grep -E "$keys" "$staging_env" >> "$APP_DIR/.env.tmp"
      mv "$APP_DIR/.env.tmp" "$APP_DIR/.env"
      chmod 600 "$APP_DIR/.env"
      echo "Configuration e-mail et contact reprise du staging."
    fi
  fi
  # Démo : même envoi d'e-mails, mais sous le nom Cap7 (le .env du staging porte l'autre marque) ;
  # les demandes du formulaire restent dans l'espace admin de la démo.
  if [ "$TARGET" = demo ]; then
    keys='^(MAIL_MAILER|RESEND_API_KEY|MAIL_FROM_ADDRESS|PAY_[A-Z_]+|OFFER_[A-Z_]+)='
    if [ -f "$staging_env" ] && grep -qE "$keys" "$staging_env"; then
      grep -vE "$keys" "$APP_DIR/.env" > "$APP_DIR/.env.tmp"
      grep -E "$keys" "$staging_env" >> "$APP_DIR/.env.tmp"
      mv "$APP_DIR/.env.tmp" "$APP_DIR/.env"
      echo "Configuration e-mail reprise du staging, sous le nom Cap7."
    fi
    echo 'CONTACT_NOTIFY_EMAIL=' >> "$APP_DIR/.env"
    chmod 600 "$APP_DIR/.env"
  fi
  umask 022
  echo "Base ${DB} et .env créés."
fi

step "Tâches cron"
pull_line="* * * * * /bin/bash ${REPO_DIR}/pull.sh >/dev/null 2>&1"
sched_line="* * * * * cd ${APP_DIR} && \$(cat .php-bin) artisan schedule:run >/dev/null 2>&1"
current=$(crontab -l 2>/dev/null || true)
new=$current
grep -qF "${REPO_DIR}/pull.sh" <<<"$current" || new+=$'\n'"$pull_line"
grep -qF "cd ${APP_DIR} && " <<<"$current" || new+=$'\n'"$sched_line"
if [ "$new" != "$current" ]; then
  sed '/^$/d' <<<"$new" | crontab -
  echo "Cron installé : mise à jour automatique et planificateur Laravel (chaque minute)."
else
  echo "Cron déjà en place."
fi

step "Premier déploiement"
if FORCE=1 /bin/bash "$REPO_DIR/pull.sh"; then
  tail -n 5 "$HOME/logs/cap7-deploy-${TARGET}.log" || true
else
  echo "Le déploiement a échoué. Fin du journal (~/logs/cap7-deploy-${TARGET}.log) :"
  tail -n 30 "$HOME/logs/cap7-deploy-${TARGET}.log" 2>/dev/null || echo "(journal absent)"
  fail "déploiement interrompu ; envoie ces lignes pour diagnostic."
fi

if [ "$TARGET" = production ]; then
  step "Racine du site ${FQDN}"
  docroot=$(cp_api DomainInfo single_domain_data "domain=${FQDN}" | php -r '$d = json_decode(stream_get_contents(STDIN), true); echo $d["documentroot"] ?? "";')
  [ -n "$docroot" ] || fail "racine de ${FQDN} introuvable."
  target_public="${APP_DIR}/public"
  if [ "$(readlink -f "$docroot")" = "$(readlink -f "$target_public")" ]; then
    echo "${docroot} sert déjà l'application."
  else
    if [ -e "$docroot" ] && [ ! -L "$docroot" ]; then
      backup="${docroot}.avant-cap7-$(date +%Y%m%d-%H%M%S)"
      mv "$docroot" "$backup"
      echo "Ancien contenu de ${docroot} mis de côté dans ${backup}."
    fi
    rm -f "$docroot"
    ln -s "$target_public" "$docroot"
    echo "${docroot} → ${target_public}"
  fi
fi

step "Certificat HTTPS"
cp_api SSL start_autossl_check >/dev/null 2>&1 && echo "AutoSSL lancé (quelques minutes)." || echo "À lancer dans cPanel > SSL/TLS Status."

printf '\nTerminé. %s : https://%s/\n' "$TARGET" "$FQDN"
if [ "$TARGET" = production ]; then
  printf 'Ensuite : crée ton compte sur https://%s/app/ puis donne-lui le rôle admin :\n' "$FQDN"
  printf '  cd %s && $(cat .php-bin) artisan cap7:admin ton@email\n' "$APP_DIR"
fi
