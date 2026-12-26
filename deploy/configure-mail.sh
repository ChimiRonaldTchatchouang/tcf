#!/usr/bin/env bash
# Branche l'envoi d'e-mails Resend sur le serveur (à lancer dans cPanel > Terminal, une seule fois).
#   curl -fsSL https://raw.githubusercontent.com/ChimiRonaldTchatchouang/tcf/main/deploy/configure-mail.sh -o ~/configure-mail.sh
#   bash ~/configure-mail.sh
# La clé API est lue sans s'afficher, écrite dans le .env (droits 600) et n'apparaît dans aucun journal.
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/apps/staging}"
ENV_FILE="$APP_DIR/.env"
DEFAULT_FROM="${MAIL_FROM:-bonjour@tcfacile.com}"

[ -f "$ENV_FILE" ] || { echo "Fichier $ENV_FILE absent : lance d'abord deploy/setup.sh."; exit 1; }
cd "$APP_DIR"
PHP_BIN="$(cat .php-bin 2>/dev/null || command -v php)"

read -rsp "Colle ta clé API Resend (elle ne s'affiche pas), puis Entrée : " KEY
echo
[[ "$KEY" == re_* ]] || { echo "Une clé Resend commence par re_ : rien n'a été modifié."; exit 1; }
read -rp "Adresse d'expédition, sur le domaine vérifié dans Resend [${DEFAULT_FROM}] : " FROM
FROM="${FROM:-$DEFAULT_FROM}"
[[ "$FROM" == *@*.* ]] || { echo "Adresse d'expédition invalide : rien n'a été modifié."; exit 1; }
read -rp "Adresse qui reçoit les réponses des apprenants (Entrée pour aucune) : " REPLY_TO
read -rp "Ton adresse, pour recevoir un e-mail de test : " TEST_TO

# Remplace ou ajoute chaque variable sans jamais passer la clé en argument de commande.
umask 077
tmp="$(mktemp "$APP_DIR/.env.XXXXXX")"
grep -vE '^(MAIL_MAILER|RESEND_API_KEY|MAIL_FROM_ADDRESS|MAIL_FROM_NAME|MAIL_REPLY_TO)=' "$ENV_FILE" >"$tmp" || true
{
  echo "MAIL_MAILER=resend"
  printf 'RESEND_API_KEY=%s\n' "$KEY"
  echo "MAIL_FROM_ADDRESS=$FROM"
  echo 'MAIL_FROM_NAME="Trust Learning"'
  [ -n "$REPLY_TO" ] && echo "MAIL_REPLY_TO=$REPLY_TO"
} >>"$tmp"
mv "$tmp" "$ENV_FILE"
chmod 600 "$ENV_FILE"
unset KEY

"$PHP_BIN" artisan config:cache >/dev/null
echo "E-mails configurés : expéditeur $FROM."

if [ -n "$TEST_TO" ]; then
  "$PHP_BIN" artisan cap7:mail-test "$TEST_TO" && echo "E-mail de test envoyé à $TEST_TO : vérifie ta boîte (et les indésirables)."
fi
