-- A executer une seule fois. La ligne est masquee (et non effacee) pour que les rappels deja envoyes ne repartent pas.
ALTER TABLE notification ADD COLUMN supprimee_le DATETIME NULL;
