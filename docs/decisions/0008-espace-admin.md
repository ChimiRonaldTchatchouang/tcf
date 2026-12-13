# 0008 : Espace administrateur dans l'app React, code e-mail à chaque session

Date : 13/12/2026. Statut : accepté.

**Contexte.** Chimi a validé le « minimum » de la liste des éléments d'administration (vue d'ensemble, candidats, contenu et calibrage, correction IA, e-mails, système, accès et journal d'audit). Le paiement reste en attente du choix de l'agrégateur. Il a fourni deux maquettes dont il aime l'interface (rail d'icônes sombre, cartes arrondies, puces de chiffres clés, boutons ronds, carte sombre de statistiques) et demande de les mêler à la charte Cap7. La conception proposait Filament.

**Décision.**
- L'admin est écrit en **React dans l'app existante**, servi sur `/app/admin`, chargé à la demande (`React.lazy`) : il ne pèse rien dans le JS initial des candidats (143 Ko sur 150) et réutilise les tokens de la charte, i18n et TanStack Query. Filament aurait imposé son propre thème (Livewire, Tailwind séparé), loin des maquettes, et un second système d'interface à maintenir.
- L'API vit sous `/api/admin/*` (Sanctum, même cookie de session). Le middleware `admin` exige `role = admin` **et** un code à 6 chiffres reçu par e-mail (Resend) dans la session, valable 4 heures (`cap7.admin.verify_ttl_minutes`). Le bouton cadenas reverrouille l'espace.
- Le rôle n'est jamais assignable en masse. Le premier admin se crée une fois sur le serveur : `php artisan cap7:admin <e-mail>` (`--revoke` pour retirer). Ensuite, un admin peut en ajouter un autre depuis « Accès ».
- Toute action sensible (fiche ouverte, suspension, suppression, relance IA, tâche relancée ou supprimée, accès donné ou retiré) écrit une ligne dans `admin_audit_logs`.
- Un compte suspendu est déconnecté et ne reçoit plus d'e-mails automatiques. La suppression exige de retaper l'e-mail, et ne s'applique ni à soi-même ni à un autre admin.
- Santé du cron : une tâche `everyMinute` écrit un battement en cache ; l'admin alerte au-delà de 5 minutes.
- Coût IA : estimé à partir des jetons stockés et des prix publics de `config/cap7.php` (taux 1 $ ≈ 600 FCFA), jamais à partir de la facture. La clé n'est jamais renvoyée, seulement « configurée oui/non ».

**Conséquences.** Une seule base de code front ; l'admin profite des tests Vitest et du budget. En contrepartie, chaque écran admin est du code à maintenir (pas de CRUD généré). Après le premier déploiement, lancer `php artisan cap7:admin` une fois dans le Terminal cPanel.
