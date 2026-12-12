# 0003 : Audio de la CO lu par la synthèse vocale du navigateur, en attendant les enregistrements

Date : 11/12/2026. Statut : remplacé par 0007 (fichiers audio produits le 12/12/2026).

**Contexte.** Les sessions de CO contiennent le script de chaque document (voix F1, F2, H1, H2, N) mais aucun fichier audio n'est encore produit. Le diagnostic (jalon J1) a besoin de questions de CO.

**Décision.**
- Si `audio.url` est fourni par l'API, le fichier est joué. Sinon, le front lit le script avec la synthèse vocale du téléphone (`speechSynthesis`, voix françaises, une voix par interlocuteur quand c'est possible). Si le téléphone n'a pas de voix française, la transcription peut être affichée.
- Le diagnostic n'utilise pas les items à image (Q1–4) ni à propositions entendues (Q1–10) de la CO : leurs ressources n'existent pas encore. Il démarre donc au niveau B1 en CO.
- Le script est envoyé au navigateur avec la question : acceptable pour le diagnostic, **pas** pour un examen blanc (J4), où seuls des fichiers audio seront servis.

**À faire avant J4.** Produire les fichiers audio (synthèse vocale de qualité ou enregistrements), choisir le fournisseur, retirer le script de la réponse de l'API.
