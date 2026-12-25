# Canal SMS (SMS Gateway for Android)

## Fonctionnement
Bouton du responsable → file `envoi_notification` → `bin/envoyer_notifications.php` → téléphone → SMS.
Seule la demande de disponibilité part par SMS (réglage `canaux` dans `app/config/app.php`).
Statut ENVOYE = accepté par la passerelle, pas forcément reçu : vérifier l'application du téléphone.

## 1. Test en local
1. Sauvegarder la base, puis exécuter `database/migration_sms.sql` (une fois).
2. Ajouter le bloc `sms` de `app/config/local.example.php` dans `app/config/local.php`
   (IP, identifiant, mot de passe du mode Local ; phrase_secrete vide).
3. `php bin/tester_envoi.php sms 2376XXXXXXXX`
4. Lancer une demande à un enseignant de test portant votre numéro, puis `php bin/envoyer_notifications.php`.
   Attention : ce script envoie tous les messages en attente (e-mails compris).

## 2. Production (EthioDeploy)
1. Téléphone : activer Cloud Server, mettre en ligne, définir Settings → Encryption → Passphrase.
2. Exécuter `migration_sms.sql` dans l'éditeur SQL d'EthioDeploy AVANT de déployer le code.
3. Variables d'environnement :
   - SMS_GATEWAY_URL = https://api.sms-gate.app/3rdparty/v1/messages
   - SMS_GATEWAY_USER, SMS_GATEWAY_PASSWORD : identifiants du mode Cloud
   - SMS_GATEWAY_PASSPHRASE : la même phrase que sur le téléphone
4. git push, puis tester avec un seul enseignant.
5. L'envoi suit GitHub Actions (prévu toutes les 5 minutes, parfois plus tard) ;
   « Run workflow » le déclenche à la main.

## Dépannage
| Erreur | Cause probable |
|---|---|
| passerelle injoignable | IP changée, service arrêté, Wi-Fi différent, ou hébergeur bloquant la sortie |
| HTTP 401 | identifiant ou mot de passe (Local et Cloud sont différents) |
| Accepté mais non reçu | téléphone hors ligne, crédit/forfait, permission SMS, phrase secrète différente |
| Data truncated (canal) | migration_sms.sql non exécutée |
