# 0006 : Expression orale avec la transcription du navigateur et un examinateur IA

Date : 2026-12-12 · Statut : accepté (choix de chimi : transcription gratuite du navigateur au lancement)

## Contexte

L'EO du TCF (12 min, 3 tâches) se passe face à un examinateur. Il faut transcrire la voix, faire répondre l'examinateur pendant la tâche 2 (interaction) et corriger, sans streaming temps réel sur o2switch.

## Décision

- **Transcription dans le navigateur** (Web Speech API, `fr-FR`) : gratuite, sans compte ; Chrome Android et Safari récent. Aucun audio n'est envoyé ni stocké : seul le texte des répliques part au serveur. Module `frontend/src/lib/stt.ts` (interface `Recognizer`) : un service serveur pourra le remplacer sans toucher aux écrans.
- **Voix de l'examinateur** : synthèse vocale du navigateur (comme la CO, ADR 0003).
- **Tâches 1 et 3** : relances prévues dans le contenu (`follow_ups_fr`), sans IA. **Tâche 2** : `POST /eo/turns` → interface `Examiner` (Claude, effort bas, réponse courte lue à voix haute) ; si l'IA ne répond pas, relance prévue tirée du contenu.
- **Correction** : interface `SpeakingGrader`, même chaîne que l'écrit (ADR 0005) avec 4 critères oraux (réalisation, aisance, lexique, grammaire). La consigne précise que la transcription est automatique : ni orthographe ni ponctuation sanctionnées. Prononciation signalée seulement si la confiance de transcription est basse.
- **Examen blanc d'EO** : 3 tâches à la suite, chacune avec son chrono ; délai serveur = 12 min + préparation + 3 min de transitions ; note = moyenne des 3 tâches.

## Conséquences

- Navigateurs sans transcription (Firefox, anciens iPhone) : l'oral est indisponible et l'écran le dit.
- La transcription du navigateur passe par les serveurs du fournisseur du navigateur et demande une connexion.
- Fournisseur d'IA : non branché tant que chimi n'a pas choisi le modèle ; les interfaces `WritingGrader`, `SpeakingGrader` et `Examiner` permettent d'en changer.
