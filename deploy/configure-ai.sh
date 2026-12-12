#!/usr/bin/env bash
# Branche la correction de l'expression écrite par l'API Claude (à lancer dans cPanel > Terminal, une seule fois).
#   curl -fsSL https://raw.githubusercontent.com/ChimiRonaldTchatchouang/tcf/main/deploy/configure-ai.sh -o ~/configure-ai.sh
#   bash ~/configure-ai.sh
# La clé API est lue sans s'afficher, écrite dans le .env (droits 600) et n'apparaît dans aucun journal.
set -euo pipefail

APP_DIR="${APP_DIR:-$HOME/apps/staging}"
ENV_FILE="$APP_DIR/.env"

[ -f "$ENV_FILE" ] || { echo "Fichier $ENV_FILE absent : lance d'abord deploy/setup.sh."; exit 1; }
cd "$APP_DIR"
PHP_BIN="$(cat .php-bin 2>/dev/null || command -v php)"

read -rsp "Colle ta clé API Claude (console Anthropic, elle ne s'affiche pas), puis Entrée : " KEY
echo
[[ "$KEY" == sk-ant-* ]] || { echo "Une clé Claude commence par sk-ant- : rien n'a été modifié."; exit 1; }
read -rp "Corrections par apprenant et par jour [10] : " LIMIT
LIMIT="${LIMIT:-10}"
[[ "$LIMIT" =~ ^[0-9]+$ ]] || { echo "Nombre invalide : rien n'a été modifié."; exit 1; }

# Remplace ou ajoute chaque variable sans jamais passer la clé en argument de commande.
umask 077
tmp="$(mktemp "$APP_DIR/.env.XXXXXX")"
grep -vE '^(AI_DRIVER|ANTHROPIC_API_KEY|EE_DAILY_LIMIT)=' "$ENV_FILE" >"$tmp" || true
{
  echo "AI_DRIVER=claude"
  printf 'ANTHROPIC_API_KEY=%s\n' "$KEY"
  echo "EE_DAILY_LIMIT=$LIMIT"
} >>"$tmp"
mv "$tmp" "$ENV_FILE"
chmod 600 "$ENV_FILE"
unset KEY

"$PHP_BIN" artisan config:cache >/dev/null
echo "Correction par IA configurée ($LIMIT corrections par jour et par apprenant). Test en cours (jusqu'à 2 minutes)..."
"$PHP_BIN" artisan cap7:ai-test
