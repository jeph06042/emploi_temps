<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Pagination;
use App\Models\Journal;

final class JournalController extends BaseController
{
    private const PAR_PAGE = 25;

    public function index(): void
    {
        $actions = Journal::optionsActions();
        $date = static fn (string $k): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        $f = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'action' => array_key_exists((string) ($_GET['action'] ?? ''), $actions) ? (string) $_GET['action'] : '',
            'du'     => $date('du'),
            'au'     => $date('au'),
        ];
        $page  = Pagination::page();
        $total = Journal::compter($f);
        $rows  = Journal::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        $this->view('admin/list', [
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
