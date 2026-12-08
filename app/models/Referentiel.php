<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Config;
use App\Config\Database;

/**
 * Moteur CRUD commun aux référentiels décrits dans config/referentiels.php.
 * Les noms de tables et de colonnes viennent UNIQUEMENT de la configuration ; toutes les valeurs sont liées.
 */
final class Referentiel
{
    public static function config(string $slug): ?array
    {
        return Config::get("referentiels.$slug");
    }

    /** Remplace les "options" fournies sous forme de requête SQL par un tableau [valeur => libellé]. */
    public static function resoudre(array $champs): array
    {
        foreach ($champs as $nom => $def) {
            if (isset($def['options']) && is_string($def['options'])) {
                $champs[$nom]['options'] = self::options($def['options']);
            }
        }
        return $champs;
    }

    public static function options(string $sql): array
    {
        $out = [];
        foreach (Database::all($sql) as $r) {
            $out[$r['v']] = $r['l'];
        }
        return $out;
    }

    public static function lister(array $cfg): array
    {
        return Database::all($cfg['list_sql']);
    }

    public static function trouver(array $cfg, int $id): ?array
    {
        $ligne = Database::row("SELECT * FROM `{$cfg['table']}` WHERE `{$cfg['pk']}` = ?", [$id]);
        if ($ligne === null) {
            return null;
        }
        foreach ($cfg['fields'] as $nom => $def) {
            if (isset($def['pivot'])) {
                $p = $def['pivot'];
                $ligne[$nom] = array_column(
                    Database::all("SELECT `{$p['foreign']}` AS v FROM `{$p['table']}` WHERE `{$p['local']}` = ?", [$id]),
                    'v'
                );
            }
        }
        return $ligne;
    }

    public static function creer(array $cfg, array $data): int
    {
        return Database::transaction(function (\PDO $pdo) use ($cfg, $data): int {
            $colonnes = self::colonnes($cfg);
            $sql = sprintf(
                'INSERT INTO `%s` (%s) VALUES (%s)',
                $cfg['table'],
                implode(', ', array_map(fn ($c) => "`$c`", $colonnes)),
                implode(', ', array_fill(0, count($colonnes), '?'))
            );
            $pdo->prepare($sql)->execute(array_map(fn ($c) => $data[$c] ?? null, $colonnes));
            $id = (int) $pdo->lastInsertId();
            self::suite($pdo, $cfg, $id, $data);
            return $id;
        });
    }

    public static function modifier(array $cfg, int $id, array $data): void
    {
        Database::transaction(function (\PDO $pdo) use ($cfg, $id, $data): void {
            $colonnes = self::colonnes($cfg);
            $sql = sprintf(
                'UPDATE `%s` SET %s WHERE `%s` = ?',
                $cfg['table'],
                implode(', ', array_map(fn ($c) => "`$c` = ?", $colonnes)),
                $cfg['pk']
            );
            $pdo->prepare($sql)->execute([...array_map(fn ($c) => $data[$c] ?? null, $colonnes), $id]);
            self::suite($pdo, $cfg, $id, $data);
        });
    }

    public static function supprimer(array $cfg, int $id): bool
    {
        return Database::exec("DELETE FROM `{$cfg['table']}` WHERE `{$cfg['pk']}` = ?", [$id]) > 0;
    }

    /** Colonnes réellement présentes dans la table (hors associations plusieurs-à-plusieurs). */
    private static function colonnes(array $cfg): array
    {
        return array_keys(array_filter($cfg['fields'], fn ($d) => !isset($d['pivot'])));
    }

    private static function suite(\PDO $pdo, array $cfg, int $id, array $data): void
    {
        foreach ($cfg['fields'] as $nom => $def) {
            if (isset($def['pivot'])) {
                self::synchroniser($pdo, $def['pivot'], $id, $data[$nom] ?? []);
            }
        }
        if (isset($cfg['after_save'])) {
            ($cfg['after_save'])($pdo, $id, $data);
        }
    }

    /**
     * Synchronisation différentielle : on ne supprime que les liens retirés et on n'ajoute que les nouveaux.
     * (Supprimer puis tout recréer échouerait dès qu'un lien inchangé est référencé par une clé étrangère.)
     */
    public static function synchroniser(\PDO $pdo, array $pivot, int $id, array $nouveaux): void
    {
        $t = $pivot['table'];
        $l = $pivot['local'];
        $f = $pivot['foreign'];
        $st = $pdo->prepare("SELECT `$f` FROM `$t` WHERE `$l` = ?");
        $st->execute([$id]);
        $actuels  = array_map('intval', $st->fetchAll(\PDO::FETCH_COLUMN));
        $nouveaux = array_map('intval', $nouveaux);

        foreach (array_diff($actuels, $nouveaux) as $v) {
            $pdo->prepare("DELETE FROM `$t` WHERE `$l` = ? AND `$f` = ?")->execute([$id, $v]);
        }
        foreach (array_diff($nouveaux, $actuels) as $v) {
            $pdo->prepare("INSERT INTO `$t` (`$l`, `$f`) VALUES (?, ?)")->execute([$id, $v]);
        }
    }
}
