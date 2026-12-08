<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

/** Personnes et profils enseignant / étudiant. */
final class Personne
{
    private static function filtres(string $type, array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[]  = '(p.nom LIKE ? OR p.prenom LIKE ? OR p.email LIKE ? OR p.matricule LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        if ($type === 'etudiant') {
            foreach (['id_formation', 'id_filiere', 'numero_semestre'] as $k) {
                if (($f[$k] ?? '') !== '') {
                    $w[] = "et.$k = ?";
                    $p[] = (int) $f[$k];
                }
            }
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(string $type, array $f): int
    {
        [$w, $p] = self::filtres($type, $f);
        $profil = $type === 'enseignant' ? 'enseignant e ON e.id_pers = p.id_pers' : 'etudiant et ON et.id_pers = p.id_pers';
        return (int) Database::val("SELECT COUNT(*) FROM personne p JOIN $profil WHERE $w", $p);
    }

    public static function lister(string $type, array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($type, $f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        if ($type === 'enseignant') {
            $sql = "SELECT p.id_pers AS id, p.matricule, CONCAT(p.nom, ' ', p.prenom) AS nom, p.email, p.phone,
                           e.specialite, e.grade, u.login, u.est_actif,
                           (SELECT GROUP_CONCAT(r.code ORDER BY r.id_role SEPARATOR ',') FROM utilisateur_role ur JOIN role r ON r.id_role = ur.id_role WHERE ur.id_utilisateur = u.id_utilisateur) AS roles
                    FROM personne p JOIN enseignant e ON e.id_pers = p.id_pers
                    LEFT JOIN utilisateur u ON u.id_pers = p.id_pers
                    WHERE $w ORDER BY p.nom, p.prenom LIMIT $limite OFFSET $decalage";
        } else {
            $sql = "SELECT p.id_pers AS id, p.matricule, CONCAT(p.nom, ' ', p.prenom) AS nom, p.email, p.phone,
                           fo.libelle_formation, fi.libelle_filiere, et.numero_semestre, u.login, u.est_actif
                    FROM personne p JOIN etudiant et ON et.id_pers = p.id_pers
                    JOIN formation fo ON fo.id_formation = et.id_formation
                    JOIN filiere fi ON fi.id_filiere = et.id_filiere
                    LEFT JOIN utilisateur u ON u.id_pers = p.id_pers
                    WHERE $w ORDER BY p.nom, p.prenom LIMIT $limite OFFSET $decalage";
        }
        return Database::all($sql, $p);
    }

    public static function trouver(string $type, int $id): ?array
    {
        $profil = $type === 'enseignant'
            ? 'e.specialite, e.grade FROM personne p JOIN enseignant e ON e.id_pers = p.id_pers'
            : 'et.id_formation, et.id_filiere, et.numero_semestre FROM personne p JOIN etudiant et ON et.id_pers = p.id_pers';
        return Database::row("SELECT p.id_pers AS id, p.matricule, p.nom, p.prenom, p.phone, p.email, $profil WHERE p.id_pers = ?", [$id]);
    }

    public static function emailExiste(string $email, ?int $sauf = null): bool
    {
        return (bool) Database::val('SELECT 1 FROM personne WHERE email = ? AND id_pers <> ?', [$email, $sauf ?? 0]);
    }

    public static function matriculeExiste(string $matricule, ?int $sauf = null): bool
    {
        return (bool) Database::val('SELECT 1 FROM personne WHERE matricule = ? AND id_pers <> ?', [$matricule, $sauf ?? 0]);
    }

    public static function filiereDansFormation(int $formation, int $filiere): bool
    {
        return (bool) Database::val('SELECT 1 FROM appartenir WHERE id_formation = ? AND id_filiere = ?', [$formation, $filiere]);
    }

    public static function semestresDeFormation(int $formation): int
    {
        return (int) Database::val('SELECT nombre_semestre FROM formation WHERE id_formation = ?', [$formation]);
    }

    /** Personne sans profil (compte administratif). */
    public static function creerSimple(string $nom, string $prenom, string $email): int
    {
        Database::exec('INSERT INTO personne (nom, prenom, email) VALUES (?, ?, ?)', [$nom, $prenom, $email]);
        return (int) Database::pdo()->lastInsertId();
    }

    public static function creer(string $type, array $d): int
    {
        return Database::transaction(function (\PDO $pdo) use ($type, $d): int {
            $pdo->prepare('INSERT INTO personne (matricule, nom, prenom, phone, email) VALUES (?, ?, ?, ?, ?)')
                ->execute([$d['matricule'], $d['nom'], $d['prenom'], $d['phone'], $d['email']]);
            $id = (int) $pdo->lastInsertId();
            self::ecrireProfil($pdo, $type, $id, $d, true);
            return $id;
        });
    }

    public static function modifier(string $type, int $id, array $d): void
    {
        Database::transaction(function (\PDO $pdo) use ($type, $id, $d): void {
            $pdo->prepare('UPDATE personne SET matricule = ?, nom = ?, prenom = ?, phone = ?, email = ? WHERE id_pers = ?')
                ->execute([$d['matricule'], $d['nom'], $d['prenom'], $d['phone'], $d['email'], $id]);
            self::ecrireProfil($pdo, $type, $id, $d, false);
        });
    }

    private static function ecrireProfil(\PDO $pdo, string $type, int $id, array $d, bool $creation): void
    {
        if ($type === 'enseignant') {
            $sql = $creation ? 'INSERT INTO enseignant (specialite, grade, id_pers) VALUES (?, ?, ?)' : 'UPDATE enseignant SET specialite = ?, grade = ? WHERE id_pers = ?';
            $pdo->prepare($sql)->execute([$d['specialite'], $d['grade'], $id]);
        } else {
            $sql = $creation
                ? 'INSERT INTO etudiant (id_formation, id_filiere, numero_semestre, id_pers) VALUES (?, ?, ?, ?)'
                : 'UPDATE etudiant SET id_formation = ?, id_filiere = ?, numero_semestre = ? WHERE id_pers = ?';
            $pdo->prepare($sql)->execute([$d['id_formation'], $d['id_filiere'], $d['numero_semestre'], $id]);
        }
    }

    /** Supprime la personne (le profil suit par cascade). Le contrôle « pas de compte » est fait par l'appelant. */
    public static function supprimer(int $id): bool
    {
        return Database::exec('DELETE FROM personne WHERE id_pers = ?', [$id]) > 0;
    }

    public static function libelle(int $id): string
    {
        return (string) Database::val("SELECT CONCAT(prenom, ' ', nom) FROM personne WHERE id_pers = ?", [$id]);
    }
}
