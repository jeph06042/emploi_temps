<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Journal
{
    private static function filtres(array $f): array
    {
        $w = ['1 = 1'];
        $p = [];
        if (($f['action'] ?? '') !== '') {
            $w[] = 'j.action = ?';
            $p[] = $f['action'];
        }
        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $w[]  = '(u.login LIKE ? OR j.entite LIKE ? OR j.adresse_ip LIKE ? OR j.details LIKE ?)';
            array_push($p, $like, $like, $like, $like);
        }
        if (($f['du'] ?? '') !== '') {
            $w[] = 'j.date_action >= ?';
            $p[] = $f['du'] . ' 00:00:00';
        }
        if (($f['au'] ?? '') !== '') {
            $w[] = 'j.date_action <= ?';
            $p[] = $f['au'] . ' 23:59:59';
        }
        return [implode(' AND ', $w), $p];
    }

    public static function compter(array $f): int
    {
        [$w, $p] = self::filtres($f);
        return (int) Database::val("SELECT COUNT(*) FROM journal_action j LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur WHERE $w", $p);
    }

    public static function lister(array $f, int $limite, int $decalage): array
    {
        [$w, $p] = self::filtres($f);
        $limite = max(1, $limite);
        $decalage = max(0, $decalage);
        return Database::all(
            "SELECT j.id_journal AS id, j.date_action, COALESCE(u.login, '—') AS login, j.action,
                    CONCAT_WS(' #', j.entite, j.id_entite) AS cible, j.adresse_ip, j.user_agent, j.details
             FROM journal_action j LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur
             WHERE $w ORDER BY j.id_journal DESC LIMIT $limite OFFSET $decalage",
            $p
        );
    }

    public static function optionsActions(): array
    {
        $out = [];
        foreach (Database::all('SELECT DISTINCT action FROM journal_action ORDER BY action') as $r) {
            $out[$r['action']] = $r['action'];
        }
        return $out;
    }
}
