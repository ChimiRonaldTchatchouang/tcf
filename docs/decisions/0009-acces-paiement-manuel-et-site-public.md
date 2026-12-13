# 0009 : Offre unique, paiement manuel Orange Money et site public en Blade

Date : 13/12/2026. Statut : accepté.

**Contexte.** L'agrégateur de paiement (J6) attend le choix de chimi. Il veut ouvrir la plateforme maintenant avec une **offre unique de 3 000 FCFA pour 1 mois**, payée à la main par Orange Money (695850956), preuve envoyée par WhatsApp ou par un formulaire, et activée par l'admin. Les tests (diagnostic, entraînement) restent gratuits dès l'inscription ; les examens blancs sont visibles mais verrouillés. Il veut aussi un vrai site public : accueil, conseils et FAQ, contact, avec un assistant WhatsApp (688862707).

**Décision.**
- Table `passes` (celle de la conception) : `starts_at`, `ends_at` (null = sans limite), `revoked_at`, `source` (`manual` aujourd'hui, `payment` quand le webhook arrivera), `granted_by`, `contact_request_id`. `User::hasFullAccess()` lit le pass en cours ; un admin a toujours accès. Un nouveau mois s'ajoute à la fin d'un pass en cours.
- Prix, durée et numéros dans `config/cap7.php` (`offer`, `contact`), réglables par `.env` sans toucher au code : `OFFER_PRICE_XAF`, `OFFER_DAYS` (0 = sans limite), `PAY_ORANGE_NUMBER`, `PAY_ORANGE_NAME`, `CONTACT_PHONE`, `CONTACT_WHATSAPP`, `CONTACT_EMAIL`, `CONTACT_NOTIFY_EMAIL`.
- `POST /exams/{session}/start` renvoie **402** sans accès ; `GET /exams` renvoie `access.locked`. L'app montre un cadenas et l'écran `/app/offre`.
- Table `contact_requests` : preuves de paiement (capture facultative, stockage privé `storage/app/private/proofs`, servie seulement à un admin vérifié), questions, contacts de l'assistant WhatsApp. L'admin les traite dans « Demandes » et active l'accès en un geste ; tout est journalisé.
- **Le paiement manuel ne remplace pas l'agrégateur** : le jour où il est branché, son webhook crée un `pass` avec `source = payment` et reste la seule source de vérité de ce paiement.
- Site public en **Blade, sans JavaScript** (SEO, Fast 3G) : `/`, `/conseils`, `/contact`, `POST /contact`, `POST /whatsapp`. Sa feuille `site.css` est compilée par Vite avec les mêmes tokens que l'app (`source(none)` + vues Blade du site) ; Blade lit son nom dans `public/app/manifest.json`. Icônes Lucide copiées dans `<x-icon>` par `tools/site/icons.mjs`.
- L'assistant WhatsApp enregistre le contact (prénom, numéro, besoin) puis redirige vers `wa.me/237…` avec un message prérempli, vers notre numéro uniquement.
- Témoignages : **seulement de vrais résultats**, anonymisés (scores, au plus ville et mois de session), présentés comme « résultats réels d'élèves accompagnés par notre équipe ». Aucun faux avis.
- E-mails : signature commune (logo PNG, téléphone, lien WhatsApp, e-mail, mot d'encouragement qui change chaque jour) dans `mail/layout.blade.php`.

**Conséquences.** Ouverture possible sans agrégateur ; en contrepartie, l'activation dépend d'une vérification humaine (objectif : 24 h). Les pages publiques sont en français seulement pour l'instant (contenu provisoire à valider) ; l'anglais suivra.
