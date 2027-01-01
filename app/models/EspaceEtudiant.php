<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Données de consultation strictement limitées à l'étudiant connecté. */
final class EspaceEtudiant
{
    public static function profil(int $pers): ?array
    {
        return Database::all(
            "SELECT et.id_pers, et.id_formation, et.id_filiere, et.niveau,
                    p.nom, p.prenom, p.matricule, fo.libelle_formation, fi.libelle_filiere
             FROM etudiant et
             JOIN personne p ON p.id_pers = et.id_pers
             JOIN formation fo ON fo.id_formation = et.id_formation
             JOIN filiere fi ON fi.id_filiere = et.id_filiere
             WHERE et.id_pers = ?",
            [$pers]
        )[0] ?? null;
    }

    public static function emploi(int $pers): ?array
    {
        return Database::all(
            "SELECT em.id_emploi, em.date_debut, em.date_fin, em.date_publication,
                    fo.libelle_formation, fi.libelle_filiere, sm.numero AS numero_semestre,
                    sm.libelle_semestre, aa.libelle_annee
             FROM etudiant et
             JOIN emploi_temps em ON em.id_formation = et.id_formation
                                  AND em.id_filiere = et.id_filiere
                                  AND em.statut = 'PUBLIE'
             JOIN semestre sm ON sm.id_semestre = em.id_semestre
                              AND CEIL(sm.numero / 2) = et.niveau
             JOIN annee_acad aa ON aa.id_annee = sm.id_annee AND aa.est_courante = 1
             JOIN formation fo ON fo.id_formation = em.id_formation
             JOIN filiere fi ON fi.id_filiere = em.id_filiere
             WHERE et.id_pers = ?
             ORDER BY sm.numero DESC, em.date_publication DESC LIMIT 1",
            [$pers]
        )[0] ?? null;
    }

    public static function seances(int $pers): array
    {
        // Uniquement les séances de l'emploi affiché : pas de mélange entre les deux semestres
        $emploi = self::emploi($pers);
        if ($emploi === null) {
            return [];
        }
        return Database::all(
            "SELECT s.id_seance, s.date_seance, s.heure_debut, s.heure_fin,
                    s.type_seance, s.libelle_seance, c.code_cours, c.libelle_cours,
                    sa.libelle_salle,
                    (SELECT GROUP_CONCAT(CONCAT_WS(' ', NULLIF(en.grade,''), pe.prenom, pe.nom) ORDER BY pe.nom SEPARATOR ', ')
                     FROM seance_enseignant se2
                     JOIN enseignant en ON en.id_pers = se2.id_pers
                     JOIN personne pe ON pe.id_pers = en.id_pers
                     WHERE se2.id_seance = s.id_seance) AS enseignants
             FROM etudiant et
             JOIN emploi_temps em ON em.id_formation = et.id_formation
                                  AND em.id_filiere = et.id_filiere
                                  AND em.statut = 'PUBLIE'
             JOIN semestre sm ON sm.id_semestre = em.id_semestre
                              AND CEIL(sm.numero / 2) = et.niveau
             JOIN annee_acad aa ON aa.id_annee = sm.id_annee AND aa.est_courante = 1
             JOIN seance s ON s.id_emploi = em.id_emploi
             JOIN cours c ON c.id_cours = s.id_cours
             JOIN salle sa ON sa.id_salle = s.id_salle
             WHERE et.id_pers = ? AND em.id_emploi = ?
             ORDER BY s.date_seance, s.heure_debut",
            [$pers, $emploi['id_emploi']]
        );
    }

    public static function cours(int $pers): array
    {
        return Database::all(
            "SELECT DISTINCT c.id_cours, c.code_cours, c.libelle_cours,
                    c.volume_hre, c.numero_semestre
             FROM etudiant et
             JOIN emploi_temps em ON em.id_formation = et.id_formation
                                  AND em.id_filiere = et.id_filiere
                                  AND em.statut = 'PUBLIE'
             JOIN semestre sm ON sm.id_semestre = em.id_semestre
                              AND CEIL(sm.numero / 2) = et.niveau
             JOIN annee_acad aa ON aa.id_annee = sm.id_annee AND aa.est_courante = 1
             JOIN seance s ON s.id_emploi = em.id_emploi
             JOIN cours c ON c.id_cours = s.id_cours
             WHERE et.id_pers = ?
             ORDER BY c.code_cours",
            [$pers]
        );
    }

    public static function notifications(int $utilisateur, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        return Database::all(
            "SELECT n.id_notification, n.id_emploi, n.type_notif, n.titre,
                    n.message, n.est_lue, n.date_creation, n.date_lecture
             FROM notification n
             WHERE n.id_utilisateur = ? AND n.supprimee_le IS NULL
             ORDER BY n.date_creation DESC
             LIMIT $limit",
            [$utilisateur]
        );
    }

    public static function compterNonLues(int $utilisateur): int
    {
        return (int) Database::val(
            'SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND est_lue = 0 AND supprimee_le IS NULL',
            [$utilisateur]
        );
    }

    public static function marquerLue(int $utilisateur, int $id): bool
    {
        return Database::exec(
            'UPDATE notification SET est_lue = 1, date_lecture = NOW() WHERE id_notification = ? AND id_utilisateur = ? AND est_lue = 0',
            [$id, $utilisateur]
        ) > 0;
    }

    public static function marquerToutesLues(int $utilisateur): int
    {
        return Database::exec(
            'UPDATE notification SET est_lue = 1, date_lecture = NOW() WHERE id_utilisateur = ? AND est_lue = 0',
            [$utilisateur]
        );
    }
}
