-- A executer une seule fois (sauvegardez la base avant).
ALTER TABLE dispo_ens ADD COLUMN id_demande INT UNSIGNED NULL, ADD COLUMN archive_le DATETIME NULL,
  ADD KEY idx_dispo_archive (archive_le, id_pers),
  ADD CONSTRAINT fk_dispo_demande FOREIGN KEY (id_demande) REFERENCES demande_dispo(id_demande) ON DELETE SET NULL;
ALTER TABLE demande_dispo ADD COLUMN cloturee_le DATETIME NULL;
CREATE OR REPLACE VIEW dispo_active AS SELECT * FROM dispo_ens WHERE archive_le IS NULL;
DROP TRIGGER IF EXISTS trg_dispo_ens_bi;
CREATE TRIGGER trg_dispo_ens_bi BEFORE INSERT ON dispo_ens FOR EACH ROW
  SET NEW.id_demande = (SELECT MAX(d.id_demande) FROM demande_dispo d
    JOIN demande_dispo_destinataire x ON x.id_demande = d.id_demande
    WHERE x.id_pers = NEW.id_pers AND d.cloturee_le IS NULL AND d.periode_fin >= CURDATE());
