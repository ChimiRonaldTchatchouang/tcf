# 0013 · Dix examens blancs de plus par épreuve, recomposés

Date : 2026-12-19 · Statut : accepté (demande de chimi : « 10 sessions par épreuve, recomposées à partir des questions et sujets déjà présents »).

## Décision

- **Sessions 21 à 30** de CO, CE, EE et EO, produites par `tools/content/recompose.py` (graine fixe, résultat stable ; `--check` vérifie que `content/` est à jour).
- **Source** : uniquement les examens blancs 1 à 10.
  - Chaque question (CO/CE) ou tâche (EE/EO) des sessions 1 à 10 sert exactement une fois, à la même position, donc au même niveau CECR et au même barème (total 699).
  - Les sessions d'entraînement 11 à 20 ne sont pas utilisées : une question d'examen blanc ne doit jamais apparaître avant en entraînement ou au diagnostic.
- **Contrôles** de la recomposition :
  - chaque lettre est la bonne réponse 5 à 14 fois par session ;
  - au plus 6 questions d'une même session d'origine ;
  - pas deux documents au thème très proche dans une session (ex. deux bulletins météo) ;
  - en EE/EO, les 3 tâches viennent de 3 sessions différentes.
- **Médias** : audios et illustrations de la CO réutilisés tels quels (`audio.file`, `image.file` pointent vers le fichier d'origine ; propositions de Q1 à Q10 dans le même ordre). `co-audio.json` reçoit une entrée par nouvelle question (durée, empreinte, `source`). `source_id` dans chaque question ou tâche garde l'origine.
- **App** :
  - examens blancs = `cap7.plan.mock_sessions` (1 à 10 et 21 à 30) ; entraînement = 11 à 20 (`practice.first_session` / `last_session`) ; scopes `ExamSession::mockExam()` et `practice()`.
  - Le programme planifie les examens blancs dans l'ordre 1…10 puis 21…30.
  - L'apprenant voit une liste continue « Session 1 » à « Session 20 » (`displayNumber`) ; l'admin voit le vrai numéro.

## Conséquence

Une personne qui a passé les 10 premiers examens blancs retrouvera des questions déjà vues, dans un autre ordre et d'autres combinaisons. Pour des examens inédits, il faudra rédiger de nouvelles questions.

## Mise à jour du 2026-12-19 : sessions 31 à 50

Demande de chimi : 20 sessions remixées de plus par épreuve.

- Deux tours de plus (sessions 31 à 40 et 41 à 50), avec une deuxième graine : les sessions 21 à 30 déjà en ligne ne changent pas.
- Dans chaque tour, chaque question ou tâche des examens blancs 1 à 10 sert une fois : sur les sessions 21 à 50, chacune sert donc 3 fois.
- Mêmes contrôles par session, plus un contrôle entre sessions : deux sessions recomposées ne partagent jamais plus de 6 questions sur 39 (CO/CE), ni plus d'une tâche sur 3 (EE/EO).
- Examens blancs = 1 à 10 et 21 à 50 : l'apprenant voit « Session 1 » à « Session 40 ».
