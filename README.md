EDT Universitaire

Application web de gestion des emplois du temps, conçue pour l’École Nationale Supérieure Polytechnique de Douala (ENSPD). Elle centralise la préparation, la validation et la consultation des emplois du temps.

Fonctionnalités

Espace 	Principales fonctions
Administrateur 	Utilisateurs, enseignants, étudiants, cours, référentiels, journal
Responsable pédagogique 	Création et génération des emplois du temps, séances, demandes de disponibilités, soumission
Directeur 	Signature ou rejet des emplois du temps, vérification publique (/verifier)
Enseignant 	Emploi du temps, cours, disponibilités, signalements
Étudiant 	Emploi du temps, cours, notifications

Des notifications peuvent aussi être envoyées par e-mail et WhatsApp.

Technologies

PHP (MVC léger, PDO), MySQL/MariaDB, Tailwind CSS, Font Awesome, Chart.js, PHPMailer.

Prérequis

• PHP 8.2+ avec pdo_mysql, mbstring et openssl
• MySQL 8+ ou MariaDB 10.6+
• Une connexion internet pour la police Montserrat (Google Fonts)

Installation

1. Cloner le projet

git clone https://github.com/jeph06042/emploi_temps.git
cd emploi_temps

2. Créer la base (base neuve uniquement)

Attention : schema.sql supprime les tables existantes. Respecter cet ordre :

mysql -u root -p < database/schema.sql
mysql -u root -p emploi_temps < database/seed.sql
mysql -u root -p emploi_temps < database/module_5.sql
mysql -u root -p emploi_temps < database/migration_disponibilites.sql
mysql -u root -p emploi_temps < database/migration_module7b.sql
mysql -u root -p emploi_temps < database/migration_directeur.sql

Sous PowerShell, l’opérateur < n’est pas disponible : utiliser l’invite de commandes (cmd).

3. Créer un utilisateur MySQL dédié

CREATE USER 'edt'@'localhost' IDENTIFIED BY 'un_mot_de_passe_solide';
GRANT SELECT, INSERT, UPDATE, DELETE ON emploi_temps.* TO 'edt'@'localhost';

4. Configurer

Créer app/config/local.php (ce fichier ne doit jamais être versionné) :

<?php
return ['database' => ['user' => 'edt', 'password' => 'un_mot_de_passe_solide']];

Pour les e-mails et WhatsApp, voir app/config/local.example.php et le guide dédié.

5. Lancer

php -S localhost:8000 -t public public/index.php

Ouvrir http://localhost:8000. Sous XAMPP/WAMP, placer le dossier dans htdocs puis ouvrir http://localhost/emploi_temps/.

Comptes de démonstration

Mot de passe : Demo@2026! (en local uniquement : changer ou supprimer ces comptes avant toute mise en ligne).

Identifiant 	Rôles 	Remarque
admin 	ADMIN 	Change son mot de passe à la première connexion
resp.demo 	ENSEIGNANT, RESPONSABLE
ens.demo 	ENSEIGNANT
etu.demo 	ETUDIANT 	Génie Logiciel, semestre 5
etu.grt 	ETUDIANT 	Génie Réseaux et Télécoms, semestre 5
etu.inactif 	ETUDIANT 	Compte désactivé

Aucun compte Directeur n’est inclus dans les données de démonstration.

Notifications automatiques

En local, planifier chaque minute :

php bin/envoyer_notifications.php

En production, le workflow GitHub Actions notifications.yml appelle l’application toutes les 5 minutes. Définir la même valeur secrète dans CRON_SECRET (hébergeur) et EDT_CRON_SECRET (GitHub).

Structure

app/         configuration, contrôleurs, modèles, helpers, middleware
bin/         envoi et diagnostic des notifications
database/    schéma, données de démonstration, migrations
docs/        analyse, guides, rapports de tests
public/      point d’entrée web et fichiers statiques
routes/      table des routes et rôles requis
tests/e2e/   tests de bout en bout (Python)
views/       interfaces par espace

Tests

Voir tests/e2e/LISEZMOI.md. Les tests écrasent la base : utiliser une base de test.

Documentation

• Guide d’installation
• Documentation technique
• Analyse MCD/MLD

Auteur

Jephté Dieu Victoire BAOUO