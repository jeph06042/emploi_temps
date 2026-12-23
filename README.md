# EDT Universitaire — gestion des emplois du temps

Application PHP 8 / MySQL 8 (PDO), MVC léger, Tailwind CSS, police Montserrat, Font Awesome 6.
Avancement : **module 1** (modèle de données), **module 2** (configuration, authentification, rôles, mise en page) et **module 3** (espace administrateur).

## Prérequis

- PHP 8.1+ avec les extensions `pdo_mysql` et `mbstring`
- MySQL 8+ (ou MariaDB 10.6+)
- Une connexion internet pour les CDN (Tailwind, Google Fonts, Font Awesome)

## Installation

1. Créer la base et les données de démonstration :
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
2. Créer un utilisateur MySQL dédié, aux droits limités :
   ```sql
   CREATE USER 'edt'@'localhost' IDENTIFIED BY 'un_mot_de_passe_solide';
   GRANT SELECT, INSERT, UPDATE, DELETE ON emploi_temps.* TO 'edt'@'localhost';
   ```
3. Renseigner l'accès dans `app/config/local.php` (copier `local.example.php`) :
   ```php
   <?php return ['database' => ['user' => 'edt', 'password' => 'un_mot_de_passe_solide']];
   ```
4. Lancer :
   ```bash
   php -S localhost:8000 -t public public/index.php
   ```
   Ouvrir http://localhost:8000. Sous XAMPP/WAMP, placer le dossier dans `htdocs` et ouvrir `http://localhost/emploi_temps/`.

## Comptes de démonstration (mot de passe : `Demo@2026!`)

| Identifiant | Rôles | Remarque |
|---|---|---|
| `admin` | ADMIN | doit changer son mot de passe à la première connexion |
| `resp.demo` | ENSEIGNANT + RESPONSABLE | accès aux espaces responsable et enseignant |
| `ens.demo` | ENSEIGNANT | |
| `etu.demo` | ETUDIANT | Génie Logiciel, semestre 5 |
| `etu.grt` | ETUDIANT | Génie Réseaux et Télécoms, semestre 5 |
| `etu.inactif` | ETUDIANT | compte désactivé : connexion refusée |

Changez ces mots de passe et supprimez ces comptes avant toute mise en ligne.

## Production

- `APP_ENV=production` masque les erreurs (journal dans `storage/logs/`).
- Compiler Tailwind au lieu du CDN (`npx tailwindcss -i … -o public/assets/css/tailwind.css --minify`) puis ajouter une politique `Content-Security-Policy`.
- Servir uniquement `public/` comme racine web, en HTTPS.

## Structure

```
app/config       configuration, connexion PDO, menus
app/helpers      session, CSRF, authentification, journal, routeur, validation, formulaires, pagination
app/middleware   AuthMiddleware (compte actif, rôles à jour), RoleMiddleware
app/models       Utilisateur, Statistique, Compte, Personne, Cours, Seance, Journal, Referentiel (CRUD générique)
app/controllers  AuthController, DashboardController
routes/web.php   table des routes et rôles requis
views/           layouts (guest, app), auth, 4 espaces, erreurs
database/        schema.sql, seed.sql
docs/            analyse MCD/MLD, comptes rendus de tests
tests/e2e        scénarios de bout en bout (Python, voir LISEZMOI.md)
```

## Modules

1. Modèle de données (`database/`, `docs/ANALYSE_MCD_MLD.md`) — **fait**
2. Configuration, authentification, rôles, mise en page — **fait**
3. Espace administrateur — **fait**
4. Espace responsable : programmation, conflits, publication, génération automatique
5. Espace enseignant
6. Espace étudiant
7. Notifications, tests finaux, documentation

## Module 3 — espace administrateur

| Menu | Fonctions |
|---|---|
| Utilisateurs & rôles | création de compte (mot de passe provisoire affiché une seule fois), modification, activation/désactivation, réinitialisation du mot de passe, attribution des rôles |
| Enseignants / Étudiants | enregistrement, modification, suppression (refusée si un compte existe), création du compte en même temps, rôle Responsable pédagogique |
| Départements, Filières, Niveaux, Formations | CRUD avec associations plusieurs-à-plusieurs (filière↔niveaux, formation↔départements/filières) |
| Années, Semestres, Créneaux | une seule année courante, semestre contenu dans son année, créneaux types de la grille |
| Cours, Séances, Salles | catalogue des cours (filières, titulaires), consultation des séances (suppression d'un brouillon), capacités des salles |
| Journal d'activité | filtres par action, date et texte ; détails JSON |

Règles appliquées côté serveur : un rôle Enseignant/Responsable exige un profil enseignant, un étudiant ne peut pas être rattaché à une filière
étrangère à sa formation, un administrateur ne peut ni se désactiver ni retirer son propre rôle, un compte désactivé est déconnecté à sa prochaine requête.

Les référentiels simples sont décrits dans `app/config/referentiels.php` : ajouter une entrée crée automatiquement les routes et les écrans.


# Module Directeur

Il **remplace** le premier `module_directeur.zip` : n'installez pas l'ancien.

## Installation
1. Sauvegarder la base et le code.
2. `mysql -u root -p emploi_temps < database/migration_directeur.sql`
3. Remplir puis exécuter `database/compte_directeur.sql`.
4. Générer `openssl rand -hex 32` et définir `APP_KEY` dans l'environnement PHP (jamais dans Git).
5. Copier `app/`, `views/` et `routes/web.php` aux emplacements correspondants (Emploi.php et les deux contrôleurs inclus).
6. Ajouter la redirection après connexion du rôle `DIRECTEUR` vers `directeur/dashboard`
   (AuthController ou DashboardController, non fournis).
7. Supprimer `ResponsableController.php` s'il n'est utilisé nulle part (aucune route ne l'appelle).
8. Supprimer les images de cachet et signature de `public/assets/images/`.

## Vues enseignant et étudiant
Pour afficher cachet et signature, ajoutez aux données de la vue :
`+ \App\Models\Validation::pourVue((int) $e['id'])`
Vérification d'un document : `/verifier?code=...`

## À savoir
- `views/directeur/messages.php` suppose les messages dans `$_SESSION['flash']` : adaptez à votre `Session`.
- Le CSRF est supposé vérifié par votre routeur sur tous les POST, comme pour vos autres contrôleurs. Vérifiez-le.
- Les emplois publiés avant le module n'ont ni cachet ni signature.
- `Emploi::publier` envoie déjà e-mail et WhatsApp via `Envoi` : n'ajoutez pas `module_notifications` pour la publication (doublons).
- Signature numérique sur les données, pas sur le fichier PDF. Certificat non reconnu : valeur de démonstration.

## Tests à faire
Envoyer ; tenter de modifier une séance (refus) ; signer avec un mauvais code (refus) ; signer ;
vérifier la notification des étudiants ; rejeter un autre brouillon ; signer une 2e période du même semestre.
