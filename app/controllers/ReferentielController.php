<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\DbError;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Referentiel;
use PDOException;

/** CRUD générique des référentiels (niveaux, départements, filières, formations, années, semestres, salles, créneaux). */
final class ReferentielController extends BaseController
{
    private function cfg(array $p): array
    {
        $cfg = Referentiel::config((string) ($p['slug'] ?? ''));
        if ($cfg === null) {
            abort(404);
        }
        $cfg['slug'] = $p['slug'];
        return $cfg;
    }

    private function accord(array $cfg, string $mot): string
    {
        return ucfirst($cfg['singulier']) . ' ' . $mot . ($cfg['f'] ? 'e' : '') . '.';
    }

    public function index(array $p): void
    {
        $cfg  = $this->cfg($p);
        $slug = $cfg['slug'];
        $rows = Referentiel::lister($cfg);

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['_actions'] = [
                ['label' => 'Modifier', 'icon' => 'fa-pen', 'url' => url("admin/$slug/$id/modifier"), 'method' => 'get'],
                ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("admin/$slug/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                 'confirm' => 'Supprimer « ' . ($r[$cfg['label']] ?? '') . ' » ? Cette action est définitive.', 'confirm_label' => 'Supprimer'],
            ];
        }
        unset($r);

        $this->view('admin/list', [
            'title' => $cfg['titre'], 'subtitle' => $cfg['sous_titre'],
            'createUrl' => url("admin/$slug/nouveau"), 'createLabel' => 'Ajouter',
            'columns' => $cfg['columns'], 'rows' => $rows, 'filters' => [], 'filterValues' => [],
            'total' => count($rows), 'page' => 1, 'perPage' => max(1, count($rows)),
            'empty' => 'Aucun élément pour le moment. Utilisez « Ajouter » pour commencer.',
        ], 'admin');
    }

    public function nouveau(array $p): void
    {
        $cfg = $this->cfg($p);
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Ajouter : ' . $cfg['singulier'], 'intro' => $cfg['sous_titre'],
            'action' => url('admin/' . $cfg['slug']), 'fields' => Referentiel::resoudre($cfg['fields']),
            'values' => $old, 'errors' => $err, 'cancel' => url('admin/' . $cfg['slug']), 'submit' => 'Enregistrer',
        ], 'admin');
    }

    public function modifier(array $p): void
    {
        $cfg = $this->cfg($p);
        $id  = (int) $p['id'];
        $rec = Referentiel::trouver($cfg, $id) ?? abort(404);
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Modifier : ' . $cfg['singulier'], 'intro' => $cfg['sous_titre'],
            'action' => url("admin/{$cfg['slug']}/$id"), 'fields' => Referentiel::resoudre($cfg['fields']),
            'values' => $old ?: $rec, 'errors' => $err, 'cancel' => url('admin/' . $cfg['slug']), 'submit' => 'Enregistrer les modifications',
        ], 'admin');
    }

    public function store(array $p): void
    {
        $this->enregistrer($this->cfg($p), null);
    }

    public function update(array $p): void
    {
        $cfg = $this->cfg($p);
        Referentiel::trouver($cfg, (int) $p['id']) ?? abort(404);
        $this->enregistrer($cfg, (int) $p['id']);
    }

    private function enregistrer(array $cfg, ?int $id): void
    {
        $slug    = $cfg['slug'];
        $retour  = $id === null ? "admin/$slug/nouveau" : "admin/$slug/$id/modifier";
        $champs  = Referentiel::resoudre($cfg['fields']);
        [$data, $err] = Validator::run($champs, $_POST);
        if (!$err && isset($cfg['validate'])) {
            $err = ($cfg['validate'])($data, $id);
        }
        if ($err) {
            $this->retour($retour, $err);
        }

        try {
            if ($id === null) {
                $id = Referentiel::creer($cfg, $data);
                Logger::log('REF_CREATION', $cfg['table'], $id, $data);
                Session::flash('success', $this->accord($cfg, 'créé'));
            } else {
                Referentiel::modifier($cfg, $id, $data);
                Logger::log('REF_MODIFICATION', $cfg['table'], $id, $data);
                Session::flash('success', $this->accord($cfg, 'modifié'));
            }
        } catch (PDOException $e) {
            $this->retour($retour, [], DbError::message($e, 'ce ' . $cfg['singulier']));
        }
        redirect("admin/$slug");
    }

    public function supprimer(array $p): void
    {
        $cfg = $this->cfg($p);
        $id  = (int) $p['id'];
        $rec = Referentiel::trouver($cfg, $id) ?? abort(404);
        try {
            Referentiel::supprimer($cfg, $id);
            Logger::log('REF_SUPPRESSION', $cfg['table'], $id, [$cfg['label'] => $rec[$cfg['label']] ?? null]);
            Session::flash('success', $this->accord($cfg, 'supprimé'));
        } catch (PDOException $e) {
            Session::flash('error', DbError::message($e, 'ce ' . $cfg['singulier']));
        }
        redirect('admin/' . $cfg['slug']);
    }
}
