<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Logger;
use App\Helpers\Pagination;
use App\Helpers\Session;
use App\Models\Seance;

/** Consultation des séances et suppression des séances d'un brouillon. La programmation est au module 4. */
final class SeanceController extends BaseController
{
    private const PAR_PAGE = 20;

    public function index(): void
    {
        $emplois = Seance::optionsEmplois();
        $f = [
            'q'         => trim((string) ($_GET['q'] ?? '')),
            'id_emploi' => array_key_exists((string) ($_GET['id_emploi'] ?? ''), $emplois) ? (string) $_GET['id_emploi'] : '',
        ];
        $page  = Pagination::page();
        $total = Seance::compter($f);
        $rows  = Seance::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['horaire'] = substr($r['heure_debut'], 0, 5) . ' – ' . substr($r['heure_fin'], 0, 5);
            $r['cours']   = $r['code_cours'] . ' · ' . $r['libelle_cours'];
            $r['_actions'] = $r['statut'] === 'BROUILLON' ? [[
                'label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("admin/seances/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                'confirm' => 'Supprimer cette séance du brouillon ?', 'confirm_label' => 'Supprimer',
            ]] : [];
        }
        unset($r);

        $this->view('admin/list', [
            'title' => 'Séances', 'subtitle' => 'Vue d\'ensemble des séances programmées. Seules celles d\'un brouillon peuvent être supprimées ici.',
            'note' => 'La création et la modification des séances (avec détection des conflits) sont assurées par le responsable pédagogique.',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['date_seance', 'Date', 'date'], ['horaire', 'Horaire', 'text'], ['cours', 'Cours', 'text'], ['libelle_salle', 'Salle', 'text'],
                          ['enseignants', 'Intervenants', 'badges'], ['type_seance', 'Type', 'text'],
                          ['statut', 'Emploi du temps', 'badge', ['BROUILLON' => 'gold', 'PUBLIE' => 'green', 'ARCHIVE' => 'slate']]],
            'rows' => $rows,
            'filters' => [
                'id_emploi' => ['label' => 'Emploi du temps', 'type' => 'select', 'options' => $emplois, 'full' => true],
                'q'         => ['label' => 'Recherche', 'hint' => 'Code, intitulé ou salle'],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucune séance programmée pour le moment.',
        ], 'admin');
    }

    public function supprimer(array $p): void
    {
        $id     = (int) $p['id'];
        $statut = Seance::statutEmploi($id) ?? abort(404);
        if ($statut !== 'BROUILLON') {
            Logger::log('SEANCE_SUPPRESSION_REFUSEE', 'seance', $id, ['statut' => $statut]);
            Session::flash('error', 'Cette séance appartient à un emploi du temps ' . ($statut === 'PUBLIE' ? 'publié' : 'archivé') . ' : elle ne peut pas être supprimée ici.');
            redirect('admin/seances');
        }
        Seance::supprimer($id);
        Logger::log('SEANCE_SUPPRESSION', 'seance', $id);
        Session::flash('success', 'Séance supprimée.');
        redirect('admin/seances');
    }
}
