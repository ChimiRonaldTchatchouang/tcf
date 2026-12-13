# 0011 · Blocs colorés dans l'app apprenant

Date : 2026-12-13 · Statut : accepté (demande de chimi)

## Contexte

L'ADR 0010 a donné au site vitrine des blocs colorés : fond doux, puis fond plein au survol. chimi veut la même coloration dans toute l'app côté apprenant, avec quelques petits effets.

## Décision

- **Classes CSS** : `tone tone-<ton>` dans `styles/app.css`, posées par `toneClass()` (`lib/tone.ts`) et par la prop `tone` de `<Card>`.
  - Les tons sont accent, sun, co, ce, ee et eo.
  - Fond doux au repos.
  - Avec `tone-hover` : fond plein au survol (souris seulement, `@media (hover: hover)`) et au focus clavier.
- **Lisibilité** : le bloc redéfinit localement les variables de couleur. Les enfants gardent `text-ink`, `text-ink-muted`, `text-warning`, etc.
  - Sur fond doux, ces couleurs sont légèrement mêlées à l'encre (`color-mix`).
  - Sur fond plein, tout passe en `on-deep`.
  - Contrastes mesurés ≥ 4,5:1 dans les deux thèmes.
  - `tone-reset` sur `<Button>` garde l'encre et les fonds de la charte.
- **Règles** :
  - Une carte qui porte l'action principale reste fixe (`hover={false}`), comme les formulaires du profil et les listes d'examens.
  - Un bloc entièrement cliquable s'enfonce au toucher (`tone-press`).
  - Une ligne de liste change de couleur sans se soulever (`tone-row`).
- **Effets** :
  - Soulèvement de 2 px au survol.
  - Boutons à 98 % au toucher.
  - Entrée des écrans à onglets : fondu et montée de 6 px, en cascade, 240 ms au total.
  - Tous ces effets sont coupés par `prefers-reduced-motion`.
- **Exclusions** : rien dans les écrans de question ni d'examen blanc (conditions authentiques, lisibilité du sujet).
