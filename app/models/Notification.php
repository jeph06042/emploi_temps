<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Notifications individuelles (table notification). Toute lecture ou mise à jour est bornée à l'utilisateur connecté. */
final class Notification
{
    public const TYPES = [
        'PUBLICATION'   => 'Publication',
        'MODIFICATION'  => 'Modification',
        'INFO'          => 'Information',
        'DEMANDE_DISPO' => 'Demande de disponibilité',
        'REPONSE_DISPO' => 'Réponse d\'un enseignant',
        'JOURNAL'       => 'Journal d\'activité',
    ];
    public const ETATS = ['non_lues' => 'Non lues', 'lues' => 'Lues'];

    private static function filtres(int $idUtilisateur, array $f): array
    {
        $w = ['id_utilisateur = ?', 'supprimee_le IS NULL'];
        $p = [$idUtilisateur];
        if (($f['etat'] ?? '') === 'non_lues') {
            $w[] = 'est_lue = 0';
        } elseif (($f['etat'] ?? '') === 'lues') {
            $w[] = 'est_lue = 1';
        }
        if (($f['type'] ?? '') !== '') {
            $w[] = 'type_notif = ?';
            $p[] = $f['type'];
        }
        return [implode(' AND ', $w), $p];
    }

    public static function nonLues(int $idUtilisateur): int
    {
        return (int) Database::val('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND est_lue = 0 AND supprimee_le IS NULL', [$idUtilisateur]);
    }

    public static function compter(int $idUtilisateur, array $f): int
    {
        [$w, $p] = self::filtres($idUtilisateur, $f);
        return (int) Database::val("SELECT COUNT(*) FROM notification WHERE $w", $p);
    }

    public static function lister(int $idUtilisateur, array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($idUtilisateur, $f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT id_notification AS id, type_notif, titre, message, lien, est_lue, date_creation, date_lecture
             FROM notification WHERE $w ORDER BY date_creation DESC, id_notification DESC LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    /** Marque une notification comme lue ; faux si elle n'existe pas OU n'appartient pas à l'utilisateur. */
    public static function marquerLue(int $idUtilisateur, int $id): bool
    {
        $existe = (bool) Database::val('SELECT 1 FROM notification WHERE id_notification = ? AND id_utilisateur = ?', [$id, $idUtilisateur]);
        if ($existe) {
            Database::exec('UPDATE notification SET est_lue = 1, date_lecture = NOW() WHERE id_notification = ? AND id_utilisateur = ? AND est_lue = 0', [$id, $idUtilisateur]);
        }
        return $existe;
    }

    /** Marque comme lue et renvoie la page cible (chaîne vide si aucune) ; null si inexistante ou appartenant à un autre utilisateur. */
    public static function ouvrir(int $idUtilisateur, int $id): ?string
    {
        $row = Database::row('SELECT lien FROM notification WHERE id_notification = ? AND id_utilisateur = ?', [$id, $idUtilisateur]);
        if ($row === null) {
            return null;
        }
        Database::exec('UPDATE notification SET est_lue = 1, date_lecture = NOW() WHERE id_notification = ? AND id_utilisateur = ? AND est_lue = 0', [$id, $idUtilisateur]);
        // Lien interne uniquement (jamais d'URL externe)
        return $row['lien'] !== null && preg_match('#^[A-Za-z0-9_\-/]+(\?[A-Za-z0-9_=&\-]*)?$#', $row['lien']) ? $row['lien'] : '';
    }

    /** Masque une notification de l'utilisateur ($id), ou toutes les siennes (null). */
    public static function supprimer(int $idUtilisateur, ?int $id = null): int
    {
        $sql = 'UPDATE notification SET supprimee_le = NOW(), est_lue = 1 WHERE id_utilisateur = ? AND supprimee_le IS NULL';
        return $id === null
            ? Database::exec($sql, [$idUtilisateur])
            : Database::exec("$sql AND id_notification = ?", [$idUtilisateur, $id]);
    }

    public static function toutesLues(int $idUtilisateur): int
    {
        return Database::exec('UPDATE notification SET est_lue = 1, date_lecture = NOW() WHERE id_utilisateur = ? AND est_lue = 0', [$idUtilisateur]);
    }

    /**
     * Point d'entrée unique pour créer des notifications depuis le reste de l'application.
     * Seuls les comptes actifs sont notifiés. Retourne le nombre de notifications créées.
     * @param int[] $idsUtilisateurs
     */
    public static function notifier(array $idsUtilisateurs, string $type, string $titre, string $message, ?int $idEmploi = null, ?string $lien = null): int
    {
        if (!isset(self::TYPES[$type]) || !$idsUtilisateurs) {
            return 0;
        }
        $in = implode(',', array_fill(0, count($idsUtilisateurs), '?'));
        return Database::exec(
            "INSERT INTO notification (id_utilisateur, id_emploi, type_notif, titre, message, lien)
             SELECT id_utilisateur, ?, ?, ?, ?, ? FROM utilisateur WHERE est_actif = 1 AND id_utilisateur IN ($in)",
            [$idEmploi, $type, mb_substr($titre, 0, 150), mb_substr($message, 0, 500), $lien, ...array_map('intval', $idsUtilisateurs)]
        );
    }

    /** À la publication : informe chaque enseignant qui intervient dans l'emploi du temps (compte actif). */
    public static function notifierIntervenants(array $emploi, bool $remplace): int
    {
        $message = sprintf('Vous intervenez dans l\'emploi du temps %s – %s (du %s au %s), %s.',
            $emploi['libelle_filiere'], $emploi['libelle_semestre'], date_courte($emploi['date_debut']), date_courte($emploi['date_fin']),
            $remplace ? 'mis à jour : consultez vos séances' : 'publié');
        return Database::exec(
            "INSERT INTO notification (id_utilisateur, id_emploi, type_notif, titre, message, lien)
             SELECT DISTINCT u.id_utilisateur, ?, 'INFO', ?, ?, 'enseignant/emploi'
             FROM seance s
             JOIN seance_enseignant se ON se.id_seance = s.id_seance
             JOIN utilisateur u ON u.id_pers = se.id_pers AND u.est_actif = 1
             WHERE s.id_emploi = ?",
            [$emploi['id'], $remplace ? 'Votre emploi du temps a été mis à jour' : 'Nouvel emploi du temps publié', mb_substr($message, 0, 500), $emploi['id']]
        );
    }
}
