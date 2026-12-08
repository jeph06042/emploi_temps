-- =====================================================================
--  EDT Universitaire — jeu de données de démonstration
--  Mot de passe de tous les comptes de démo : Demo@2026!
--  (noms d'enseignants fictifs ; intitulés de cours tirés de l'exemple ENSPD)
-- =====================================================================
SET NAMES utf8mb4;
USE emploi_temps;

INSERT INTO role (id_role, code, libelle) VALUES
 (1,'ADMIN','Administrateur'),(2,'RESPONSABLE','Responsable pédagogique'),
 (3,'ENSEIGNANT','Enseignant'),(4,'ETUDIANT','Étudiant');

INSERT INTO personne (id_pers, matricule, nom, prenom, phone, email) VALUES
 (1,NULL,'Administrateur','Système','+237600000001','admin@demo.local'),
 (2,'ENS-001','Nkomo','Paul','+237600000002','paul.nkomo@demo.local'),
 (3,'ENS-002','Mbarga','Alice','+237600000003','alice.mbarga@demo.local'),
 (4,'ENS-003','Essama','Rodrigue','+237600000004','rodrigue.essama@demo.local'),
 (5,'ENS-004','Tchoupo','Linda','+237600000005','linda.tchoupo@demo.local'),
 (6,'ETU-0001','Fouda','Samuel','+237600000006','samuel.fouda@demo.local'),
 (7,'ETU-0002','Ngo Bassong','Marie','+237600000007','marie.ngobassong@demo.local'),
 (8,'ETU-0003','Abena','Cédric','+237600000008','cedric.abena@demo.local');

INSERT INTO enseignant (id_pers, specialite, grade) VALUES
 (2,'Génie logiciel','Maître de conférences'),
 (3,'Réseaux informatiques','Chargé de cours'),
 (4,'Électronique et mathématiques','Professeur'),
 (5,'Bases de données','Chargé de cours');

INSERT INTO departement (id_depart, nom_depart, chef_depart) VALUES
 (1,'Génie Informatique et Télécommunications',4);

INSERT INTO niveau (id_niveau, libelle_niveau) VALUES
 (1,'Niveau 1'),(2,'Niveau 2'),(3,'Niveau 3'),(4,'Niveau 4'),(5,'Niveau 5');

INSERT INTO filiere (id_filiere, libelle_filiere, id_depart) VALUES
 (1,'Génie Logiciel',1),(2,'Génie Réseaux et Télécommunications',1);

INSERT INTO contenir (id_filiere, id_niveau) VALUES
 (1,3),(1,4),(1,5),(2,3),(2,4),(2,5);

INSERT INTO formation (id_formation, libelle_formation, cycle, nombre_semestre) VALUES
 (1,'Formation initiale','Ingénieur',10);
INSERT INTO proposer (id_formation, id_depart) VALUES (1,1);
INSERT INTO appartenir (id_formation, id_filiere) VALUES (1,1),(1,2);

INSERT INTO annee_acad (id_annee, libelle_annee, date_debut, date_fin, est_courante) VALUES
 (1,'2026/2027','2026-10-01','2027-07-31',1);
INSERT INTO semestre (id_semestre, numero, libelle_semestre, date_debut, date_fin, id_annee) VALUES
 (1,5,'Semestre 5','2026-10-05','2027-02-26',1),
 (2,6,'Semestre 6','2027-03-08','2027-07-16',1);

INSERT INTO salle (id_salle, libelle_salle, capacite, id_depart) VALUES
 (1,'15BS1',120,1),(2,'33BP2',80,1),(3,'Amphi 500',500,1),(4,'Labo Info 1',40,1);

INSERT INTO creneau (id_creneau, libelle, heure_debut, heure_fin, ordre) VALUES
 (1,'Matin','07:30:00','11:30:00',1),(2,'Après-midi','12:00:00','16:00:00',2);

INSERT INTO etudiant (id_pers, id_formation, id_filiere, numero_semestre) VALUES
 (6,1,1,5),(7,1,2,5),(8,1,1,5);

INSERT INTO cours (id_cours, code_cours, libelle_cours, volume_hre, id_formation, numero_semestre) VALUES
 (1,'EPD-GIT-3021','Concepts généraux des systèmes d''information',45,1,5),
 (2,'EPD-GIT-3012','Logique et structures discrètes',45,1,5),
 (3,'EPD-GIT-3031','Programmation pour bases de données (langage SQL)',45,1,5),
 (4,'EPD-GIT-3013','Recherche opérationnelle',45,1,5),
 (5,'EPD-TCO-3113','Éducation civique et sportive',15,1,5),
 (6,'EPD-TCO-3091','Programmation JEE',45,1,5),
 (7,'EPD-GIT-3032','Développement web statique',45,1,5),
 (8,'EPD-GIT-3011','Réseaux LAN',45,1,5),
 (9,'EPD-GIT-3111','Téléphonie et commutation',45,1,5),
 (10,'EPD-GIT-3121','Théorie des champs et physique des ondes',45,1,5),
 (11,'EPD-GIT-3112','Circuits numériques',45,1,5),
 (12,'EPD-GIT-3092','Électronique et systèmes des télécommunications',45,1,5),
 (13,'EPD-GIT-3122','Réalisation des circuits intégrés',45,1,5);

INSERT INTO cours_filiere (id_cours, id_filiere) VALUES
 (1,1),(2,1),(3,1),(6,1),(7,1),
 (4,1),(4,2),(5,1),(5,2),(8,1),(8,2),
 (9,2),(10,2),(11,2),(12,2),(13,2);

INSERT INTO dispenser (id_pers, id_cours, heure_eff) VALUES
 (2,6,0),(2,7,0),(3,1,0),(3,8,0),(4,2,0),(4,11,0),(5,3,0),(5,9,0);

INSERT INTO dispo_ens (id_pers, jour, heure_debut, heure_fin, type_dispo, commentaire) VALUES
 (3,'LUNDI','07:30:00','11:30:00','DISPONIBLE',NULL),
 (3,'MARDI','12:00:00','16:00:00','INDISPONIBLE','Réunion pédagogique'),
 (4,'MERCREDI','07:30:00','16:00:00','DISPONIBLE',NULL);

INSERT INTO utilisateur (id_utilisateur, id_pers, login, mot_de_passe_hash, est_actif, doit_changer_mdp) VALUES
 (1,1,'admin','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',1,1),
 (2,2,'resp.demo','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',1,0),
 (3,3,'ens.demo','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',1,0),
 (4,6,'etu.demo','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',1,0),
 (5,8,'etu.inactif','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',0,0),
 (6,7,'etu.grt','$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2',1,0);

INSERT INTO utilisateur_role (id_utilisateur, id_role) VALUES
 (1,1),(2,3),(2,2),(3,3),(4,4),(5,4),(6,4);

-- Emploi du temps de démonstration : BROUILLON (donc invisible pour les étudiants)
INSERT INTO emploi_temps (id_emploi, date_debut, date_fin, id_formation, id_filiere, id_semestre, statut, cree_par) VALUES
 (1,'2026-11-09','2026-12-10',1,1,1,'BROUILLON',2);
INSERT INTO seance (id_seance, libelle_seance, id_emploi, id_cours, id_salle, date_seance, heure_debut, heure_fin, type_seance) VALUES
 (1,'Concepts généraux des SI',1,1,1,'2026-11-09','07:30:00','11:30:00','CM'),
 (2,'Concepts généraux des SI',1,1,1,'2026-11-10','07:30:00','11:30:00','CM'),
 (3,'Logique et structures discrètes',1,2,1,'2026-11-11','07:30:00','11:30:00','CM'),
 (4,'Recherche opérationnelle',1,4,1,'2026-11-09','12:00:00','16:00:00','CM');
INSERT INTO seance_enseignant (id_seance, id_pers) VALUES (1,3),(2,3),(3,4),(4,4);

INSERT INTO notification (id_utilisateur, type_notif, titre, message) VALUES
 (4,'INFO','Bienvenue','Votre compte est actif. Vous serez notifié dès la publication de votre emploi du temps.');
