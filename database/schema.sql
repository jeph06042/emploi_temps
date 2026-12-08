-- =====================================================================
--  EDT Universitaire — Module 1 : schéma relationnel (MySQL 8+)
--  Référence : MCD / MLD fournis, corrigés selon les règles métier du
--  cahier des charges (voir docs/ANALYSE_MCD_MLD.md).
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS emploi_temps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE emploi_temps;

DROP VIEW  IF EXISTS v_cours_heures_programmees;
DROP VIEW  IF EXISTS v_seance_detail;
DROP TABLE IF EXISTS journal_action, notification, utilisateur_role, utilisateur, role,
    seance_enseignant, seance, emploi_temps, creneau, dispo_ens, suivre, dispenser,
    cours_filiere, cours, salle, semestre, annee_acad, appartenir, proposer, contenir,
    filiere, formation, niveau, departement, etudiant, enseignant, personne;

-- ---------------------------------------------------------------------
-- 1. Héritage PERSONNE -> ENSEIGNANT / ETUDIANT
-- ---------------------------------------------------------------------
CREATE TABLE personne (
  id_pers        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  matricule      VARCHAR(30)  NULL,
  nom            VARCHAR(80)  NOT NULL,
  prenom         VARCHAR(80)  NOT NULL,
  phone          VARCHAR(25)  NULL,
  email          VARCHAR(150) NOT NULL,
  date_creation  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pers),
  CONSTRAINT uq_personne_email UNIQUE (email),
  CONSTRAINT uq_personne_matricule UNIQUE (matricule)
) ENGINE=InnoDB;

CREATE TABLE enseignant (
  id_pers     INT UNSIGNED NOT NULL,
  specialite  VARCHAR(120) NULL,
  grade       VARCHAR(60)  NULL,
  PRIMARY KEY (id_pers),
  CONSTRAINT fk_enseignant_personne FOREIGN KEY (id_pers) REFERENCES personne(id_pers) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Structure académique
-- ---------------------------------------------------------------------
CREATE TABLE departement (
  id_depart    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_depart   VARCHAR(150) NOT NULL,
  chef_depart  INT UNSIGNED NULL,               -- FK vers enseignant (corrige le MLD : champ libre)
  PRIMARY KEY (id_depart),
  CONSTRAINT uq_departement_nom UNIQUE (nom_depart),
  CONSTRAINT fk_departement_chef FOREIGN KEY (chef_depart) REFERENCES enseignant(id_pers) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE niveau (
  id_niveau       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_niveau  VARCHAR(60)  NOT NULL,
  PRIMARY KEY (id_niveau),
  CONSTRAINT uq_niveau_libelle UNIQUE (libelle_niveau)
) ENGINE=InnoDB;

CREATE TABLE filiere (
  id_filiere       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_filiere  VARCHAR(150) NOT NULL,
  id_depart        INT UNSIGNED NOT NULL,       -- AVOIR (1,1)
  PRIMARY KEY (id_filiere),
  CONSTRAINT uq_filiere_libelle UNIQUE (libelle_filiere),
  CONSTRAINT fk_filiere_departement FOREIGN KEY (id_depart) REFERENCES departement(id_depart)
) ENGINE=InnoDB;

CREATE TABLE contenir (                          -- FILIERE (1,n) <-> (1,n) NIVEAU
  id_filiere INT UNSIGNED NOT NULL,
  id_niveau  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_filiere, id_niveau),
  CONSTRAINT fk_contenir_filiere FOREIGN KEY (id_filiere) REFERENCES filiere(id_filiere) ON DELETE CASCADE,
  CONSTRAINT fk_contenir_niveau  FOREIGN KEY (id_niveau)  REFERENCES niveau(id_niveau)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE formation (
  id_formation        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_formation   VARCHAR(150) NOT NULL,
  cycle               VARCHAR(60)  NOT NULL,       -- "cycle_" dans le MLD (faute de frappe)
  nombre_semestre     TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_formation),
  CONSTRAINT uq_formation_libelle UNIQUE (libelle_formation, cycle),
  CONSTRAINT ck_formation_nb_sem CHECK (nombre_semestre BETWEEN 1 AND 12)
) ENGINE=InnoDB;

CREATE TABLE proposer (                          -- DEPARTEMENT <-> FORMATION
  id_formation INT UNSIGNED NOT NULL,
  id_depart    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_formation, id_depart),
  CONSTRAINT fk_proposer_formation FOREIGN KEY (id_formation) REFERENCES formation(id_formation) ON DELETE CASCADE,
  CONSTRAINT fk_proposer_depart    FOREIGN KEY (id_depart)    REFERENCES departement(id_depart)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appartenir (                        -- FILIERE <-> FORMATION
  id_formation INT UNSIGNED NOT NULL,
  id_filiere   INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_formation, id_filiere),
  CONSTRAINT fk_appartenir_formation FOREIGN KEY (id_formation) REFERENCES formation(id_formation) ON DELETE CASCADE,
  CONSTRAINT fk_appartenir_filiere   FOREIGN KEY (id_filiere)   REFERENCES filiere(id_filiere)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE annee_acad (
  id_annee        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_annee   VARCHAR(20) NOT NULL,
  date_debut      DATE NOT NULL,
  date_fin        DATE NOT NULL,
  est_courante    TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_annee),
  CONSTRAINT uq_annee_libelle UNIQUE (libelle_annee),
  CONSTRAINT ck_annee_dates CHECK (date_fin > date_debut)
) ENGINE=InnoDB;

CREATE TABLE semestre (
  id_semestre       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero            TINYINT UNSIGNED NOT NULL,     -- AJOUT : rang du semestre (S5, S6…) pour relier cours et étudiants
  libelle_semestre  VARCHAR(60) NOT NULL,
  date_debut        DATE NOT NULL,
  date_fin          DATE NOT NULL,
  id_annee          INT UNSIGNED NOT NULL,         -- CONTENIR 2 (1,1)
  PRIMARY KEY (id_semestre),
  CONSTRAINT uq_semestre_annee_numero UNIQUE (id_annee, numero),
  CONSTRAINT ck_semestre_dates CHECK (date_fin > date_debut),
  CONSTRAINT fk_semestre_annee FOREIGN KEY (id_annee) REFERENCES annee_acad(id_annee)
) ENGINE=InnoDB;

CREATE TABLE salle (
  id_salle       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_salle  VARCHAR(60) NOT NULL,
  capacite       SMALLINT UNSIGNED NOT NULL,
  id_depart      INT UNSIGNED NOT NULL,            -- DISPOSER (1,1)
  PRIMARY KEY (id_salle),
  CONSTRAINT uq_salle_libelle UNIQUE (libelle_salle),
  CONSTRAINT ck_salle_capacite CHECK (capacite > 0),
  CONSTRAINT fk_salle_departement FOREIGN KEY (id_depart) REFERENCES departement(id_depart)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Étudiant (corrigé : rattachement formation + filière + semestre)
-- ---------------------------------------------------------------------
CREATE TABLE etudiant (
  id_pers          INT UNSIGNED NOT NULL,
  id_formation     INT UNSIGNED NOT NULL,
  id_filiere       INT UNSIGNED NOT NULL,          -- AJOUT
  numero_semestre  TINYINT UNSIGNED NOT NULL,      -- AJOUT (remplace ID_emploi)
  PRIMARY KEY (id_pers),
  CONSTRAINT fk_etudiant_personne  FOREIGN KEY (id_pers)      REFERENCES personne(id_pers) ON DELETE CASCADE,
  CONSTRAINT fk_etudiant_formation FOREIGN KEY (id_formation) REFERENCES formation(id_formation),
  CONSTRAINT fk_etudiant_filiere   FOREIGN KEY (id_filiere)   REFERENCES filiere(id_filiere),
  CONSTRAINT fk_etudiant_appartenir FOREIGN KEY (id_formation, id_filiere) REFERENCES appartenir(id_formation, id_filiere)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Cours
-- ---------------------------------------------------------------------
CREATE TABLE cours (
  id_cours         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code_cours       VARCHAR(30)  NOT NULL,          -- AJOUT : ex. EPD-GIT-3021
  libelle_cours    VARCHAR(200) NOT NULL,
  volume_hre       SMALLINT UNSIGNED NOT NULL,     -- volume horaire total (ex. 45H)
  id_formation     INT UNSIGNED NOT NULL,          -- AJOUT
  numero_semestre  TINYINT UNSIGNED NOT NULL,      -- AJOUT : semestre de rattachement (S5…)
  PRIMARY KEY (id_cours),
  CONSTRAINT uq_cours_code UNIQUE (code_cours),
  CONSTRAINT ck_cours_volume CHECK (volume_hre > 0),
  CONSTRAINT fk_cours_formation FOREIGN KEY (id_formation) REFERENCES formation(id_formation)
) ENGINE=InnoDB;

CREATE TABLE cours_filiere (                     -- AJOUT : cours de tronc commun partagés entre filières
  id_cours   INT UNSIGNED NOT NULL,
  id_filiere INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_cours, id_filiere),
  CONSTRAINT fk_cf_cours   FOREIGN KEY (id_cours)   REFERENCES cours(id_cours)     ON DELETE CASCADE,
  CONSTRAINT fk_cf_filiere FOREIGN KEY (id_filiere) REFERENCES filiere(id_filiere) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dispenser (                         -- DISPENSER (affectation titulaire enseignant <-> cours)
  id_pers    INT UNSIGNED NOT NULL,
  id_cours   INT UNSIGNED NOT NULL,
  heure_eff  DECIMAL(6,2) NOT NULL DEFAULT 0,      -- heures effectivement dispensées
  PRIMARY KEY (id_pers, id_cours),
  CONSTRAINT fk_dispenser_enseignant FOREIGN KEY (id_pers)  REFERENCES enseignant(id_pers),
  CONSTRAINT fk_dispenser_cours      FOREIGN KEY (id_cours) REFERENCES cours(id_cours) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE suivre (                            -- ETUDIANT <-> COURS
  id_pers   INT UNSIGNED NOT NULL,
  id_cours  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_pers, id_cours),
  CONSTRAINT fk_suivre_etudiant FOREIGN KEY (id_pers)  REFERENCES etudiant(id_pers) ON DELETE CASCADE,
  CONSTRAINT fk_suivre_cours    FOREIGN KEY (id_cours) REFERENCES cours(id_cours)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Disponibilités et créneaux
-- ---------------------------------------------------------------------
CREATE TABLE dispo_ens (
  id_dispo     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pers      INT UNSIGNED NOT NULL,              -- DECLARER (1,1)
  jour         ENUM('LUNDI','MARDI','MERCREDI','JEUDI','VENDREDI','SAMEDI','DIMANCHE') NOT NULL,
  heure_debut  TIME NOT NULL,                      -- "heure" du MLD, scindé en début/fin
  heure_fin    TIME NOT NULL,
  type_dispo   ENUM('DISPONIBLE','INDISPONIBLE') NOT NULL DEFAULT 'DISPONIBLE',
  commentaire  VARCHAR(255) NULL,
  PRIMARY KEY (id_dispo),
  CONSTRAINT ck_dispo_heures CHECK (heure_fin > heure_debut),
  CONSTRAINT fk_dispo_enseignant FOREIGN KEY (id_pers) REFERENCES enseignant(id_pers) ON DELETE CASCADE,
  KEY idx_dispo_ens_jour (id_pers, jour)
) ENGINE=InnoDB;

CREATE TABLE creneau (                           -- AJOUT : créneaux types de la grille (07H30-11H30, 12H00-16H00)
  id_creneau   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle      VARCHAR(40) NOT NULL,
  heure_debut  TIME NOT NULL,
  heure_fin    TIME NOT NULL,
  ordre        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id_creneau),
  CONSTRAINT ck_creneau_heures CHECK (heure_fin > heure_debut)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Utilisateurs et rôles (tables complémentaires exigées)
-- ---------------------------------------------------------------------
CREATE TABLE role (
  id_role  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code     VARCHAR(20) NOT NULL,
  libelle  VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_role),
  CONSTRAINT uq_role_code UNIQUE (code)
) ENGINE=InnoDB;

CREATE TABLE utilisateur (
  id_utilisateur      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pers             INT UNSIGNED NOT NULL,       -- un compte = une personne (le responsable est donc un enseignant)
  login               VARCHAR(60)  NOT NULL,
  mot_de_passe_hash   VARCHAR(255) NOT NULL,       -- password_hash()
  est_actif           TINYINT(1)   NOT NULL DEFAULT 1,
  doit_changer_mdp    TINYINT(1)   NOT NULL DEFAULT 1,
  tentatives_echec    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verrouille_jusqua   DATETIME NULL,
  derniere_connexion  DATETIME NULL,
  date_creation       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_utilisateur),
  CONSTRAINT uq_utilisateur_login UNIQUE (login),
  CONSTRAINT uq_utilisateur_personne UNIQUE (id_pers),
  CONSTRAINT fk_utilisateur_personne FOREIGN KEY (id_pers) REFERENCES personne(id_pers)
) ENGINE=InnoDB;

CREATE TABLE utilisateur_role (
  id_utilisateur INT UNSIGNED NOT NULL,
  id_role        TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_utilisateur, id_role),
  CONSTRAINT fk_ur_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_ur_role        FOREIGN KEY (id_role)        REFERENCES role(id_role)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. Emploi du temps et séances (corrigés)
-- ---------------------------------------------------------------------
CREATE TABLE emploi_temps (
  id_emploi         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  date_debut        DATE NOT NULL,
  date_fin          DATE NOT NULL,
  id_formation      INT UNSIGNED NOT NULL,         -- FAIRE 2
  id_filiere        INT UNSIGNED NOT NULL,         -- AJOUT
  id_semestre       INT UNSIGNED NOT NULL,         -- FAIRE (1,1)
  statut            ENUM('BROUILLON','PUBLIE','ARCHIVE') NOT NULL DEFAULT 'BROUILLON',
  date_publication  DATETIME NULL,
  cree_par          INT UNSIGNED NULL,
  date_creation     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_maj          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  cle_publication   VARCHAR(40) GENERATED ALWAYS AS
                      (IF(statut = 'PUBLIE', CONCAT(id_formation,'-',id_filiere,'-',id_semestre), NULL)) STORED,
  PRIMARY KEY (id_emploi),
  CONSTRAINT uq_emploi_un_seul_publie UNIQUE (cle_publication),
  CONSTRAINT ck_emploi_dates CHECK (date_fin >= date_debut),
  CONSTRAINT fk_emploi_semestre  FOREIGN KEY (id_semestre)  REFERENCES semestre(id_semestre),
  CONSTRAINT fk_emploi_appartenir FOREIGN KEY (id_formation, id_filiere) REFERENCES appartenir(id_formation, id_filiere),
  CONSTRAINT fk_emploi_createur  FOREIGN KEY (cree_par) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
  KEY idx_emploi_cible (id_formation, id_filiere, id_semestre, statut)
) ENGINE=InnoDB;

CREATE TABLE seance (
  id_seance       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle_seance  VARCHAR(150) NULL,
  id_emploi       INT UNSIGNED NOT NULL,           -- AJOUT : rattachement à l'emploi du temps
  id_cours        INT UNSIGNED NOT NULL,           -- remplace PROGRAMMER (séance 1 cours)
  id_salle        INT UNSIGNED NOT NULL,           -- remplace la salle de DISPENSER (salle par séance)
  date_seance     DATE NOT NULL,
  heure_debut     TIME NOT NULL,
  heure_fin       TIME NOT NULL,
  type_seance     ENUM('CM','TD','TP','ATELIER') NOT NULL DEFAULT 'CM',
  PRIMARY KEY (id_seance),
  CONSTRAINT ck_seance_heures CHECK (heure_fin > heure_debut),
  CONSTRAINT fk_seance_emploi FOREIGN KEY (id_emploi) REFERENCES emploi_temps(id_emploi) ON DELETE CASCADE,
  CONSTRAINT fk_seance_cours  FOREIGN KEY (id_cours)  REFERENCES cours(id_cours),
  CONSTRAINT fk_seance_salle  FOREIGN KEY (id_salle)  REFERENCES salle(id_salle),
  KEY idx_seance_salle_date (id_salle, date_seance, heure_debut, heure_fin),
  KEY idx_seance_emploi (id_emploi, date_seance),
  KEY idx_seance_cours (id_cours)
) ENGINE=InnoDB;

CREATE TABLE seance_enseignant (                 -- AJOUT : une séance peut avoir plusieurs intervenants (Dr X / M. Y)
  id_seance INT UNSIGNED NOT NULL,
  id_pers   INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_seance, id_pers),
  CONSTRAINT fk_se_seance     FOREIGN KEY (id_seance) REFERENCES seance(id_seance) ON DELETE CASCADE,
  CONSTRAINT fk_se_enseignant FOREIGN KEY (id_pers)   REFERENCES enseignant(id_pers),
  KEY idx_se_enseignant (id_pers)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. Notifications et journal
-- ---------------------------------------------------------------------
CREATE TABLE notification (
  id_notification  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_utilisateur   INT UNSIGNED NOT NULL,
  id_emploi        INT UNSIGNED NULL,
  type_notif       ENUM('PUBLICATION','MODIFICATION','INFO') NOT NULL DEFAULT 'INFO',
  titre            VARCHAR(150) NOT NULL,
  message          VARCHAR(500) NOT NULL,
  est_lue          TINYINT(1) NOT NULL DEFAULT 0,
  date_creation    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_lecture     DATETIME NULL,
  PRIMARY KEY (id_notification),
  CONSTRAINT fk_notif_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
  CONSTRAINT fk_notif_emploi      FOREIGN KEY (id_emploi)      REFERENCES emploi_temps(id_emploi)     ON DELETE SET NULL,
  KEY idx_notif_user (id_utilisateur, est_lue, date_creation)
) ENGINE=InnoDB;

CREATE TABLE journal_action (
  id_journal      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_utilisateur  INT UNSIGNED NULL,
  action          VARCHAR(60)  NOT NULL,
  entite          VARCHAR(60)  NULL,
  id_entite       INT UNSIGNED NULL,
  details         JSON NULL,
  adresse_ip      VARCHAR(45) NULL,
  user_agent      VARCHAR(255) NULL,
  date_action     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_journal),
  CONSTRAINT fk_journal_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL,
  KEY idx_journal_date (date_action),
  KEY idx_journal_action (action, date_action)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 9. Vues utiles pour les modules suivants
-- ---------------------------------------------------------------------
CREATE VIEW v_seance_detail AS
SELECT s.id_seance, s.id_emploi, s.date_seance, s.heure_debut, s.heure_fin, s.type_seance,
       c.id_cours, c.code_cours, c.libelle_cours, c.volume_hre,
       sa.id_salle, sa.libelle_salle, sa.capacite,
       e.id_formation, e.id_filiere, e.id_semestre, e.statut
FROM seance s
JOIN cours c ON c.id_cours = s.id_cours
JOIN salle sa ON sa.id_salle = s.id_salle
JOIN emploi_temps e ON e.id_emploi = s.id_emploi;

-- heure_fait (association PROGRAMMER du MCD) : calculée, jamais stockée -> pas de redondance
CREATE VIEW v_cours_heures_programmees AS
SELECT s.id_cours, sm.id_annee,
       ROUND(SUM(TIME_TO_SEC(TIMEDIFF(s.heure_fin, s.heure_debut))) / 3600, 2) AS heure_fait
FROM seance s
JOIN emploi_temps e ON e.id_emploi = s.id_emploi AND e.statut <> 'ARCHIVE'
JOIN semestre sm ON sm.id_semestre = e.id_semestre
GROUP BY s.id_cours, sm.id_annee;

-- ---------------------------------------------------------------------
-- 10. Triggers : règles métier garanties au niveau base de données
-- ---------------------------------------------------------------------
DELIMITER $$

-- Exclusion de l'héritage (XT du MCD) : une personne ne peut pas être enseignant ET étudiant
CREATE TRIGGER trg_enseignant_bi BEFORE INSERT ON enseignant FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM etudiant WHERE id_pers = NEW.id_pers) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette personne est déjà étudiante : profil enseignant impossible';
  END IF;
END$$

CREATE TRIGGER trg_etudiant_bi BEFORE INSERT ON etudiant FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM enseignant WHERE id_pers = NEW.id_pers) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cette personne est déjà enseignante : profil étudiant impossible';
  END IF;
END$$

-- Un enseignant qui détient un compte RESPONSABLE ne peut pas être supprimé
CREATE TRIGGER trg_enseignant_bd BEFORE DELETE ON enseignant FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM utilisateur u
             JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur
             JOIN role r ON r.id_role = ur.id_role
             WHERE u.id_pers = OLD.id_pers AND r.code = 'RESPONSABLE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Retirez d''abord le rôle RESPONSABLE avant de supprimer cet enseignant';
  END IF;
END$$

-- Cohérence rôle / profil : RESPONSABLE et ENSEIGNANT exigent un profil enseignant, ETUDIANT un profil étudiant
CREATE TRIGGER trg_utilisateur_role_bi BEFORE INSERT ON utilisateur_role FOR EACH ROW
BEGIN
  DECLARE v_code VARCHAR(20);
  DECLARE v_pers INT UNSIGNED;
  SELECT code INTO v_code FROM role WHERE id_role = NEW.id_role;
  SELECT id_pers INTO v_pers FROM utilisateur WHERE id_utilisateur = NEW.id_utilisateur;
  IF v_code IN ('ENSEIGNANT','RESPONSABLE') AND NOT EXISTS (SELECT 1 FROM enseignant WHERE id_pers = v_pers) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Les rôles ENSEIGNANT et RESPONSABLE exigent un profil enseignant';
  END IF;
  IF v_code = 'ETUDIANT' AND NOT EXISTS (SELECT 1 FROM etudiant WHERE id_pers = v_pers) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le rôle ETUDIANT exige un profil étudiant';
  END IF;
END$$

DELIMITER ;
