#!/usr/bin/env bash
# Petites fonctions pour appeler l'API cPanel (UAPI et API2) avec un jeton d'API.
# Variables attendues : CPANEL_HOST, CPANEL_USER, CPANEL_API_TOKEN (secrets GitHub).
# Aucune réponse brute n'est affichée : elle peut contenir des données sensibles.
set -euo pipefail

: "${CPANEL_HOST:?secret CPANEL_HOST manquant}"
: "${CPANEL_USER:?secret CPANEL_USER manquant}"
: "${CPANEL_API_TOKEN:?secret CPANEL_API_TOKEN manquant}"

CPANEL_URL="https://${CPANEL_HOST}:2083"

# uapi Module fonction [cle=valeur ...] : affiche le champ "data" en JSON, échoue si status != 1.
uapi() {
  local module=$1 func=$2
  shift 2
  local args=()
  for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  local out
  out=$(curl -sS --fail --max-time 120 \
    -H "Authorization: cpanel ${CPANEL_USER}:${CPANEL_API_TOKEN}" \
    "${args[@]}" "${CPANEL_URL}/execute/${module}/${func}")
  if [ "$(jq -r '.status' <<<"$out")" != "1" ]; then
    echo "::error::cPanel ${module}::${func} a échoué : $(jq -r '(.errors // []) | join(" ")' <<<"$out")" >&2
    return 1
  fi
  jq -c '.data' <<<"$out"
}

# api2 Module fonction [cle=valeur ...] : pour les fonctions sans équivalent UAPI (ex. cron).
api2() {
  local module=$1 func=$2
  shift 2
  local args=(--data-urlencode "cpanel_jsonapi_user=${CPANEL_USER}" --data-urlencode "cpanel_jsonapi_apiversion=2"
    --data-urlencode "cpanel_jsonapi_module=${module}" --data-urlencode "cpanel_jsonapi_func=${func}")
  for kv in "$@"; do args+=(--data-urlencode "$kv"); done
  local out
  out=$(curl -sS --fail --max-time 120 \
    -H "Authorization: cpanel ${CPANEL_USER}:${CPANEL_API_TOKEN}" \
    "${args[@]}" "${CPANEL_URL}/json-api/cpanel")
  if [ "$(jq -r '.cpanelresult.event.result // 0' <<<"$out")" != "1" ]; then
    echo "::error::cPanel API2 ${module}::${func} a échoué : $(jq -r '.cpanelresult.error // "erreur inconnue"' <<<"$out")" >&2
    return 1
  fi
  jq -c '.cpanelresult.data' <<<"$out"
}
