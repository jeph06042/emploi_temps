-- Sauvegardez la base avant. Exécuter avec le client mysql (DELIMITER).
INSERT INTO role (code, libelle) VALUES ('DIRECTEUR', 'Directeur');

-- Votre schéma interdit deux emplois PUBLIES pour la même filière et le même semestre,
-- alors que vos périodes successives en ont besoin. Sinon la 2e signature échoue.
ALTER TABLE emploi_temps DROP INDEX uq_emploi_un_seul_publie;

CREATE TABLE directeur_coffre (
  id_utilisateur INT UNSIGNED PRIMARY KEY,
  signature_enc MEDIUMBLOB NOT NULL,
  cachet_enc    MEDIUMBLOB NOT NULL,
  cle_privee    TEXT NOT NULL,
  cle_publique  TEXT NOT NULL,
  totp_enc      VARBINARY(255) NOT NULL,
  totp_dernier  BIGINT NOT NULL DEFAULT 0,
  echecs        INT NOT NULL DEFAULT 0,
  bloque_jusqua BIGINT NOT NULL DEFAULT 0,
  FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur)
) ENGINE=InnoDB;

CREATE TABLE validation_edt (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_emploi INT UNSIGNED NOT NULL,
  statut ENUM('soumis','rejete','publie') NOT NULL DEFAULT 'soumis',
  contenu LONGTEXT NOT NULL,
  soumis_par INT UNSIGNED NOT NULL,
  soumis_le DATETIME NOT NULL,
  motif VARCHAR(500) NULL,
  directeur_id INT UNSIGNED NULL,
  cle_publique TEXT NULL,
  signature_num TEXT NULL,
  image_signature MEDIUMBLOB NULL,
  image_cachet MEDIUMBLOB NULL,
  signe_le VARCHAR(30) NULL,
  code_verif CHAR(32) NULL UNIQUE,
  KEY (id_emploi, id)
) ENGINE=InnoDB;

-- Verrou côté base : aucune séance ne change pendant l'examen par le directeur.
DELIMITER $$
CREATE TRIGGER trg_seance_verrou_i BEFORE INSERT ON seance FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM validation_edt WHERE id_emploi = NEW.id_emploi AND statut = 'soumis') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Emploi du temps en cours de validation';
  END IF;
END$$
CREATE TRIGGER trg_seance_verrou_u BEFORE UPDATE ON seance FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM validation_edt WHERE id_emploi IN (OLD.id_emploi, NEW.id_emploi) AND statut = 'soumis') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Emploi du temps en cours de validation';
  END IF;
END$$
CREATE TRIGGER trg_seance_verrou_d BEFORE DELETE ON seance FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM validation_edt WHERE id_emploi = OLD.id_emploi AND statut = 'soumis') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Emploi du temps en cours de validation';
  END IF;
END$$
DELIMITER ;
