-- Module 5 : table des signalements émis par les enseignants.
-- À exécuter une seule fois après les modules 1 à 4.
CREATE TABLE IF NOT EXISTS signalement_enseignant (
  id_signalement INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pers INT UNSIGNED NOT NULL,
  id_seance INT UNSIGNED NULL,
  objet VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  statut ENUM('NOUVEAU','EN_COURS','TRAITE','REJETE') NOT NULL DEFAULT 'NOUVEAU',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_traitement DATETIME NULL,
  PRIMARY KEY (id_signalement),
  CONSTRAINT fk_signalement_enseignant FOREIGN KEY (id_pers) REFERENCES enseignant(id_pers) ON DELETE CASCADE,
  CONSTRAINT fk_signalement_seance FOREIGN KEY (id_seance) REFERENCES seance(id_seance) ON DELETE SET NULL,
  KEY idx_signalement_pers_date (id_pers,date_creation),
  KEY idx_signalement_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
