<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Cours
{
    private static function filtres(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[]  = '(c.code_cours LIKE ? OR c.libelle_cours LIKE ?)';
            array_push($p, $like, $like);
        }
        foreach (['id_formation', 'numero_semestre'] as $k) {
            if (($f[$k] ?? '') !== '') {
                $w[] = "c.$k = ?";
                $p[] = (int) $f[$k];
            }
        }
        if (($f['id_filiere'] ?? '') !== '') {
            $w[] = 'EXISTS (SELECT 1 FROM cours_filiere x WHERE x.id_cours = c.id_cours AND x.id_filiere = ?)';
            $p[] = (int) $f['id_filiere'];
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(array $f): int
    {
        [$w, $p] = self::filtres($f);
        return (int) Database::val("SELECT COUNT(*) FROM cours c WHERE $w", $p);
    }

    public static function lister(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT c.id_cours AS id, c.code_cours, c.libelle_cours, c.volume_hre, c.numero_semestre, fo.libelle_formation,
                    (SELECT GROUP_CONCAT(fi.libelle_filiere ORDER BY fi.libelle_filiere SEPARATOR ',') FROM cours_filiere cf JOIN filiere fi ON fi.id_filiere = cf.id_filiere WHERE cf.id_cours = c.id_cours) AS filieres,
                    (SELECT GROUP_CONCAT(CONCAT(pe.nom, ' ', pe.prenom) ORDER BY pe.nom SEPARATOR ',') FROM dispenser d JOIN personne pe ON pe.id_pers = d.id_pers WHERE d.id_cours = c.id_cours) AS enseignants
             FROM cours c JOIN formation fo ON fo.id_formation = c.id_formation
             WHERE $w ORDER BY c.numero_semestre, c.code_cours LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function trouver(int $id): ?array
    {
        $c = Database::row('SELECT id_cours AS id, code_cours, libelle_cours, volume_hre, id_formation, numero_semestre FROM cours WHERE id_cours = ?', [$id]);
        if ($c) {
            $c['filieres']    = array_column(Database::all('SELECT id_filiere AS v FROM cours_filiere WHERE id_cours = ?', [$id]), 'v');
            $c['enseignants'] = array_column(Database::all('SELECT id_pers AS v FROM dispenser WHERE id_cours = ?', [$id]), 'v');
        }
        return $c;
    }

    public static function codeExiste(string $code, ?int $sauf = null): bool
    {
        return (bool) Database::val('SELECT 1 FROM cours WHERE code_cours = ? AND id_cours <> ?', [$code, $sauf ?? 0]);
    }

    public static function creer(array $d): int
    {
        return Database::transaction(function (\PDO $pdo) use ($d): int {
            $pdo->prepare('INSERT INTO cours (code_cours, libelle_cours, volume_hre, id_formation, numero_semestre) VALUES (?, ?, ?, ?, ?)')
                ->execute([$d['code_cours'], $d['libelle_cours'], $d['volume_hre'], $d['id_formation'], $d['numero_semestre']]);
            $id = (int) $pdo->lastInsertId();
            self::liaisons($pdo, $id, $d);
            return $id;
        });
    }

    public static function modifier(int $id, array $d): void
    {
        Database::transaction(function (\PDO $pdo) use ($id, $d): void {
            $pdo->prepare('UPDATE cours SET code_cours = ?, libelle_cours = ?, volume_hre = ?, id_formation = ?, numero_semestre = ? WHERE id_cours = ?')
                ->execute([$d['code_cours'], $d['libelle_cours'], $d['volume_hre'], $d['id_formation'], $d['numero_semestre'], $id]);
            self::liaisons($pdo, $id, $d);
        });
    }

    private static function liaisons(\PDO $pdo, int $id, array $d): void
    {
        Referentiel::synchroniser($pdo, ['table' => 'cours_filiere', 'local' => 'id_cours', 'foreign' => 'id_filiere'], $id, $d['filieres']);
        Referentiel::synchroniser($pdo, ['table' => 'dispenser', 'local' => 'id_cours', 'foreign' => 'id_pers'], $id, $d['enseignants']);
    }

    public static function supprimer(int $id): bool
    {
        return Database::exec('DELETE FROM cours WHERE id_cours = ?', [$id]) > 0;
    }

    public static function filieresHorsFormation(int $formation, array $filieres): array
    {
        $hors = [];
        foreach ($filieres as $fi) {
            if (!Personne::filiereDansFormation($formation, (int) $fi)) {
                $hors[] = $fi;
            }
        }
        return $hors;
    }
}
