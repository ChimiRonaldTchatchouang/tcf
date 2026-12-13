# 0012 · Inscription directe, test de niveau ensuite

Date : 2026-12-13 · Statut : accepté (demande de chimi). Remplace le parcours « diagnostic avant compte » de CONCEPTION.md.

## Décision

- **Page d'accueil** : « Créer mon compte gratuit » mène directement au formulaire d'inscription.
- **Formulaire** : prénom, e-mail et mot de passe sur un seul formulaire, au même format que la connexion.
  - Le code reçu par e-mail confirme l'adresse.
  - La personne arrive ensuite sur l'accueil de son compte.
- **API** : `POST /auth/register` n'exige plus `profile`.
  - Sans objectif, le compte part avec NCLC 7, 20 min par jour et aucune date.
  - L'e-mail de bienvenue invite alors à faire le test.
- **Accueil** : tant qu'il n'y a ni NCLC estimé ni programme, l'accueil propose « Fais ton test de niveau ».
- **Test depuis l'app** : objectif, puis diagnostic, puis résultat. Le bouton « Enregistrer et voir mon accueil » appelle `POST /me/diagnostic` (recorrection côté serveur, programme, e-mail).
- **Ancien parcours** : un diagnostic déjà fait sans compte est encore rattaché à l'inscription.
