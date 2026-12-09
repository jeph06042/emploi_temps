# Guide pas à pas : activer les e-mails et WhatsApp (et dépanner)

Repères : projet dans `C:\xampp\htdocs\emploi_temps`, PHP de XAMPP dans `C:\xampp\php\php.exe`. Sous Linux, remplacer par `php`.
**Ordre conseillé** : A (base) → B (mail) → C (WhatsApp) → D (planification). Après chaque étape, lancer `php bin/tester_envoi.php etat`.

## A. Base de données et fichiers
1. Sauvegarder la base (phpMyAdmin → Exporter).
2. phpMyAdmin → base `emploi_temps` → onglet **SQL** → coller le contenu de `database/migration_module7b.sql` → Exécuter.
   (Le déclencheur contient `DELIMITER` : si phpMyAdmin refuse, utiliser le terminal : `C:\xampp\mysql\bin\mysql.exe -u root emploi_temps < database\migration_module7b.sql`.)
3. Copier le contenu de l'archive dans le projet, puis appliquer `routes_a_ajouter.txt` dans `routes/web.php`.

## B. E-mail avec Gmail
1. **Compte expéditeur** : crée un compte Gmail dédié (ex. `jephgodb.06@gmail.com`).
2. Sur ce compte : https://myaccount.google.com/security → activer la **validation en 2 étapes**.
3. Toujours dans Sécurité (ou chercher « Mots de passe des applications ») → créer un mot de passe d'application nommé « EDT » → Google affiche 16 caractères : **copie-les** (sans espaces).
4. **PHPMailer** :
   - Avec Composer : dans `C:\xampp\htdocs\emploi_temps`, `composer require phpmailer/phpmailer`.
   - Sans Composer : télécharger https://github.com/PHPMailer/PHPMailer/releases (Source code .zip), puis copier son dossier `src` dans `app\lib\PHPMailer\src\` (on doit avoir `app\lib\PHPMailer\src\PHPMailer.php`).
5. **Extension openssl** : XAMPP → Config (Apache) → `php.ini` → vérifier que `extension=openssl` n'est pas précédé de `;` → redémarrer Apache. (Le PHP en ligne de commande utilise le même `php.ini` sous XAMPP.)
6. Dans `app/config/local.php`, ajouter dans le tableau retourné (modèle : `local.example.php`) :
   ```php
   'app' => ['notifications' => [
       'url_application' => 'http://localhost/emploi_temps/public',
       'mail' => ['actif' => true, 'user' => 'jephgodb.06@gmail.com', 'password' => 'ftyz kcsk jdsv digy', 'from_email' => 'jephgodb.06@gmail.com'],
   ]],
   ```
7. Test : `C:\xampp\php\php.exe bin\tester_envoi.php email ton.adresse@gmail.com` → regarder la boîte **et les spams**.

## C. WhatsApp avec WAHA (gratuit, open source)
1. **Téléphone dédié** : une carte SIM / un numéro WhatsApp réservé à l'application (jamais ton numéro personnel : un blocage est possible).
2. **Docker Desktop** : installer https://www.docker.com/products/docker-desktop (Windows : activer WSL2 si demandé, redémarrer). Vérifier : `docker --version`.
3. Lancer WAHA (remplace la clé par une longue valeur secrète de ton choix) :
   ```
   docker run -d --name waha --restart unless-stopped -p 3000:3000 -e WHATSAPP_API_KEY=ma_cle_secrete_123 devlikeapro/waha
   ```
4. Ouvrir http://localhost:3000/dashboard (identifiants/clé : voir les messages de `docker logs waha` si demandés) → session **default** → **Start** → un QR code apparaît.
5. Sur le téléphone dédié : WhatsApp → **Appareils connectés** → **Connecter un appareil** → scanner le QR. Le statut de la session doit passer à **WORKING**.
6. Dans `local.php`, ajouter :
   ```php
   'whatsapp' => ['actif' => true, 'url' => 'http://localhost:3000', 'cle_api' => 'ma_cle_secrete_123'],
   ```
   (à l'intérieur de `'notifications' => [ ... ]`, à côté de `'mail'`).
7. Test : `C:\xampp\php\php.exe bin\tester_envoi.php whatsapp 237690000000` (ton numéro, avec l'indicatif, sans +).
8. Les numéros enregistrés dans `personne.phone` doivent avoir l'indicatif (`+237…`) ou 9 chiffres commençant par 6.
9. Si Docker est impossible sur ta machine : dis-le-moi, je te propose une alternative sous Node.js.

## D. Planification (envoi automatique chaque minute)
Windows : menu Démarrer → **Planificateur de tâches** → Créer une tâche → Déclencheurs : **Nouveau** → « Répéter la tâche toutes les **1 minute** », indéfiniment → Actions : **Démarrer un programme** :
- Programme : `C:\xampp\php\php.exe`
- Arguments : `C:\xampp\htdocs\emploi_temps\bin\envoyer_notifications.php`
Cocher « Exécuter même si l'utilisateur n'est pas connecté ». Linux : `* * * * * php /chemin/emploi_temps/bin/envoyer_notifications.php`.

**Les notifications de la cloche n'ont pas besoin de cette tâche** : elles sont immédiates. La tâche ne sert qu'aux e-mails et WhatsApp.

## Dépannage

Commencer par `php bin/tester_envoi.php etat` : il indique les extensions manquantes, la configuration, l'état de WAHA et les dernières erreurs d'envoi.

| Symptôme | Cause probable | Solution |
|---|---|---|
| `PHPMailer introuvable` | bibliothèque non installée | étape B.4 |
| `SMTP connect() failed` / `Could not connect` | openssl absent, port 587 bloqué (pare-feu, antivirus, réseau d'école) | B.5 ; essayer une autre connexion (partage 4G) ; sinon `'port' => 465, 'secure' => 'ssl'` |
| `Could not authenticate` / `535 Username and Password not accepted` | mot de passe normal au lieu du mot de passe d'application, ou validation en 2 étapes non activée | refaire B.2–B.3, recopier sans espaces |
| E-mail « envoyé » mais introuvable | dossier spam, adresse erronée dans `personne.email` | vérifier le spam et la fiche de la personne |
| `Envoi e-mail désactivé` | `'actif' => false` | passer à `true` dans `local.php` |
| `WhatsApp : passerelle injoignable` (cURL 7) | Docker/WAHA arrêté, mauvais port | `docker ps` ; `docker start waha` ; vérifier `url` |
| `WhatsApp : HTTP 401` | clé API différente | `cle_api` = valeur de `WHATSAPP_API_KEY` |
| `HTTP 422` / `HTTP 500`, message « session » | session non démarrée, QR non scanné, statut ≠ WORKING | étape C.4–C.5 |
| WhatsApp part sur un mauvais numéro / n'arrive pas | numéro sans indicatif ou non WhatsApp | corriger `personne.phone` |
| Les messages restent `EN_ATTENTE` | tâche planifiée absente, ou canal `actif` à `false` | lancer à la main `php bin\envoyer_notifications.php` ; étape D |
| Statut `ECHEC` | 3 tentatives ratées | lire la colonne `erreur` : `SELECT id_envoi, canal, destinataire, erreur FROM envoi_notification WHERE statut='ECHEC';` — après correction : `UPDATE envoi_notification SET statut='EN_ATTENTE', tentatives=0 WHERE statut='ECHEC';` |
| Rien n'est mis en file | canal inactif **au moment** de l'action : les messages ne sont pas créés | activer le canal puis refaire l'action |
| Pas de notification dans la cloche après « déclaration » | le déclencheur n'est pas installé, ou aucune demande en attente pour cet enseignant | `SHOW TRIGGERS LIKE 'dispo_ens';` doit lister `trg_dispo_ens_ai` ; l'enseignant doit être destinataire d'une demande non répondue |
| Erreur PHP au chargement des pages | route ou fichier manquant | journal Apache : `C:\xampp\apache\logs\error.log` |

Journal du script planifié : les erreurs sont écrites dans le journal d'erreurs PHP (`C:\xampp\php\logs\php_error_log` sous XAMPP).
