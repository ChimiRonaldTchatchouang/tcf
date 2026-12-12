# 0005 : Correction de l'expression écrite par l'API Claude

Date : 2026-12-12 · Statut : accepté

## Contexte

La correction de l'EE (CONCEPTION §9) doit rendre une note /20, un NCLC estimé et des remarques utiles, en moins d'une minute ou deux, sur un hébergement mutualisé sans worker permanent.

## Décision

- SDK officiel `anthropic-ai/sdk` (PHP), derrière l'interface `WritingGrader` ; `FakeWritingGrader` pour les tests et le développement (jamais servi en production).
- Modèle `claude-opus-5-5` (configurable : `ANTHROPIC_MODEL`), réflexion adaptative, effort `medium` fixé explicitement (`ANTHROPIC_EFFORT`), sortie JSON contrainte par schéma (`output_config.format`) puis revalidée côté Laravel (bornes, 4 critères, 3 conseils).
- Repli côté serveur activé (`fallbacks: "default"`, bêta `server-side-fallback-2026-07-01`) : si le modèle décline, l'API réessaie sur le modèle de repli ; un refus final passe la copie en `failed` (`refused`).
- Consigne système fixe mise en cache ; le texte du candidat est encadré par `<production>` et traité comme une donnée.
- Exécution : job `GradeEeSubmission` sur la file `database`, lancée chaque minute par le cron (`queue:work --stop-when-empty`). `retry_after` porté à 240 s, `$timeout` du job 200 s, délai HTTP 150 s. Panne passagère (429, 5xx, réseau) : 3 essais ; sortie invalide ou refus : échec non décompté du quota.
- Quota : `EE_DAILY_LIMIT` corrections d'entraînement par apprenant et par jour (10 par défaut) ; le diagnostic et les examens blancs ne sont pas décomptés.
- Examen blanc d'EE : 3 tâches, note = moyenne arrondie (tâche vide ou en échec = 0), NCLC via `nclc_bands`, note par e-mail (`ScoreMail`). Entraînement et diagnostic : `EeGradedMail`.
- Clé : `deploy/configure-ai.sh` l'écrit dans le `.env` du serveur sans l'afficher, puis `cap7:ai-test` vérifie la chaîne complète.

## Conséquences

- Coût estimé : quelques centimes de dollar par correction (journalisé : `input_tokens`, `output_tokens` par copie).
- Sans clé configurée, les copies passent en `failed` (`unavailable`) avec un message clair ; rien n'est perdu, l'apprenant peut renvoyer.
