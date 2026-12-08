# Module 7 (suite) — demandes de disponibilité, e-mail et WhatsApp

## Ce qui change

| Événement | Cloche (application) | E-mail | WhatsApp |
|---|---|---|---|
| Le responsable lance une demande de disponibilité | enseignants choisis | oui | oui |
| Un enseignant envoie sa réponse | responsable | oui | oui |
| Publication / modification d'un emploi du temps | étudiants concernés + enseignants intervenants | oui | oui |
| Nouvelles lignes du journal d'activité | administrateurs | oui (résumé) | non |

Les canaux de chaque événement se règlent dans `app/config/app.php` (clé `notifications.canaux`).

## Principe

Les pages web ne font qu'écrire dans la table `envoi_notification` (file d'attente) : la publication d'un emploi du temps reste instantanée,
même pour 300 étudiants. Le script `bin/envoyer_notifications.php`, lancé chaque minute, envoie les messages, réessaie 3 fois en cas d'échec,
et prépare le résumé du journal pour les administrateurs (un seul message regroupant les nouvelles lignes, pour rester sous la limite d'envoi de Gmail).

## Installation

1. **Base de données** : `mysql -u root -p emploi_temps < database/migration_module7b.sql` (une seule fois). Aucune donnée existante n'est modifiée.
2. **Fichiers** : copier l'archive par-dessus le projet. Fichiers remplacés : `app/models/{Notification,Emploi}.php`, `app/config/{app,menu}.php`, `views/notifications/index.php`.
   `app/config/app.php` et `menu.php` sont repartis de **tes** versions : relis-les si tu les as modifiés depuis.
3. **Routes** : ouvrir `routes_a_ajouter.txt` et appliquer les deux modifications dans `routes/web.php` (je n'ai pas remplacé ce fichier pour ne pas écraser les routes de tes autres modules).
4. **PHPMailer** : à la racine du projet, `composer require phpmailer/phpmailer`. Sans Composer : télécharger PHPMailer et copier son dossier `src` dans `app/lib/PHPMailer/src/`.
5. **Gmail** : activer la validation en 2 étapes sur le compte expéditeur, puis créer un « mot de passe d'application » (compte Google → Sécurité). Ne jamais utiliser le vrai mot de passe.
6. **WhatsApp (WAHA, open source)** :
   ```bash
   docker run -d --name waha --restart unless-stopped -p 3000:3000 -e WHATSAPP_API_KEY=une_cle_longue_et_secrete devlikeapro/waha
   ```
   Ouvrir `http://localhost:3000/dashboard`, démarrer la session `default` et scanner le QR code avec le téléphone **dédié** à l'application
   (WhatsApp → Appareils connectés). Vérifier la documentation de WAHA pour les limites de sa version gratuite.
7. **Configuration** : reporter dans ton `app/config/local.php` le bloc `app.notifications` de `local.example.php` (mot de passe Gmail, clé WAHA, `url_application`).
   Tant que `actif` vaut `false`, le canal n'envoie rien et ne met rien en file.
8. **Planification** :
   - Linux : `* * * * * php /chemin/emploi_temps/bin/envoyer_notifications.php`
   - Windows/XAMPP : Planificateur de tâches, toutes les minutes : `C:\xampp\php\php.exe C:\xampp\htdocs\emploi_temps\bin\envoyer_notifications.php`
   - Essai manuel : lancer la même commande dans un terminal.

## Parcours

- **Responsable** → *Disponibilités* : formulaire (objet, message, période concernée, date limite, enseignants), tableau de suivi (réponses reçues, enseignants sans réponse), liste des disponibilités.
- **Enseignant** → *Demandes de disponibilité* : ouvre la demande, ajoute ses créneaux, clique sur « Envoyer ma réponse ». Le responsable est alors prévenu. Si ta page « Mes disponibilités » (module 5) existe déjà, appelle simplement `DemandeDisponibilite::repondre($idDemande, $idPers)` depuis elle.
- Les enseignants **sans compte actif** sont ignorés (ils ne pourraient pas répondre) ; le responsable en est informé.

## Limites à connaître

- **WAHA n'est pas l'API officielle** : WhatsApp peut bloquer un numéro qui envoie en masse. Numéro dédié obligatoire, cadence limitée (4 à 6 s entre deux messages). Pour 300 étudiants, compter une vingtaine de minutes d'envoi.
- **Gmail** : environ 500 messages par jour. Une publication pour 300 étudiants + intervenants en consomme déjà une grande partie.
- Les numéros sont lus dans `personne.phone` ; un numéro à 9 chiffres commençant par 6 reçoit l'indicatif 237.
- Le résumé du journal inclut aussi les actions de l'administrateur lui-même ; `journal_exclure_actions` permet d'en retirer (ex. les connexions).
- Seules les lignes du journal **postérieures à la migration** sont envoyées.
- Une réponse n'est notifiée qu'une fois par enseignant et par demande.

## Vérifications à faire après installation (non exécutées de mon côté : je n'ai pas PHP dans mon environnement)

1. Connexion `resp.demo` → Disponibilités → lancer une demande vers `ens.demo` : ligne dans `demande_dispo`, notification chez `ens.demo`, lignes `EN_ATTENTE` dans `envoi_notification`.
2. Lancer `php bin/envoyer_notifications.php` : les lignes passent à `ENVOYE` (ou `ECHEC` avec le motif dans `erreur`).
3. `ens.demo` → Demandes → ajouter un créneau → « Envoyer ma réponse » : cloche + messages chez `resp.demo`.
4. Publier l'emploi de démonstration : cloche chez `etu.demo` et `ens.demo`, messages en file.
5. Se connecter en `admin` après quelques actions, relancer le script : notification « Journal » + e-mail.
