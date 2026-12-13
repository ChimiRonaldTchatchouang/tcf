# 0010 · Thème clair par défaut et tons colorés

Date : 2026-12-13 · Statut : accepté (demande de chimi)

## Contexte

Le site et l'app suivaient le thème du téléphone (`prefers-color-scheme`). chimi veut un site blanc par défaut, avec une bascule jour / nuit choisie par la personne. Il trouve aussi les cartes « trop blanches » : il veut des blocs colorés, et un survol qui change complètement leur couleur, sans perdre en lisibilité.

## Décision

- **Thème** : clair par défaut. La nuit ne s'active que via `data-theme="dark"`, posé par un script en ligne dans `<head>` à partir de `localStorage['cap7.theme']`. Le choix est partagé par le site (bouton lune / soleil dans la barre) et l'app (Profil > Thème nuit). `scripts/tokens.mjs` ne génère plus de bloc `prefers-color-scheme`.
- **Tons** : la charte gagne 12 couleurs.
  - Un fond doux par ton (`*-soft`) : texte `ink`, jamais `ink-muted` dessus.
  - Un fond plein pour le survol (`*-deep`) : texte `on-deep`.
  - Les tons sont accent, sun, skill-co, skill-ce, skill-ee et skill-eo.
  - Contrastes mesurés : `ink` sur un fond doux ≥ 12,5:1 ; `on-deep` sur un fond plein ≥ 6,4:1, dans les deux thèmes.
  - Sur le site, `<x-site.tone>` applique ces couleurs (fond doux, puis fond plein au survol et au focus).
