-- Module 4 : demandes de disponibilités initiées par le responsable.
-- À exécuter une seule fois après le schéma des modules 1 à 3.

CREATE TABLE demande_disponibilite (
    id_demande INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_responsable INT UNSIGNED NOT NULL,
    titre VARCHAR(150) NOT NULL,
    message VARCHAR(500) NOT NULL,
    date_limite DATE NOT NULL,
    canal ENUM('EMAIL', 'SMS') NOT NULL DEFAULT 'EMAIL',
    date_creation TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_demande),
    CONSTRAINT fk_demande_dispo_responsable
        FOREIGN KEY (id_responsable) REFERENCES enseignant(id_pers),
    KEY idx_demande_dispo_date (date_creation)
) ENGINE=InnoDB;

CREATE TABLE demande_disponibilite_enseignant (
    id_demande INT UNSIGNED NOT NULL,
    id_pers INT UNSIGNED NOT NULL,
    statut ENUM('EN_ATTENTE', 'REPONDU') NOT NULL DEFAULT 'EN_ATTENTE',
    date_reponse DATETIME NULL,
    PRIMARY KEY (id_demande, id_pers),
    CONSTRAINT fk_demande_dispo_demande
        FOREIGN KEY (id_demande) REFERENCES demande_disponibilite(id_demande)
        ON DELETE CASCADE,
    CONSTRAINT fk_demande_dispo_enseignant
        FOREIGN KEY (id_pers) REFERENCES enseignant(id_pers)
        ON DELETE CASCADE,
    KEY idx_demande_dispo_reponse (id_pers, statut)
) ENGINE=InnoDB;
