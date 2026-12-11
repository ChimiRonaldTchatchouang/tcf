# 0004 : Comptes par e-mail et e-mails automatiques via Resend

Date : 2026-12-11. Statut : accepté (décision de chimi).

## Contexte

Le jalon J2 prévoyait un compte par téléphone avec un code par SMS, sans fournisseur choisi. chimi a décidé que
tout passerait par e-mail, depuis le domaine tcfacile.com, avec Resend.

## Décision

- Le compte est identifié par l'adresse e-mail ; le code à 6 chiffres part par e-mail. Le téléphone devient facultatif.
- Envoi via le pilote `resend` de Laravel (`resend/resend-php`), depuis le domaine vérifié `tcfacile.com`
  (expéditeur `bonjour@tcfacile.com`, vérifié le 2026-12-11). Un sous-domaine dédié reste possible plus tard
  pour isoler la réputation d'envoi.
- La clé `RESEND_API_KEY` vit dans le `.env` du serveur, écrit par `deploy/configure-mail.sh` (saisie masquée).
  Pas de secret GitHub : le déploiement est en mode pull (ADR 0002).
- E-mails : code (envoi immédiat), programme à l'inscription et à chaque recalcul (liens « Ajouter à Google Agenda »
  et fichier .ics joint), e-mail du jour à partir de 7 h locales, relances après 2 et 5 jours sans activité,
  arrêt de l'e-mail du jour après 7 jours d'absence. Les notes des examens blancs (J4) et des corrections EE (J5)
  passeront par le même canal.
- Pas de worker permanent : `schedule:run` (cron chaque minute) lance `queue:work --stop-when-empty` et
  `cap7:emails` toutes les 15 minutes. `email_logs` rend les envois rejouables sans doublon.
- Désabonnement par lien signé, y compris l'en-tête `List-Unsubscribe` « un clic ».

## Conséquences

- Tant que `MAIL_MAILER=log` (staging sans Resend), l'API renvoie le code hors production pour tester.
- Les apprenants sans accès régulier à leur boîte mail sont moins bien servis ; WhatsApp pourra s'ajouter plus tard.
