<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Données strictement limitées à l'enseignant connecté. */
final class EspaceEnseignant
{
    /**
     * Récupérer les cours attribués à un enseignant.
     */
    public static function cours(int $pers): array
    {
        return Database::all(
            "SELECT
                c.id_cours,
                c.code_cours,
                c.libelle_cours,
                c.volume_hre,
                c.numero_semestre,
                fo.libelle_formation,
                GROUP_CONCAT(
                    DISTINCT fi.libelle_filiere
                    ORDER BY fi.libelle_filiere
                    SEPARATOR ', '
                ) AS filieres
             FROM dispenser d
             JOIN cours c ON c.id_cours = d.id_cours
             JOIN formation fo ON fo.id_formation = c.id_formation
             LEFT JOIN cours_filiere cf ON cf.id_cours = c.id_cours
             LEFT JOIN filiere fi ON fi.id_filiere = cf.id_filiere
             WHERE d.id_pers = ?
             GROUP BY
                c.id_cours,
                c.code_cours,
                c.libelle_cours,
                c.volume_hre,
                c.numero_semestre,
                fo.libelle_formation
             ORDER BY c.numero_semestre, c.code_cours",
            [$pers]
        );
    }

    /**
     * Récupérer les séances publiées de l'enseignant.
     */
    public static function seances(int $pers, array $f = []): array
    {
        $w = ["se.id_pers = ?", "et.statut = 'PUBLIE'"];
        $p = [$pers];

        if (!empty($f['debut'])) {
            $w[] = 's.date_seance >= ?';
            $p[] = $f['debut'];
        }

        if (!empty($f['fin'])) {
            $w[] = 's.date_seance <= ?';
            $p[] = $f['fin'];
        }

        return Database::all(
            "SELECT
                s.id_seance,
                s.date_seance,
                s.heure_debut,
                s.heure_fin,
                s.type_seance,
                c.code_cours,
                c.libelle_cours,
                c.volume_hre,
                sa.libelle_salle,
                fi.libelle_filiere,
                sm.numero AS semestre,
                (
                    SELECT GROUP_CONCAT(
                        CONCAT_WS(
                            ' ',
                            NULLIF(e2.grade, ''),
                            p2.prenom,
                            p2.nom
                        )
                        SEPARATOR ' / '
                    )
                    FROM seance_enseignant se2
                    JOIN enseignant e2 ON e2.id_pers = se2.id_pers
                    JOIN personne p2 ON p2.id_pers = e2.id_pers
                    WHERE se2.id_seance = s.id_seance
                ) AS intervenants
             FROM seance_enseignant se
             JOIN seance s ON s.id_seance = se.id_seance
             JOIN emploi_temps et ON et.id_emploi = s.id_emploi
             JOIN cours c ON c.id_cours = s.id_cours
             JOIN salle sa ON sa.id_salle = s.id_salle
             JOIN filiere fi ON fi.id_filiere = et.id_filiere
             JOIN semestre sm ON sm.id_semestre = et.id_semestre
             WHERE " . implode(' AND ', $w) . "
             ORDER BY s.date_seance, s.heure_debut",
            $p
        );
    }

    /**
     * Consulter les disponibilités de l'enseignant.
     */
    public static function disponibilites(int $pers): array
    {
        return Database::all(
            "SELECT
                id_dispo,
                jour,
                heure_debut,
                heure_fin,
                type_dispo,
                commentaire
             FROM dispo_active
             WHERE id_pers = ?
             ORDER BY
                FIELD(
                    jour,
                    'LUNDI',
                    'MARDI',
                    'MERCREDI',
                    'JEUDI',
                    'VENDREDI',
                    'SAMEDI',
                    'DIMANCHE'
                ),
                heure_debut",
            [$pers]
        );
    }

    /**
     * Ajouter une disponibilité.
     */
    public static function ajouterDisponibilite(int $pers, array $d): int
    {
        Database::exec(
            "INSERT INTO dispo_ens (
                id_pers,
                jour,
                heure_debut,
                heure_fin,
                type_dispo,
                commentaire
            ) VALUES (?, ?, ?, ?, ?, ?)",
            [
                $pers,
                $d['jour'],
                $d['heure_debut'],
                $d['heure_fin'],
                $d['type_dispo'],
                $d['commentaire'] ?: null
            ]
        );

        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * Supprimer uniquement une disponibilité appartenant à l'enseignant.
     */
    public static function supprimerDisponibilite(int $pers, int $id): bool
    {
        return Database::exec(
            'DELETE FROM dispo_ens WHERE id_dispo = ? AND id_pers = ?',
            [$id, $pers]
        ) > 0;
    }

    /**
     * Signaler un problème.
     */
    public static function signaler(
        int $pers,
        ?int $seance,
        string $objet,
        string $description
    ): int {
        Database::exec(
            "INSERT INTO signalement_enseignant (
                id_pers,
                id_seance,
                objet,
                description,
                statut,
                date_creation
            ) VALUES (?, ?, ?, ?, 'NOUVEAU', NOW())",
            [$pers, $seance, $objet, $description]
        );

        return (int) Database::pdo()->lastInsertId();
    }

    /**
     * Consulter les signalements de l'enseignant.
     */
    public static function signalements(int $pers): array
    {
        return Database::all(
            "SELECT
                sg.id_signalement,
                sg.objet,
                sg.description,
                sg.statut,
                sg.date_creation,
                c.code_cours,
                s.date_seance
             FROM signalement_enseignant sg
             LEFT JOIN seance s ON s.id_seance = sg.id_seance
             LEFT JOIN cours c ON c.id_cours = s.id_cours
             WHERE sg.id_pers = ?
             ORDER BY sg.date_creation DESC",
            [$pers]
        );
    }

    /**
     * Vérifier qu'une séance appartient à l'enseignant
     * et que son emploi du temps est publié.
     */
    public static function seanceValidePourEnseignant(int $pers, int $id): bool
    {
        return (bool) Database::val(
            "SELECT 1
             FROM seance_enseignant se
             JOIN seance s ON s.id_seance = se.id_seance
             JOIN emploi_temps e ON e.id_emploi = s.id_emploi
             WHERE se.id_pers = ?
               AND s.id_seance = ?
               AND e.statut = 'PUBLIE'",
            [$pers, $id]
        );
    }
}
