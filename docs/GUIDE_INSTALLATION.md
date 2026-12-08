# Guide d'installation

## Prérequis
- PHP 8.1 ou plus, avec les extensions `pdo_mysql` et `mbstring` (`php -m` pour vérifier).
- MySQL 8 ou MariaDB 10.6 et plus.
- Un navigateur avec accès internet (Tailwind, Montserrat et Font Awesome sont chargés par CDN ; voir « Production » pour s'en passer).

## 1. Installer la base
```bash
mysql -u root -p < database/schema.sql      # crée la base emploi_temps et ses tables, vues, triggers
mysql -u root -p < database/seed.sql        # données de démonstration
```
Pour une base **déjà installée**, appliquez seulement les scripts de `database/migrations/` que vous n'avez pas encore passés (ils sont rejouables). Les modules 1 à 4 et 7 n'en demandent aucun.

## 2. Compte MySQL dédié (ne pas utiliser root)
```sql
CREATE USER 'edt'@'localhost' IDENTIFIED BY 'un_mot_de_passe_solide';
GRANT SELECT, INSERT, UPDATE, DELETE ON emploi_temps.* TO 'edt'@'localhost';
```
Les droits de modification de structure ne sont pas nécessaires à l'exécution.

## 3. Configurer
Copier `app/config/local.example.php` en `app/config/local.php` :
```php
<?php return ['database' => ['user' => 'edt', 'password' => 'un_mot_de_passe_solide']];
```
Autres réglages (`app/config/app.php`) : délai d'inactivité (30 min), tentatives avant verrouillage (5), durée du verrou (15 min), longueur minimale des mots de passe (10), identité de l'établissement (en-tête des emplois du temps imprimés). `APP_ENV=production` masque les erreurs à l'écran.

## 4. Lancer
- **Développement** : `php -S localhost:8000 -t public public/index.php`, puis http://localhost:8000.
- **XAMPP / WAMP** : placer le dossier dans `htdocs` ; l'adresse est `http://localhost/emploi_temps/`. Le fichier `.htaccess` racine redirige vers `public/` et protège `app/`, `views/`, `database/`.
- **Serveur Apache/Nginx** : faire pointer la racine web sur `public/` uniquement ; activer HTTPS ; avec Nginx, rediriger toute URL qui n'est pas un fichier vers `public/index.php`.

## 5. Première connexion
Comptes de démonstration (mot de passe `Demo@2026!`) : `admin` (doit changer son mot de passe), `resp.demo` (enseignant + responsable), `ens.demo`, `etu.demo`, `etu.grt`, `etu.inactif` (désactivé).
**Avant toute mise en ligne** : changer ces mots de passe ou supprimer ces comptes, puis créer les vrais depuis l'espace administrateur.

## Production
- Compiler Tailwind au lieu du CDN (npm, `tailwindcss@3.4.17`, `content` couvrant `views/**/*.php` et `app/**/*.php`), héberger polices et icônes localement, puis ajouter un en-tête `Content-Security-Policy`.
- Sauvegarder la base régulièrement ; surveiller `storage/logs/php-error.log`.
- Si l'application est derrière un reverse proxy, adapter `client_ip()` (`app/helpers/functions.php`) pour lire l'adresse réelle depuis un en-tête de confiance.

## Dépannage
| Symptôme | Cause probable |
|---|---|
| Page blanche ou erreur 500 | extension `mbstring` ou `pdo_mysql` absente ; consulter `storage/logs/php-error.log` |
| « Connexion à la base de données impossible » | identifiants de `local.php`, droits de l'utilisateur MySQL |
| Page non stylée | pas d'accès aux CDN ; compiler Tailwind en local |
| Erreur 419 à l'envoi d'un formulaire | session expirée ou cookies bloqués : recharger la page |
| Erreur 404 partout sauf `/login.php` | réécriture d'URL absente : activer `mod_rewrite` ou la règle Nginx |
| Compte verrouillé | attendre 15 min, ou l'administrateur réinitialise le mot de passe |

## Tests
`tests/e2e/run_all.sh` rejoue toutes les suites (voir `tests/e2e/LISEZMOI.md`). **Il écrase la base** : l'utiliser uniquement sur une base de test.
