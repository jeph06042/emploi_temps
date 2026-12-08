# Documentation technique

## 1. Pile et principes
PHP 8 (sans framework), MySQL/MariaDB via PDO (requêtes préparées natives), HTML5, Tailwind CSS, JavaScript natif. Architecture MVC légère : un point d'entrée, un routeur, des contrôleurs minces, des modèles qui portent le SQL, des vues PHP échappées. Priorités : cohérence des données, respect des règles métier, contrôle d'accès **côté serveur**, fiabilité de la programmation.

## 2. Organisation
```
public/            index.php (point d'entrée unique), login.php, assets/ (css, js, images)
app/bootstrap.php  autoloader, configuration, erreurs, en-têtes de sécurité, session
app/config/        Config, Database (PDO), app.php, database.php, menu.php, referentiels.php
app/helpers/       Auth, Session, Csrf, Router, Logger, Validator, Form, Pagination, Password,
                   DbError, Duree, Grille, RegleMetierException, functions.php
app/middleware/    AuthMiddleware (compte actif, rôles relus), RoleMiddleware
app/models/        Utilisateur, Compte, Personne, Referentiel, Cours, Seance, Journal, Statistique,
                   Emploi, Planning, Conflits, Generateur, Consultation, Notification
app/controllers/   un contrôleur par domaine (Auth, Dashboard, Utilisateur, Enseignant, Etudiant,
                   Referentiel, Cours, Seance, Journal, EmploiTemps, SeancePlanning, Consultation, Notification)
routes/web.php     table des routes et des rôles requis
views/             layouts (guest, app), auth, admin (liste/formulaire génériques), responsable, notifications…
database/          schema.sql, seed.sql, migrations/
tests/e2e/         scénarios de bout en bout
```
**Cycle d'une requête** : `public/index.php` → `bootstrap` (config, session) → `Router::dispatch` → CSRF (si POST) → `AuthMiddleware` → `RoleMiddleware` → contrôleur → modèle(s) → vue. Les paramètres de route numériques sont convertis en entiers.

## 3. Base de données
Héritage `personne` → `enseignant` / `etudiant` (exclusif, contrôlé par triggers). Structure : `departement`, `filiere`, `niveau`, `formation`, `annee_acad`, `semestre`, `salle`, `creneau`, associations `contenir`, `proposer`, `appartenir`. Enseignement : `cours`, `cours_filiere`, `dispenser`, `suivre`, `dispo_ens`. Planification : `emploi_temps`, `seance`, `seance_enseignant`. Accès : `role`, `utilisateur`, `utilisateur_role`. Suivi : `notification`, `journal_action`.
Points clés :
- Un compte appartient à une personne ; **RESPONSABLE est un rôle, pas une entité** : le trigger `trg_utilisateur_role_bi` exige un profil enseignant.
- `emploi_temps.statut` ∈ BROUILLON / PUBLIE / ARCHIVE ; l'index unique sur `cle_publication` (colonne calculée) garantit **un seul emploi publié** par formation, filière et semestre.
- `etudiant (id_formation, id_filiere)` et `emploi_temps (id_formation, id_filiere)` référencent `appartenir` : cohérence parcours.
- Vues : `v_seance_detail`, `v_cours_heures_programmees` (heures programmées, jamais stockées).
Les écarts avec le MCD/MLD d'origine sont justifiés dans `docs/ANALYSE_MCD_MLD.md`.

## 4. Rôles et droits
| Espace | Rôle requis | Peut |
|---|---|---|
| Administrateur | ADMIN | comptes, rôles, enseignants, étudiants, référentiels, cours, salles, journal |
| Responsable | RESPONSABLE | emplois du temps (création, programmation, conflits, génération, publication, révision, archivage) |
| Enseignant | ENSEIGNANT ou RESPONSABLE | (module 5) |
| Étudiant | ETUDIANT | (module 6) ; notifications |
| Tous | authentifié | changer son mot de passe, notifications de son espace |
Un RESPONSABLE accède aussi à l'espace enseignant. Les rôles sont **relus en base à chaque requête** : retirer un rôle ou désactiver un compte agit immédiatement.

## 5. Sécurité
| Mesure | Où |
|---|---|
| Mots de passe : `password_hash` / `password_verify`, rehash automatique, mots de passe provisoires aléatoires affichés une fois | `AuthController`, `Password` |
| Requêtes préparées, noms de colonnes issus uniquement de la configuration | `Database`, `Referentiel` |
| CSRF sur tout POST | `Router`, `Csrf` |
| XSS : échappement `e()` de toute sortie | vues, `Form` |
| Session : cookie HttpOnly/SameSite, mode strict, régénération à la connexion, expiration par inactivité, liaison au navigateur | `Session`, `Auth` |
| Verrouillage après 5 échecs, message d'erreur générique, temps égalisé pour les identifiants inconnus | `AuthController`, `Utilisateur` |
| Autorisations par rôle côté serveur ; filtres sur l'identifiant de session (jamais celui de l'URL) | `RoleMiddleware`, modèles |
| Journal des opérations sensibles (sans mots de passe) | `Logger` → `journal_action` |
| Verrou applicatif sur « vérifier puis écrire » du planning ; transactions | `Database::avecVerrou`, `transaction` |
| Accès directs interdits : `.htaccess` (racine, app, views, database…) ; racine web = `public/` | |

## 6. Règles métier principales
- **Conflits** (`Conflits.php`) : enseignant, salle, indisponibilité, capacité, hors semestre, hors période, volume horaire, étudiants simultanés ; séances communes de tronc commun tolérées et comptées une fois. Détails : `docs/MODULE_4.md`.
- **Publication** : atomique ; revalidation complète, archivage de la version précédente, notifications individuelles. Modifier un emploi publié = **réviser** (copie en brouillon).
- **Notifications** : `Notification::notifier()` ; comptes actifs uniquement. Détails : `docs/MODULE_7.md`.

## 7. Étendre l'application
- **Nouveau référentiel simple** : ajouter une entrée à `app/config/referentiels.php` ; routes et écrans sont générés.
- **Nouvelle page de liste ou de formulaire** : réutiliser `views/admin/list.php` et `form.php` en leur passant colonnes, lignes, filtres, champs.
- **Nouvelle notification** : appeler `Notification::notifier(...)` depuis le contrôleur ou le modèle concerné, dans la même transaction que l'événement.
- **Nouvelle route protégée** : déclarer dans `routes/web.php` avec `['roles' => [...]]`.

## 8. État d'avancement et limites
Livrés : modules 1 à 4 et 7. À venir : module 5 (espace enseignant) et module 6 (espace étudiant : consultation de l'emploi du temps publié, restreinte par requête SQL à sa formation, sa filière et son semestre).
Limites connues : génération automatique gloutonne (non optimale) ; pas d'e-mail ni de SMS ; tests exécutés sur MariaDB 10.11, à rejouer sur MySQL 8 ; rendu visuel non vérifié automatiquement.
