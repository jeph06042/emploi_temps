<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\DbError;
use App\Helpers\Logger;
use App\Helpers\Pagination;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Cours;
use App\Models\Personne;
use App\Models\Referentiel;
use PDOException;

final class CoursController extends BaseController
{
    private const PAR_PAGE = 15;
    private const OPT_FORMATIONS  = 'SELECT id_formation AS v, libelle_formation AS l FROM formation ORDER BY libelle_formation';
    private const OPT_FILIERES    = 'SELECT id_filiere AS v, libelle_filiere AS l FROM filiere ORDER BY libelle_filiere';
    private const OPT_ENSEIGNANTS = "SELECT e.id_pers AS v, CONCAT(p.nom, ' ', p.prenom) AS l FROM enseignant e JOIN personne p ON p.id_pers = e.id_pers ORDER BY p.nom, p.prenom";

    private function champs(): array
    {
        return Referentiel::resoudre([
            'code_cours'      => ['label' => 'Code', 'required' => true, 'max' => 30, 'hint' => 'Ex. EPD-GIT-3021.',
                                  'pattern' => '/^[A-Za-z0-9._-]+$/', 'pattern_message' => 'Lettres, chiffres, point, tiret ou souligné uniquement.'],
            'volume_hre'      => ['label' => 'Volume horaire total (h)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 500],
            'libelle_cours'   => ['label' => 'Intitulé', 'required' => true, 'max' => 200, 'full' => true],
            'id_formation'    => ['label' => 'Formation', 'type' => 'select', 'required' => true, 'options' => self::OPT_FORMATIONS],
            'numero_semestre' => ['label' => 'Semestre (rang)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 12],
            'filieres'        => ['label' => 'Filières concernées', 'type' => 'multi', 'required' => true, 'options' => self::OPT_FILIERES,
                                  'hint' => 'Plusieurs filières pour un cours de tronc commun.'],
            'enseignants'     => ['label' => 'Enseignants titulaires', 'type' => 'multi', 'options' => self::OPT_ENSEIGNANTS,
                                  'hint' => 'Facultatif : le responsable pédagogique affecte l\'intervenant de chaque séance.'],
        ]);
    }

    public function index(): void
    {
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        foreach (['id_formation', 'id_filiere', 'numero_semestre'] as $k) {
            $f[$k] = ctype_digit((string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        }
        $page  = Pagination::page();
        $total = Cours::compter($f);
        $rows  = Cours::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['volume_hre'] = $r['volume_hre'] . ' h';
            $r['numero_semestre'] = 'S' . $r['numero_semestre'];
            $r['filieres'] = strtr((string) $r['filieres'], ['Génie Logiciel' => 'GLO', 'Génie Réseaux et Télécommunications' => 'GRT']);
            $r['enseignants'] = str_replace(',', ', ', (string) $r['enseignants']);
            $r['_actions'] = [
                ['label' => 'Modifier', 'icon' => 'fa-pen', 'url' => url("admin/cours/$id/modifier"), 'method' => 'get'],
                ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("admin/cours/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                 'confirm' => 'Supprimer le cours « ' . $r['code_cours'] . ' » ? Impossible s\'il est déjà programmé.', 'confirm_label' => 'Supprimer'],
            ];
        }
        unset($r);

        $this->view('admin/list', [
            'iconesSeules' => true, 'sansRetour' => ['code_cours', 'filieres', 'enseignants'],
            'title' => 'Cours', 'subtitle' => 'Catalogue des cours : volume horaire, semestre, filières concernées et enseignants titulaires.',
            'createUrl' => url('admin/cours/nouveau'), 'createLabel' => 'Nouveau cours',
            'columns' => [['code_cours', 'Code', 'text'], ['libelle_cours', 'Intitulé', 'text'], ['volume_hre', 'Volume', 'text'], ['numero_semestre', 'Sem.', 'text'],
                          ['filieres', 'Filières', 'badges'], ['enseignants', 'Titulaires', 'text']],
            'rows' => $rows,
            'filters' => [
                'q'            => ['label' => 'Recherche', 'hint' => 'Code ou intitulé'],
                'id_formation' => ['label' => 'Formation', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FORMATIONS)],
                'id_filiere'   => ['label' => 'Filière', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FILIERES)],
                'numero_semestre' => ['label' => 'Semestre (rang)', 'type' => 'number', 'min' => 1, 'max' => 12],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucun cours ne correspond à ces critères.',
        ], 'admin');
    }

    public function nouveau(): void
    {
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Nouveau cours', 'action' => url('admin/cours'), 'fields' => $this->champs(),
            'values' => $old, 'errors' => $err, 'cancel' => url('admin/cours'), 'submit' => 'Enregistrer',
        ], 'admin');
    }

    public function modifier(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Cours::trouver($id) ?? abort(404);
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Modifier le cours', 'action' => url("admin/cours/$id"), 'fields' => $this->champs(),
            'values' => $old ?: $rec, 'errors' => $err, 'cancel' => url('admin/cours'), 'submit' => 'Enregistrer les modifications',
        ], 'admin');
    }

    private function valider(?int $id): array
    {
        [$d, $err] = Validator::run($this->champs(), $_POST);
        if (!isset($err['code_cours']) && !empty($d['code_cours']) && Cours::codeExiste($d['code_cours'], $id)) {
            $err['code_cours'] = 'Ce code est déjà utilisé par un autre cours.';
        }
        if (!isset($err['id_formation']) && !isset($err['numero_semestre']) && $d['id_formation'] && $d['numero_semestre']
            && $d['numero_semestre'] > Personne::semestresDeFormation((int) $d['id_formation'])) {
            $err['numero_semestre'] = 'Cette formation ne compte que ' . Personne::semestresDeFormation((int) $d['id_formation']) . ' semestres.';
        }
        if (!isset($err['filieres']) && !isset($err['id_formation']) && $d['id_formation']) {
            $hors = Cours::filieresHorsFormation((int) $d['id_formation'], $d['filieres']);
            if ($hors) {
                $err['filieres'] = 'Certaines filières choisies ne sont pas rattachées à cette formation.';
            }
        }
        return [$d, $err];
    }

    public function store(): void
    {
        [$d, $err] = $this->valider(null);
        if ($err) {
            $this->retour('admin/cours/nouveau', $err);
        }
        try {
            $id = Cours::creer($d);
        } catch (PDOException $e) {
            $this->retour('admin/cours/nouveau', [], DbError::message($e, 'ce cours'));
        }
        Logger::log('COURS_CREATION', 'cours', $id, ['code' => $d['code_cours'], 'filieres' => $d['filieres'], 'enseignants' => $d['enseignants']]);
        Session::flash('success', 'Cours créé.');
        redirect('admin/cours');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        Cours::trouver($id) ?? abort(404);
        [$d, $err] = $this->valider($id);
        if ($err) {
            $this->retour("admin/cours/$id/modifier", $err);
        }
        try {
            Cours::modifier($id, $d);
        } catch (PDOException $e) {
            $this->retour("admin/cours/$id/modifier", [], DbError::message($e, 'ce cours'));
        }
        Logger::log('COURS_MODIFICATION', 'cours', $id, ['code' => $d['code_cours'], 'filieres' => $d['filieres'], 'enseignants' => $d['enseignants']]);
        Session::flash('success', 'Cours modifié.');
        redirect('admin/cours');
    }

    public function supprimer(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Cours::trouver($id) ?? abort(404);
        try {
            Cours::supprimer($id);
            Logger::log('COURS_SUPPRESSION', 'cours', $id, ['code' => $rec['code_cours']]);
            Session::flash('success', 'Cours supprimé.');
        } catch (PDOException $e) {
            Session::flash('error', DbError::message($e, 'ce cours'));
        }
        redirect('admin/cours');
    }
}
