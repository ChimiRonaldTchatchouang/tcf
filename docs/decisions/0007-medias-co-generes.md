# 0007 : Audios de la CO par synthèse vocale libre (Piper) et illustrations dessinées

Date : 12/12/2026. Statut : accepté. Remplace la partie provisoire de l'ADR 0003.

**Contexte.** Les 20 sessions de CO (780 questions) ont un script par question (voix F1, F2, H1, H2, N) et une description d'image pour les questions 1 à 4. Il fallait de vrais fichiers pour les examens blancs (audio joué une fois, propositions des Q1–10 seulement entendues), sans abonnement et sans contenu copié d'un vrai sujet.

**Décision.**
- **Audio** : synthèse hors ligne avec Piper (licence MIT) et trois voix françaises libres : siwis (CC BY 4.0, femme), gilles (CC0, homme), mls_1840 (CC BY 4.0, homme). F2 et H2 sont dérivées par hauteur et tempo. Les répliques sont assemblées avec des silences naturels ; carillon et léger fond sonore pour les annonces de lieux publics ; filtre « radio » pour les extraits radio. AAC mono 40 kb/s (m4a). Script : `tools/media/co_audio.py` (voir `tools/media/README.md`).
- **Images** : illustrations vectorielles dessinées par code (`tools/media/scenes.py`), style plat aux couleurs Cap7, exportées en WebP. Choix de Chimi le 12/12/2026, plutôt que des photos libres.
- Les fichiers sont commités dans `backend/public/media/` et servis tels quels par Apache. Les durées réelles sont dans `content/media/co-audio.json`, lu par `content:import`.
- Dès qu'un fichier audio existe, l'API n'envoie plus le script, et les propositions des questions à propositions entendues (Q1–10) partent sans texte : le candidat n'a que les lettres, comme au test. La synthèse du navigateur ne sert plus que de secours si un fichier manque.
- Diagnostic et entraînement incluent à nouveau les questions à image et à propositions entendues.

**Conséquences.** Environ 65 Mo d'audio dans le dépôt (git ne renvoie pas les fichiers inchangés au serveur). Les voix restent synthétiques : un service payant (voix neuronales, accents québécois) pourra remplacer Piper plus tard en régénérant les fichiers, sans changer l'app. Attribution des voix CC BY dans `tools/media/README.md`.
