-- =====================================================================
--  Module 7 (suite) : demandes de disponibilité + envoi mail / WhatsApp
--  À exécuter UNE fois sur la base existante : mysql -u root -p emploi_temps < database/migration_module7b.sql
-- =====================================================================
SET NAMES utf8mb4;
USE emploi_temps;

-- 1. Nouveaux types de notification
ALTER TABLE notification
  MODIFY type_notif ENUM('PUBLICATION','MODIFICATION','INFO','DEMANDE_DISPO','REPONSE_DISPO','JOURNAL') NOT NULL DEFAULT 'INFO';

-- 2. Demandes de disponibilité lancées par le responsable
CREATE TABLE IF NOT EXISTS demande_dispo (
  id_demande     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titre          VARCHAR(150) NOT NULL,
  message        VARCHAR(500) NOT NULL,
  periode_debut  DATE NOT NULL,
  periode_fin    DATE NOT NULL,
  date_limite    DATE NOT NULL,
  cree_par       INT UNSIGNED NULL,
  date_creation  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_demande),
  CONSTRAINT ck_demande_periode CHECK (periode_fin >= periode_debut),
  CONSTRAINT fk_demande_createur FOREIGN KEY (cree_par) REFERENCES utilisateur(id_utilisateur) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Destinataires (un enseignant par ligne) et suivi de la réponse
CREATE TABLE IF NOT EXISTS demande_dispo_destinataire (
  id_demande    INT UNSIGNED NOT NULL,
  id_pers       INT UNSIGNED NOT NULL,
  date_reponse  DATETIME NULL,
  PRIMARY KEY (id_demande, id_pers),
  CONSTRAINT fk_dd_demande    FOREIGN KEY (id_demande) REFERENCES demande_dispo(id_demande) ON DELETE CASCADE,
  CONSTRAINT fk_dd_enseignant FOREIGN KEY (id_pers)    REFERENCES enseignant(id_pers)      ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. File d'envoi des messages externes (mail / WhatsApp), traitée par bin/envoyer_notifications.php
CREATE TABLE IF NOT EXISTS envoi_notification (
  id_envoi       BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  canal          ENUM('EMAIL','WHATSAPP') NOT NULL,
  destinataire   VARCHAR(150) NOT NULL,           -- adresse e-mail ou numéro (chiffres, indicatif inclus)
  sujet          VARCHAR(150) NOT NULL,
  corps          TEXT NOT NULL,
  statut         ENUM('EN_ATTENTE','ENVOYE','ECHEC') NOT NULL DEFAULT 'EN_ATTENTE',
  tentatives     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  erreur         VARCHAR(255) NULL,
  date_creation  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_envoi     DATETIME NULL,
  PRIMARY KEY (id_envoi),
  KEY idx_envoi_statut (statut, id_envoi)
) ENGINE=InnoDB;

-- 5. Curseur du journal : seules les lignes POSTÉRIEURES à la migration seront envoyées à l'administrateur
CREATE TABLE IF NOT EXISTS suivi_journal_envoi (
  id                 TINYINT UNSIGNED NOT NULL,
  dernier_id_journal BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB;
INSERT IGNORE INTO suivi_journal_envoi (id, dernier_id_journal)
  SELECT 1, COALESCE(MAX(id_journal), 0) FROM journal_action;
