-- Remplace etudiant.numero_semestre par etudiant.niveau (S1-S2 = 1, ..., S5-S6 = 3).
-- SAUVEGARDER LA BASE AVANT. À exécuter une seule fois, en même temps que la mise en ligne du code.
ALTER TABLE etudiant ADD niveau TINYINT UNSIGNED NULL AFTER id_filiere;
UPDATE etudiant SET niveau = CEIL(numero_semestre / 2);
ALTER TABLE etudiant MODIFY niveau TINYINT UNSIGNED NOT NULL, DROP COLUMN numero_semestre;
