-- Ajouter le rôle 'directeur' à votre table utilisateurs (adaptez le nom/type de colonne).
CREATE TABLE directeur_coffre (
  user_id INT PRIMARY KEY,
  signature_enc MEDIUMBLOB NOT NULL,
  cachet_enc MEDIUMBLOB NOT NULL,
  cle_privee TEXT NOT NULL,          -- chiffrée par la phrase secrète du directeur
  cle_publique TEXT NOT NULL,
  totp_enc VARBINARY(255) NOT NULL,
  totp_dernier BIGINT NOT NULL DEFAULT 0,
  echecs INT NOT NULL DEFAULT 0,
  bloque_jusqua DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE validation_edt (
  id INT AUTO_INCREMENT PRIMARY KEY,
  emploi_id INT NOT NULL,
  version INT NOT NULL,
  statut ENUM('soumis','rejete','publie','remplace') NOT NULL,
  contenu LONGTEXT NOT NULL,         -- copie figée de l'EDT soumis
  soumis_par INT NOT NULL,
  soumis_le DATETIME NOT NULL,
  motif TEXT NULL,
  directeur_id INT NULL,
  cle_publique TEXT NULL,
  signature_num TEXT NULL,
  image_signature MEDIUMBLOB NULL,   -- chiffrées
  image_cachet MEDIUMBLOB NULL,
  signe_le VARCHAR(30) NULL,
  code_verif CHAR(32) NULL UNIQUE,
  UNIQUE KEY (emploi_id, version)
) ENGINE=InnoDB;

CREATE TABLE journal_edt (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL, action VARCHAR(30) NOT NULL,
  validation_id INT NULL, ip VARCHAR(45), cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
