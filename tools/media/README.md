# Médias de la CO

Outils hors ligne pour produire les fichiers servis dans `backend/public/media/`. Rien de tout cela ne tourne en production.

## Audios (780 fichiers, `audio/co/*.m4a`)

```bash
bash tools/media/setup-tts.sh                     # moteur Piper + 3 voix (sommes de contrôle vérifiées)
pip install numpy num2words                        # ffmpeg avec rubberband requis
python3 tools/media/co_audio.py                    # ne régénère que les scripts modifiés
python3 tools/media/co_audio.py --sessions 3 --force
```

Le script lit `content/sessions/tcf/co/*.json`, normalise le texte pour la synthèse (heures, prix, ordinaux),
synthétise chaque réplique avec sa voix, assemble le tout et écrit les durées dans `content/media/co-audio.json`.

| Voix | Modèle Piper | Retouche |
|---|---|---|
| N (narrateur) | fr-siwis-medium | tempo 0,97 |
| F1 (femme adulte) | fr-siwis-medium | −1,5 demi-ton |
| F2 (femme jeune) | fr-siwis-medium | +2 demi-tons, plus rapide |
| H1 (homme adulte) | fr-gilles-low | aucune |
| H2 (homme jeune) | fr-mls_1840-low | +1,5 demi-ton, plus rapide |

## Illustrations (80 fichiers, `images/co/*.webp`)

```bash
pip install pillow
python3 tools/media/co_images.py --sheet /tmp/planche.png   # planche contact pour relecture
python3 tools/media/co_images.py --only s01-q01
```

Une fonction par question dans `scenes.py`, à partir de la description de l'image dans `content/`.
Si une description change, mettre à jour la scène correspondante.

## Licences et attribution

- Piper : MIT (Rhasspy).
- Voix « siwis » : entraînée sur le corpus SIWIS (Université d'Édimbourg), CC BY 4.0.
- Voix « mls_1840 » : entraînée sur Multilingual LibriSpeech (OpenSLR 94), CC BY 4.0.
- Voix « gilles » : entraînée sur le French Single Speaker Speech Dataset, CC0.
- Illustrations : dessinées pour Cap7, aucune image externe.
