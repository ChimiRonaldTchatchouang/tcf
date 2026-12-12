#!/usr/bin/env bash
# Télécharge le moteur Piper (MIT) et les trois voix françaises libres utilisées pour la CO.
# Voix : siwis (CC BY 4.0), gilles (CC0), mls_1840 (CC BY 4.0). Rien n'est installé sur le serveur :
# les fichiers audio produits sont commités dans backend/public/media/audio/co/.
set -euo pipefail
CACHE=${TTS_CACHE:-$HOME/.cache/cap7-tts}
BASE=https://github.com/rhasspy/piper/releases/download
mkdir -p "$CACHE"
cd "$CACHE"

fetch() { # url fichier sha256
  if [ ! -f "$2" ] || ! echo "$3  $2" | sha256sum -c --status; then
    curl -fsSL -o "$2" "$1"
  fi
  echo "$3  $2" | sha256sum -c --quiet
}

fetch "$BASE/2023.11.14-2/piper_linux_x86_64.tar.gz" piper.tgz a50cb45f355b7af1f6d758c1b360717877ba0a398cc8cbe6d2a7a3a26e225992
fetch "$BASE/v0.0.2/voice-fr-siwis-medium.tar.gz" siwis.tgz 0c9ecdf9ecac6de4a46be85a162bffe0db7145bd3a4175831cea6cab4b41eefd
fetch "$BASE/v0.0.2/voice-fr-gilles-low.tar.gz" gilles.tgz 77662c7332c2a6f522ab478287d9b0fe9afc11a2da71f310bf923124ee699aae
fetch "$BASE/v0.0.2/voice-fr-mls_1840-low.tar.gz" mls.tgz 69169d1fac99a733112c08c7caabf457055990590a32ee83ebcada37f86132d3

[ -x piper/piper ] || tar xzf piper.tgz
mkdir -p voices
for v in siwis gilles mls; do tar xzf "$v.tgz" -C voices; done
chmod +x piper/piper piper/espeak-ng
echo "Moteur et voix prêts dans $CACHE"
