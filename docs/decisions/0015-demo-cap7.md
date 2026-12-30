# 0015 · Démo Cap7 séparée

Date : 2026-12-30 · Statut : accepté (demande de chimi).

tcfacile.com est vendu et porte la marque Trust Learning. Pour présenter la plateforme à un autre client, la version Cap7 d'avant l'ADR 0014 est remise en ligne à part.

- **Code** : branche Cap7 (main sans la PR 29). **Ne pas la fusionner dans main** : cela annulerait la marque Trust Learning.
- **Déploiement** : Actions > Déploiement > Run workflow, depuis la branche Cap7, cible `demo` → branche `deploy-demo`. Installation unique : `bash ~/setup-tcf.sh demo`.
- **Isolation** : `~/apps/demo`, base `<compte>_cap7demo`, `demo.tcfacile.com`. Aucun compte ni donnée du staging ou de la production n'est repris. `APP_ENV=demo` : non indexé par les moteurs.
- **E-mails** : envoi Resend repris du staging, sous le nom Cap7. Les demandes du formulaire restent dans l'admin de la démo (`CONTACT_NOTIFY_EMAIL` vide), pour ne pas arriver chez l'acheteur de tcfacile.com.
- **Pied de page** : « tcfacile.com » retiré.
