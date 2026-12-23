<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Accès aux comptes. Toutes les requêtes sont préparées (PDO). */
final class Utilisateur
{
    public static function trouverParIdentifiant(string $identifiant): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT u.id_utilisateur, u.id_pers, u.login, u.mot_de_passe_hash, u.est_actif, u.doit_changer_mdp,
                    (u.verrouille_jusqua IS NOT NULL AND u.verrouille_jusqua > NOW()) AS est_verrouille,
                    p.nom, p.prenom, p.email
             FROM utilisateur u
             JOIN personne p ON p.id_pers = u.id_pers
             WHERE u.login = :login OR p.email = :email
             LIMIT 1'
        );
        $stmt->execute(['login' => $identifiant, 'email' => $identifiant]);
        return $stmt->fetch() ?: null;
    }

    public static function etatSession(int $idUtilisateur): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT est_actif, doit_changer_mdp FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $idUtilisateur]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Rôles réellement exploitables : un rôle n'est retenu que si le profil correspondant existe.
     * (RESPONSABLE/ENSEIGNANT => enseignant, ETUDIANT => étudiant). Défense en profondeur après les triggers SQL.
     */
    public static function rolesValides(int $idUtilisateur): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT r.code
             FROM utilisateur_role ur
             JOIN role r        ON r.id_role = ur.id_role
             JOIN utilisateur u ON u.id_utilisateur = ur.id_utilisateur
             WHERE ur.id_utilisateur = :id
               AND (   r.code = 'ADMIN'
                    OR r.code = 'DIRECTEUR'
                    OR (r.code IN ('ENSEIGNANT','RESPONSABLE') AND EXISTS (SELECT 1 FROM enseignant e WHERE e.id_pers = u.id_pers))
                    OR (r.code = 'ETUDIANT' AND EXISTS (SELECT 1 FROM etudiant et WHERE et.id_pers = u.id_pers)))"
        );
        $stmt->execute(['id' => $idUtilisateur]);
        return array_column($stmt->fetchAll(), 'code');
    }

    public static function enregistrerEchec(int $id, int $maxTentatives, int $minutesVerrou): void
    {
        // Les affectations MySQL sont évaluées de gauche à droite : le verrou utilise l'ancienne valeur du compteur
        $stmt = Database::pdo()->prepare(
            'UPDATE utilisateur SET
                verrouille_jusqua = IF(tentatives_echec + 1 >= :max1, DATE_ADD(NOW(), INTERVAL :min MINUTE), verrouille_jusqua),
                tentatives_echec  = IF(tentatives_echec + 1 >= :max2, 0, tentatives_echec + 1)
             WHERE id_utilisateur = :id'
        );
        $stmt->bindValue('max1', $maxTentatives, \PDO::PARAM_INT);
        $stmt->bindValue('max2', $maxTentatives, \PDO::PARAM_INT);
        $stmt->bindValue('min', $minutesVerrou, \PDO::PARAM_INT);
        $stmt->bindValue('id', $id, \PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function enregistrerSucces(int $id): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE utilisateur SET tentatives_echec = 0, verrouille_jusqua = NULL, derniere_connexion = NOW() WHERE id_utilisateur = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public static function mettreAJourHash(int $id, string $hash): void
    {
        $stmt = Database::pdo()->prepare('UPDATE utilisateur SET mot_de_passe_hash = :h WHERE id_utilisateur = :id');
        $stmt->execute(['h' => $hash, 'id' => $id]);
    }

    public static function changerMotDePasse(int $id, string $hash): void
    {
        $stmt = Database::pdo()->prepare('UPDATE utilisateur SET mot_de_passe_hash = :h, doit_changer_mdp = 0 WHERE id_utilisateur = :id');
        $stmt->execute(['h' => $hash, 'id' => $id]);
    }

    public static function hashActuel(int $id): ?string
    {
        $stmt = Database::pdo()->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE id_utilisateur = :id');
        $stmt->execute(['id' => $id]);
        $h = $stmt->fetchColumn();
        return $h === false ? null : (string) $h;
    }
}
