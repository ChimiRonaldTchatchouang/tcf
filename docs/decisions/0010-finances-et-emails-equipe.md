# 0010 : Comptabilité, abonnements et e-mails de l'équipe dans l'admin

Date : 13/12/2026. Statut : accepté.

**Contexte.** Avec l'offre unique activée à la main (ADR 0009), chimi veut suivre l'argent encaissé par apprenant, voir les abonnements en cours et les jours restants, et écrire des e-mails personnalisés à un apprenant ou à tous, via Resend.

**Décision.**
- **Source des chiffres** : la table `passes`. Recette = somme de `amount_xaf` des pass non retirés ; un pass retiré (erreur, remboursement) est compté à part. À l'activation manuelle, l'admin peut saisir le montant reçu (vide = prix de l'offre, 0 = accès offert). Quand l'agrégateur arrivera, son webhook créera des pass `source = payment` avec le montant réel : les écrans ne changent pas.
- **Les pass survivent à la suppression d'un compte** : `passes.user_id` passe en `nullOnDelete` et `passes.user_email` garde l'e-mail d'alors, pour que la comptabilité reste juste.
- Écran **Finances** (`/app/admin/finances`) : recette totale, du mois, par apprenant, offerts, retirés, recette par mois sur 12 mois, chiffres par apprenant, export CSV (séparateur `;`, BOM pour Excel). Onglet **Abonnements** : en cours, fin sous 7 jours, expirés depuis moins de 60 jours, avec jours restants (arrondis au jour supérieur).
- **E-mails de l'équipe** (`/app/admin/emails/ecrire`) : texte brut mis en page Cap7 (logo, signature), `{prenom}` remplacé, bouton facultatif vers l'app, l'offre ou les examens. Groupes : tous, abonnés en cours, fin sous 7 jours, expirés, jamais abonnés, inactifs depuis 7 jours. Jamais aux suspendus ni aux admins.
- Envoi groupé : l'admin recopie le nombre de destinataires ; un job met un e-mail par personne en file, espacés de `ADMIN_MAIL_PER_SECOND` (2 par défaut, limite de Resend) ; chaque envoi est noté dans `email_logs` (`message_<id>`), ce qui évite les doublons si le job est relancé. Lien de désabonnement « nouvelles » (`user_settings.email_news`) dans les envois groupés ; un message à une seule personne est un e-mail de service, sans désabonnement.
- Aperçu réel (rendu serveur dans une iframe `sandbox`) et essai envoyé à l'admin seul. Tout envoi est journalisé dans l'audit.

**Conséquences.** Le quota Resend compte : l'offre gratuite plafonne à 100 e-mails par jour et 3 000 par mois, e-mails automatiques compris. Un envoi à tous peut donc demander une offre payante quand la base grandit.
