<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Gestion administrative des comptes utilisateurs et de leurs rôles. */
final class Compte
{
    public const ROLES = [
        'ADMIN'       => 'Administrateur',
        'RESPONSABLE' => 'Responsable pédagogique',
        'ENSEIGNANT'  => 'Enseignant',
        'ETUDIANT'    => 'Étudiant',
        'DIRECTEUR'   => 'Directeur',
    ];

    private static function filtres(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[]  = '(u.login LIKE ? OR p.nom LIKE ? OR p.prenom LIKE ? OR p.email LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        if (($f['statut'] ?? '') !== '') {
            $w[] = 'u.est_actif = ?';
            $p[] = (int) $f['statut'];
        }
        if (($f['role'] ?? '') !== '') {
            $w[] = 'EXISTS (SELECT 1 FROM utilisateur_role x JOIN role rx ON rx.id_role = x.id_role WHERE x.id_utilisateur = u.id_utilisateur AND rx.code = ?)';
            $p[] = $f['role'];
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(array $f): int
    {
        [$w, $p] = self::filtres($f);
        return (int) Database::val("SELECT COUNT(*) FROM utilisateur u JOIN personne p ON p.id_pers = u.id_pers WHERE $w", $p);
    }

    public static function lister(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT u.id_utilisateur AS id, u.id_pers, u.login, u.est_actif, u.derniere_connexion,
                    CONCAT(p.prenom, ' ', p.nom) AS nom, p.email,
                    (SELECT GROUP_CONCAT(r.code ORDER BY r.id_role SEPARATOR ',')
                       FROM utilisateur_role ur JOIN role r ON r.id_role = ur.id_role
                      WHERE ur.id_utilisateur = u.id_utilisateur) AS roles
             FROM utilisateur u JOIN personne p ON p.id_pers = u.id_pers
             WHERE $w ORDER BY p.nom, p.prenom LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function trouver(int $id): ?array
    {
        $c = Database::row(
            "SELECT u.id_utilisateur AS id, u.id_pers, u.login, u.est_actif, p.nom, p.prenom, p.email
             FROM utilisateur u JOIN personne p ON p.id_pers = u.id_pers WHERE u.id_utilisateur = ?",
            [$id]
        );
        if ($c) {
            $c['roles'] = self::roles($id);
        }
        return $c;
    }

    public static function roles(int $id): array
    {
        return array_column(Database::all(
            'SELECT r.code FROM utilisateur_role ur JOIN role r ON r.id_role = ur.id_role WHERE ur.id_utilisateur = ? ORDER BY r.id_role',
            [$id]
        ), 'code');
    }

    public static function compteDePersonne(int $idPers): ?array
    {
        $c = Database::row('SELECT id_utilisateur AS id, login, est_actif FROM utilisateur WHERE id_pers = ?', [$idPers]);
        if ($c) {
            $c['roles'] = self::roles((int) $c['id']);
        }
        return $c;
    }

    public static function loginExiste(string $login, ?int $sauf = null): bool
    {
        return (bool) Database::val('SELECT 1 FROM utilisateur WHERE login = ? AND id_utilisateur <> ?', [$login, $sauf ?? 0]);
    }

    /** Personnes qui n'ont pas encore de compte, libellées avec leur profil. */
    public static function personnesSansCompte(): array
    {
        $out = [];
        $rows = Database::all(
            "SELECT p.id_pers AS v, CONCAT(p.nom, ' ', p.prenom, CASE WHEN e.id_pers IS NOT NULL THEN ' (enseignant)'
                                                                    WHEN et.id_pers IS NOT NULL THEN ' (étudiant)' ELSE '' END) AS l
             FROM personne p
             LEFT JOIN utilisateur u ON u.id_pers = p.id_pers
             LEFT JOIN enseignant e  ON e.id_pers = p.id_pers
             LEFT JOIN etudiant et   ON et.id_pers = p.id_pers
             WHERE u.id_utilisateur IS NULL ORDER BY p.nom, p.prenom"
        );
        foreach ($rows as $r) {
            $out[$r['v']] = $r['l'];
        }
        return $out;
    }

    /** @return array{enseignant: bool, etudiant: bool} */
    public static function profil(int $idPers): array
    {
        return [
            'enseignant' => (bool) Database::val('SELECT 1 FROM enseignant WHERE id_pers = ?', [$idPers]),
            'etudiant'   => (bool) Database::val('SELECT 1 FROM etudiant WHERE id_pers = ?', [$idPers]),
        ];
    }

    /** Vérifie la cohérence rôles / profil. Retourne un message d'erreur ou null. */
    public static function erreurRoles(int $idPers, array $roles): ?string
    {
        $p = self::profil($idPers);
        foreach ($roles as $r) {
            if (in_array($r, ['ENSEIGNANT', 'RESPONSABLE'], true) && !$p['enseignant']) {
                return 'Les rôles Enseignant et Responsable pédagogique exigent que la personne soit enregistrée comme enseignant.';
            }
            if ($r === 'ETUDIANT' && !$p['etudiant']) {
                return 'Le rôle Étudiant exige que la personne soit enregistrée comme étudiant.';
            }
        }
        if (in_array('ENSEIGNANT', $roles, true) && in_array('ETUDIANT', $roles, true)) {
            return 'Un compte ne peut pas être à la fois enseignant et étudiant.';
        }
        return null;
    }

    public static function creer(int $idPers, string $login, string $hash, array $roles): int
    {
        return Database::transaction(function (\PDO $pdo) use ($idPers, $login, $hash, $roles): int {
            $pdo->prepare('INSERT INTO utilisateur (id_pers, login, mot_de_passe_hash, est_actif, doit_changer_mdp) VALUES (?, ?, ?, 1, 1)')
                ->execute([$idPers, $login, $hash]);
            $id = (int) $pdo->lastInsertId();
            self::poserRoles($pdo, $id, $roles);
            return $id;
        });
    }

    public static function modifier(int $id, string $login, array $roles): void
    {
        Database::transaction(function (\PDO $pdo) use ($id, $login, $roles): void {
            $pdo->prepare('UPDATE utilisateur SET login = ? WHERE id_utilisateur = ?')->execute([$login, $id]);
            self::poserRoles($pdo, $id, $roles);
        });
    }

    public static function poserRoles(\PDO $pdo, int $id, array $roles): void
    {
        $pdo->prepare('DELETE FROM utilisateur_role WHERE id_utilisateur = ?')->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO utilisateur_role (id_utilisateur, id_role) SELECT ?, id_role FROM role WHERE code = ?');
        foreach ($roles as $code) {
            $ins->execute([$id, $code]);
        }
    }

    public static function definirStatut(int $id, bool $actif): void
    {
        Database::exec('UPDATE utilisateur SET est_actif = ? WHERE id_utilisateur = ?', [(int) $actif, $id]);
    }

    public static function reinitialiserMotDePasse(int $id, string $hash): void
    {
        Database::exec(
            'UPDATE utilisateur SET mot_de_passe_hash = ?, doit_changer_mdp = 1, tentatives_echec = 0, verrouille_jusqua = NULL WHERE id_utilisateur = ?',
            [$hash, $id]
        );
    }

    /** Nombre d'administrateurs actifs, en excluant éventuellement un compte (pour protéger le dernier). */
    public static function adminsActifs(?int $sauf = null): int
    {
        return (int) Database::val(
            "SELECT COUNT(DISTINCT u.id_utilisateur) FROM utilisateur u
             JOIN utilisateur_role ur ON ur.id_utilisateur = u.id_utilisateur
             JOIN role r ON r.id_role = ur.id_role AND r.code = 'ADMIN'
             WHERE u.est_actif = 1 AND u.id_utilisateur <> ?",
            [$sauf ?? 0]
        );
    }
}
