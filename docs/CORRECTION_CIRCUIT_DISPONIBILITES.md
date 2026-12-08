# Correction du circuit des disponibilités — Module 4

## Règle fonctionnelle

- Le responsable pédagogique lance une demande, sélectionne les enseignants,
  fixe une date limite et choisit E-mail ou SMS.
- L'enseignant se connecte à son espace et saisit uniquement ses propres
  disponibilités/indisponibilités.
- Le responsable consulte les déclarations et les utilise pour planifier les séances.
- Aucun identifiant d'enseignant n'est accepté depuis le formulaire de déclaration :
  le contrôleur utilise `Auth::persId()`.

## Fichiers à intégrer

Copier les fichiers de ce correctif dans le projet en conservant les chemins :

- `app/controllers/DisponibiliteController.php` (nouveau)
- `app/models/Disponibilite.php` (nouveau)
- `app/controllers/ResponsableController.php` (remplace l'ancien)
- `views/responsable/disponibilites.php` (remplace l'ancien)
- `views/enseignant/disponibilites.php` (nouveau)
- `routes/web.php` (remplace le fichier routes)
- `app/config/menu.php` (remplace le fichier menu)
- `database/migration_disponibilites.sql` (à exécuter une fois)

Le modèle `Programmation.php` reste en place : ses contrôles de conflits
continuent à lire la table `dispo_ens`.

## Configuration des notifications

### E-mail
Le contrôleur utilise `mail()`. Il faut configurer le service mail de PHP
dans XAMPP/Apache ou sur le serveur SMTP de déploiement. La configuration
`mail.from` est facultative.

### SMS
Aucun fournisseur SMS n'existe dans le projet initial. Le code prévoit un
adaptateur HTTP générique : l'endpoint configuré doit accepter un POST JSON
`{"to":"...","message":"..."}` et répondre avec un code HTTP 2xx.
Renseigner `sms.endpoint` et, si nécessaire, `sms.token` dans le fichier local.php.
Adapter `envoyerSms()` au format réel de l'API de l'opérateur/fournisseur choisi.

## Prérequis de fonctionnement

- Chaque enseignant destinataire doit avoir un compte utilisateur actif afin
  de pouvoir se connecter et répondre. Les profils sans compte sont désactivés
  dans la liste de sélection.
- Les enseignants qui ont aussi le rôle RESPONSABLE peuvent accéder aux deux espaces.
- Les formulaires POST doivent conserver le champ CSRF comme dans les autres vues.
- Les demandes et leurs destinataires sont conservés dans les deux nouvelles tables.
- Le bouton « Marquer cette demande comme traitée » clôt la réponse ; la saisie
  des créneaux reste indépendante afin de permettre plusieurs déclarations.

## Test manuel

1. Se connecter avec un compte RESPONSABLE.
2. Ouvrir `/responsable/disponibilites`.
3. Sélectionner des enseignants possédant un compte, choisir E-mail ou SMS,
   saisir un titre, un message et une date limite, puis envoyer.
4. Se connecter avec un compte ENSEIGNANT destinataire.
5. Ouvrir `/enseignant/disponibilites`, ajouter plusieurs créneaux disponibles
   ou indisponibles, puis marquer la demande comme traitée.
6. Revenir dans l'espace responsable et vérifier les déclarations.
7. Créer un brouillon d'emploi et vérifier que les contrôles de conflits
   de `Programmation::conflits()` utilisent les disponibilités saisies.

## Limite à connaître

L'envoi réel des e-mails dépend de la configuration SMTP/PHP du serveur.
L'envoi réel des SMS dépend du fournisseur externe et de son contrat d'API ;
les identifiants du fournisseur ne sont pas présents dans les fichiers fournis.
