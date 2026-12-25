<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Pagination;
use App\Models\Journal;

final class JournalController extends BaseController
{
    private const PAR_PAGE = 25;

    /** Filtres lus dans l'URL : communs à l'écran et à l'export CSV. */
    public static function filtresRequete(array $actions): array
    {
        $date = static fn (string $k): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        return [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'action' => array_key_exists((string) ($_GET['action'] ?? ''), $actions) ? (string) $_GET['action'] : '',
            'du'     => $date('du'),
            'au'     => $date('au'),
        ];
    }

    /** JSON des détails en « clé : valeur ». */
    public static function detailsLisibles(?string $json, string $separateur = ' | '): string
    {
        $d = json_decode((string) $json, true);
        if (!is_array($d)) {
            return (string) $json;
        }
        $out = [];
        foreach ($d as $k => $v) {
            $out[] = $k . ' : ' . (is_bool($v) ? ($v ? 'oui' : 'non') : (is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)));
        }
        return implode($separateur, $out);
    }

    public function index(): void
    {
        $actions = Journal::optionsActions();
        $f = self::filtresRequete($actions);
        $page  = Pagination::page();
        $total = Journal::compter($f);
        $rows  = Journal::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        $this->view('admin/journal', [
            'exportUrl' => url('admin/journal/export') . '?' . http_build_query(array_filter($f)),
            'title' => 'Journal d\'activité', 'subtitle' => 'Traçabilité des connexions et des opérations sensibles (lecture seule).',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['date_action', 'Date', 'datetime'], ['login', 'Utilisateur', 'text'], ['action', 'Action', 'badge'], ['cible', 'Cible', 'text'],
                          ['adresse_ip', 'Adresse IP', 'text'], ['details', 'Détails', 'json']],
            'rows' => $rows,
            'filters' => [
                'action' => ['label' => 'Action', 'type' => 'select', 'options' => $actions],
                'q'      => ['label' => 'Recherche', 'hint' => 'Utilisateur, cible, IP, détails'],
                'du'     => ['label' => 'Du', 'type' => 'date'],
                'au'     => ['label' => 'Au', 'type' => 'date'],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucune entrée ne correspond à ces critères.',
        ], 'admin');
    }
}
