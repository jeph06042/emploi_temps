EDT Universitaire une plateforme gestion des emplois du temps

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

## Structure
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