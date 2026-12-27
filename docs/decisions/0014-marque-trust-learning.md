# 0014 · La marque devient Trust Learning

Date : 2026-12-26 · Statut : accepté (demande de chimi). Remplace la marque Cap7.

## Décision

- **Nom visible** : « Trust Learning » partout où une personne le lit (site, app, espace admin, e-mails, agenda, application installée).
- **Logo** : l'Afrique et ses anneaux, avec « Trust Learning ». L'app et le site utilisent la version sans avion ni slogan, car la plateforme ne doit pas être associée à des services d'immigration.
  - Symbole sur tuile bleue : `trust-learning-mark.svg` (en-têtes, icône d'onglet, app installée).
  - Logo complet : `trust-learning-logo.svg` et ses PNG (e-mails, aperçu de partage).
- **Couleurs** : seuls les tokens `accent*` changent. Ils reprennent le bleu du logo en thème clair (`#0D5B82`) et son cyan éclairci en thème sombre (`#35B6EA`). Les couleurs des épreuves ne bougent pas.
- **Domaine et adresse d'envoi** : tcfacile.com et bonjour@tcfacile.com restent.

## Ce qui garde le nom cap7

- Les identifiants internes : `config/cap7.php`, commandes `cap7:*`, classe `Cap7Mail`, variables CSS `--cap-*`, base de données, journaux.
- Les clés `cap7.*` du navigateur, le cookie de session et le préfixe du cache : les renommer déconnecterait les apprenants et effacerait leurs brouillons.
- `cap7-mark-96.png` et `cap7-wordmark-400.png` dans `public/brand` : les e-mails déjà envoyés pointent vers ces noms ; les images montrent désormais le nouveau logo.

## Déploiement

`deploy/activate.sh` remplace `Cap7` par `Trust Learning` dans `APP_NAME` et `MAIL_FROM_NAME` du `.env` du serveur, seulement si la valeur est encore exactement `Cap7`.
