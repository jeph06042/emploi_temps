<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Compteurs des tableaux de bord. Les données personnelles sont toujours filtrées par l'identifiant de la session. */
final class Statistique
{
    private static function un(string $sql, array $params = []): int
    {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public static function admin(): array
    {
        return [
            'comptes'      => self::un('SELECT COUNT(*) FROM utilisateur'),
            'actifs'       => self::un('SELECT COUNT(*) FROM utilisateur WHERE est_actif = 1'),
            'enseignants'  => self::un('SELECT COUNT(*) FROM enseignant'),
            'etudiants'    => self::un('SELECT COUNT(*) FROM etudiant'),
            'salles'       => self::un('SELECT COUNT(*) FROM salle'),
            'cours'        => self::un('SELECT COUNT(*) FROM cours'),
            'publies'      => self::un("SELECT COUNT(*) FROM emploi_temps WHERE statut = 'PUBLIE'"),
            'actions_24h'  => self::un('SELECT COUNT(*) FROM journal_action WHERE date_action >= NOW() - INTERVAL 1 DAY'),
            // Nombre d'actions journalisées par jour sur les 7 derniers jours (la vue complète les jours vides à 0)
            'activite_7j'  => Database::all(
                'SELECT DATE(date_action) AS jour, COUNT(*) AS n
                   FROM journal_action
                  WHERE date_action >= CURDATE() - INTERVAL 6 DAY
                  GROUP BY DATE(date_action)
                  ORDER BY jour'
            ),
        ];
    }

    public static function responsable(): array
    {
        return [
            'brouillons'  => self::un("SELECT COUNT(*) FROM emploi_temps WHERE statut = 'BROUILLON'"),
            'publies'     => self::un("SELECT COUNT(*) FROM emploi_temps WHERE statut = 'PUBLIE'"),
            'archives'    => self::un("SELECT COUNT(*) FROM emploi_temps WHERE statut = 'ARCHIVE'"),
            'enseignants' => self::un('SELECT COUNT(*) FROM enseignant'),
            'salles'      => self::un('SELECT COUNT(*) FROM salle'),
            'cours'       => self::un('SELECT COUNT(*) FROM cours'),
        ];
    }

    public static function enseignant(int $idPers): array
    {
        return [
            'cours'   => self::un('SELECT COUNT(*) FROM dispenser WHERE id_pers = :p', ['p' => $idPers]),
            'seances' => self::un(
                "SELECT COUNT(*) FROM seance_enseignant se
                 JOIN seance s ON s.id_seance = se.id_seance
                 JOIN emploi_temps e ON e.id_emploi = s.id_emploi AND e.statut = 'PUBLIE'
                 WHERE se.id_pers = :p AND s.date_seance >= CURDATE()",
                ['p' => $idPers]
            ),
            'dispos'  => self::un('SELECT COUNT(*) FROM dispo_active WHERE id_pers = :p', ['p' => $idPers]),
        ];
    }

    public static function etudiant(int $idUtilisateur, int $idPers): array
    {
        return [
            'non_lues' => self::un('SELECT COUNT(*) FROM notification WHERE id_utilisateur = :u AND est_lue = 0 AND supprimee_le IS NULL', ['u' => $idUtilisateur]),
            // Restriction appliquée dans la requête : seul l'emploi PUBLIE de SA formation, SA filière, SON semestre
            'emploi'   => self::un(
                "SELECT COUNT(*) > 0
                 FROM etudiant et
                 JOIN semestre sm       ON CEIL(sm.numero / 2) = et.niveau
                 JOIN annee_acad a      ON a.id_annee = sm.id_annee AND a.est_courante = 1
                 JOIN emploi_temps e    ON e.id_formation = et.id_formation AND e.id_filiere = et.id_filiere
                                       AND e.id_semestre = sm.id_semestre AND e.statut = 'PUBLIE'
                 WHERE et.id_pers = :p",
                ['p' => $idPers]
            ),
            'cours'    => self::un('SELECT COUNT(*) FROM suivre WHERE id_pers = :p', ['p' => $idPers]),
        ];
    }
}