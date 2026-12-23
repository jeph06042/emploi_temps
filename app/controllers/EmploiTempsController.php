<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Grille;
use App\Helpers\Logger;
use App\Helpers\Pagination;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Compte;
use App\Models\Conflits;
use App\Models\Emploi;
use App\Models\Generateur;
use App\Models\Personne;
use App\Models\Planning;
use App\Models\Referentiel;
use App\Models\Validation;
use App\Models\VolumeCours;
use DateTimeImmutable;

/** Espace responsable pédagogique : cycle de vie des emplois du temps. */
final class EmploiTempsController extends BaseController
{
    private const PAR_PAGE = 15;
    private const STATUTS = ['BROUILLON' => 'Brouillons', 'PUBLIE' => 'Publiés', 'ARCHIVE' => 'Archivés'];
    private const OPT_FORMATIONS = 'SELECT id_formation AS v, libelle_formation AS l FROM formation ORDER BY libelle_formation';
    private const OPT_FILIERES   = 'SELECT id_filiere AS v, libelle_filiere AS l FROM filiere ORDER BY libelle_filiere';

    private function emploi(array $p): array
    {
        return Emploi::trouver((int) $p['id']) ?? abort(404);
    }

    // ------------------------------------------------------------------ liste

    public function index(): void
    {
        $semestres = Emploi::optionsSemestres();
        $f = [
            'statut'       => array_key_exists($_GET['statut'] ?? '', self::STATUTS) ? $_GET['statut'] : '',
            'id_formation' => ctype_digit((string) ($_GET['id_formation'] ?? '')) ? (string) $_GET['id_formation'] : '',
            'id_filiere'   => ctype_digit((string) ($_GET['id_filiere'] ?? '')) ? (string) $_GET['id_filiere'] : '',
            'id_semestre'  => array_key_exists((string) ($_GET['id_semestre'] ?? ''), $semestres) ? (string) $_GET['id_semestre'] : '',
        ];
        $page  = Pagination::page();
        $total = Emploi::compter($f);
        $rows  = Emploi::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['_actions'] = [
                ['label' => 'Ouvrir', 'icon' => 'fa-folder-open', 'url' => url("responsable/emplois/$id"), 'method' => 'get'],
                ['label' => 'Aperçu', 'icon' => 'fa-eye', 'url' => url("responsable/emplois/$id/apercu"), 'method' => 'get'],
            ];
            if ($r['statut'] === 'PUBLIE') {
                $r['_actions'][] = ['label' => 'Réviser', 'icon' => 'fa-code-branch', 'url' => url("responsable/emplois/$id/reviser"), 'method' => 'post', 'tone' => 'gold',
                    'confirm' => 'Créer un brouillon de révision à partir de cet emploi du temps ? La version publiée reste visible jusqu\'à la publication du brouillon.', 'confirm_label' => 'Créer la révision'];
                $r['_actions'][] = ['label' => 'Archiver', 'icon' => 'fa-box-archive', 'url' => url("responsable/emplois/$id/archiver"), 'method' => 'post', 'tone' => 'rose',
                    'confirm' => 'Archiver cet emploi du temps ? Les étudiants ne le verront plus.', 'confirm_label' => 'Archiver'];
            }
            if ($r['statut'] === 'BROUILLON') {
                $r['_actions'][] = ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("responsable/emplois/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                    'confirm' => 'Supprimer ce brouillon et ses ' . $r['nb_seances'] . ' séance(s) ?', 'confirm_label' => 'Supprimer'];
            }
        }
        unset($r);

        $this->view('admin/list', [
            'title' => 'Emplois du temps',
            'subtitle' => 'Un emploi du temps est propre à une formation, une filière et un semestre. Il reste invisible des étudiants tant qu\'il est en brouillon.',
            'createUrl' => url('responsable/emplois/nouveau'), 'createLabel' => 'Nouvel emploi du temps',
            'columns' => [['libelle_filiere', 'Filière', 'text'], ['libelle_formation', 'Formation', 'text'], ['semestre', 'Semestre', 'text'], ['periode', 'Période', 'text'],
                          ['nb_seances', 'Séances', 'text'], ['statut', 'Statut', 'badge', ['BROUILLON' => 'gold', 'PUBLIE' => 'green', 'ARCHIVE' => 'slate']], ['date_publication', 'Publié le', 'datetime']],
            'rows' => $rows,
            'filters' => [
                'statut'       => ['label' => 'Statut', 'type' => 'select', 'options' => self::STATUTS],
                'id_formation' => ['label' => 'Formation', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FORMATIONS)],
                'id_filiere'   => ['label' => 'Filière', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FILIERES)],
                'id_semestre'  => ['label' => 'Semestre', 'type' => 'select', 'options' => $semestres],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucun emploi du temps. Utilisez « Nouvel emploi du temps » pour commencer.',
        ], 'responsable');
    }

    // ------------------------------------------------------------------ création

    private function champsCreation(): array
    {
        return Referentiel::resoudre([
            'id_semestre'  => ['label' => 'Année académique et semestre', 'type' => 'select', 'required' => true, 'options' => Emploi::optionsSemestres(), 'full' => true],
            'id_formation' => ['label' => 'Formation', 'type' => 'select', 'required' => true, 'options' => self::OPT_FORMATIONS],
            'id_filiere'   => ['label' => 'Filière', 'type' => 'select', 'required' => true, 'options' => self::OPT_FILIERES, 'hint' => 'Doit appartenir à la formation choisie.'],
            'date_debut'   => ['label' => 'Début de la période', 'type' => 'date', 'required' => true],
            'date_fin'     => ['label' => 'Fin de la période', 'type' => 'date', 'required' => true, 'hint' => 'La période doit rester dans le semestre.'],
        ]);
    }

    public function nouveau(): void
    {
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Nouvel emploi du temps',
            'intro' => 'Il est créé en brouillon : vous programmez ensuite les séances, vérifiez les conflits puis envoyez-le au directeur.',
            'action' => url('responsable/emplois'), 'fields' => $this->champsCreation(),
            'values' => $old, 'errors' => $err, 'cancel' => url('responsable/emplois'), 'submit' => 'Créer le brouillon',
        ], 'responsable');
    }

    public function store(): void
    {
        [$d, $err] = Validator::run($this->champsCreation(), $_POST);
        Validator::ordre($d, 'date_debut', 'date_fin', $err, 'La fin doit être postérieure ou égale au début.', false);

        if (!$err) {
            $sem = Emploi::semestre((int) $d['id_semestre']);
            if (!Personne::filiereDansFormation((int) $d['id_formation'], (int) $d['id_filiere'])) {
                $err['id_filiere'] = 'Cette filière n\'est pas rattachée à la formation choisie.';
            }
            if ($sem && ($d['date_debut'] < $sem['date_debut'] || $d['date_fin'] > $sem['date_fin'])) {
                $err['date_debut'] = 'La période doit rester dans le semestre (du ' . date_courte($sem['date_debut']) . ' au ' . date_courte($sem['date_fin']) . ').';
            }
        }
        if (!$err) {
            // Seule une période qui chevauche une période existante est refusée : on peut programmer la période suivante
            $exist = Emploi::existePourCible((int) $d['id_formation'], (int) $d['id_filiere'], (int) $d['id_semestre'], ['BROUILLON', 'PUBLIE'], null, $d['date_debut'], $d['date_fin']);
            if ($exist) {
                $err['id_filiere'] = $exist['statut'] === 'BROUILLON'
                    ? 'Un brouillon existe déjà sur cette période (ou une période qui la chevauche) : ouvrez-le.'
                    : 'Un emploi du temps est déjà publié sur cette période (ou une période qui la chevauche) : utilisez « Réviser » pour le modifier, ou choisissez une période suivante.';
            }
        }
        if ($err) {
            $this->retour('responsable/emplois/nouveau', $err);
        }

        $id = Emploi::creer($d, (int) Auth::id());
        Logger::log('EMPLOI_CREATION', 'emploi_temps', $id, $d);
        Session::flash('success', 'Brouillon créé. Programmez maintenant les séances.');
        redirect("responsable/emplois/$id");
    }

    // ------------------------------------------------------------------ éditeur / aperçu

    private function lundiDemande(array $emploi, array $seances): DateTimeImmutable
    {
        return Grille::lundi($emploi['date_debut']);   // une seule grille pour tout le semestre
    }

    public function show(array $p): void
    {
        $e = $this->emploi($p);
        $seances = Planning::seances((int) $e['id']);
        $lundi = $this->lundiDemande($e, $seances);
        $brouillon = $e['statut'] === 'BROUILLON';

        $rows = [];
        foreach ($seances as $s) {
            $row = [
                'jour' => Grille::JOURS[(int) date('N', strtotime($s['date_seance'])) - 1], 'horaire' => substr($s['heure_debut'], 0, 5) . ' – ' . substr($s['heure_fin'], 0, 5),
                'cours' => $s['code_cours'] . ' · ' . $s['libelle_cours'], 'libelle_salle' => $s['libelle_salle'],
                'enseignants' => implode(',', array_column($s['enseignants'], 'label')), 'type_seance' => $s['type_seance'], '_actions' => [],
            ];
            if ($brouillon) {
                $row['_actions'] = [
                    ['label' => 'Modifier', 'icon' => 'fa-pen', 'url' => url('responsable/seances/' . $s['id_seance'] . '/modifier'), 'method' => 'get'],
                    ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url('responsable/seances/' . $s['id_seance'] . '/supprimer'), 'method' => 'post', 'tone' => 'rose',
                     'confirm' => 'Supprimer cette séance ?', 'confirm_label' => 'Supprimer'],
                ];
            }
            $rows[] = $row;
        }

        Conflits::viderCache();
        $this->view('responsable/emploi', [
            'title' => $e['libelle_filiere'] . ' · ' . $e['libelle_semestre'], 'e' => $e, 'brouillon' => $brouillon,
            'conflits' => Conflits::emploi($e), 'bilan' => Planning::bilanCours($e),
            'grille' => Grille::construire($seances, Planning::creneaux(), $lundi), 'lundi' => $lundi,
            'semaines' => [$lundi], 'rows' => $rows, 'nbSeances' => count($seances), 'volumes' => VolumeCours::pourEmploi($e),
        ] + Validation::pourVue((int) $e['id']), 'responsable');
    }

    public function apercu(array $p): void
    {
        $e = $this->emploi($p);
        $seances = Planning::seances((int) $e['id']);
        $creneaux = Planning::creneaux();
        $toutes = false;
        $lundi = $this->lundiDemande($e, $seances);
        $grilles = [['lundi' => $lundi, 'grille' => Grille::construire($seances, $creneaux, $lundi)]];
        $this->view('responsable/apercu', [
            'title' => 'Aperçu · ' . $e['libelle_filiere'], 'e' => $e, 'grilles' => $grilles, 'toutes' => $toutes,
            'bilan' => Planning::bilanCours($e), 'semaines' => [$lundi], 'lundi' => $lundi,
        ] + Validation::pourVue((int) $e['id']), 'responsable');
    }

    // ------------------------------------------------------------------ cycle de vie

    public function soumettre(array $p): void
    {
        $e = $this->emploi($p);
        try {
            Validation::soumettre((int) $e['id'], (int) Auth::id());
            Logger::log('EMPLOI_SOUMISSION', 'emploi_temps', (int) $e['id']);
            $texte = sprintf('%s – %s : emploi du temps du %s au %s à signer.', $e['libelle_filiere'], $e['libelle_semestre'], date_courte($e['date_debut']), date_courte($e['date_fin']));
            foreach (Compte::lister(['q' => '', 'statut' => '1', 'role' => 'DIRECTEUR'], 5, 0) as $dir) {
                Database::exec("INSERT INTO notification (id_utilisateur, id_emploi, type_notif, titre, message, lien) VALUES (?, ?, 'PUBLICATION', 'Emploi du temps à signer', ?, 'directeur/signatures')",
                    [(int) $dir['id'], (int) $e['id'], $texte]);
            }
            Session::flash('success', 'Emploi du temps envoyé au directeur.');
        } catch (RegleMetierException $x) {
            Session::flash('error', $x->getMessage());
        }
        redirect('responsable/emplois/' . $e['id']);
    }

    public function archiver(array $p): void
    {
        $e = $this->emploi($p);
        if ($e['statut'] !== 'PUBLIE') {
            Session::flash('error', 'Seul un emploi du temps publié peut être archivé.');
            redirect('responsable/emplois/' . $e['id']);
        }
        Emploi::archiver((int) $e['id']);
        Logger::log('EMPLOI_ARCHIVAGE', 'emploi_temps', (int) $e['id']);
        Session::flash('success', 'Emploi du temps archivé.');
        redirect('responsable/emplois');
    }

    public function reviser(array $p): void
    {
        $e = $this->emploi($p);
        if ($e['statut'] !== 'PUBLIE') {
            Session::flash('error', 'Seul un emploi du temps publié peut être révisé.');
            redirect('responsable/emplois/' . $e['id']);
        }
        if ($autre = Emploi::existePourCible((int) $e['id_formation'], (int) $e['id_filiere'], (int) $e['id_semestre'], ['BROUILLON'], null, $e['date_debut'], $e['date_fin'])) {
            Session::flash('warning', 'Un brouillon de révision existe déjà : le voici.');
            redirect('responsable/emplois/' . $autre['id']);
        }
        $id = Emploi::reviser((int) $e['id'], (int) Auth::id());
        Logger::log('EMPLOI_REVISION', 'emploi_temps', $id, ['source' => (int) $e['id']]);
        Session::flash('success', 'Révision créée. Modifiez ce brouillon puis envoyez-le au directeur : les étudiants seront prévenus de la modification.');
        redirect("responsable/emplois/$id");
    }

    public function supprimer(array $p): void
    {
        $e = $this->emploi($p);
        if ($e['statut'] !== 'BROUILLON') {
            Session::flash('error', 'Seul un brouillon peut être supprimé ; archivez un emploi du temps publié.');
            redirect('responsable/emplois/' . $e['id']);
        }
        $this->exigerNonSoumis($e);
        Emploi::supprimerBrouillon((int) $e['id']);
        Logger::log('EMPLOI_SUPPRESSION', 'emploi_temps', (int) $e['id'], ['filiere' => $e['libelle_filiere'], 'semestre' => $e['libelle_semestre']]);
        Session::flash('success', 'Brouillon supprimé.');
        redirect('responsable/emplois');
    }

    // ------------------------------------------------------------------ génération automatique

    private function champsGeneration(): array
    {
        $creneaux = [];
        foreach (Planning::creneaux() as $c) {
            $creneaux[$c['id_creneau']] = $c['libelle'] . ' (' . substr($c['heure_debut'], 0, 5) . '–' . substr($c['heure_fin'], 0, 5) . ')';
        }
        return [
            'jours'           => ['label' => 'Jours utilisables', 'type' => 'multi', 'required' => true, 'options' => [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi']],
            'creneaux'        => ['label' => 'Créneaux utilisables', 'type' => 'multi', 'required' => true, 'options' => $creneaux],
            'max_par_semaine' => ['label' => 'Séances maximum par cours et par semaine', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 6, 'default' => 2, 'full' => true,
                                  'hint' => 'Répartit les cours sur la période au lieu de tout concentrer en début de semestre.'],
        ];
    }

    public function formGenerer(array $p): void
    {
        $e = $this->emploi($p);
        $this->exigerBrouillon($e);
        $champs = $this->champsGeneration();
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Génération automatique',
            'intro' => 'Le système place les cours restants selon les titulaires, disponibilités, salles et volumes horaires, sans jamais créer de conflit. Les séances existantes sont conservées et tout reste modifiable ensuite.',
            'action' => url('responsable/emplois/' . $e['id'] . '/generer'), 'fields' => $champs,
            'values' => $old ?: ['jours' => [1, 2, 3, 4, 5, 6], 'creneaux' => array_keys($champs['creneaux']['options']), 'max_par_semaine' => 2], 'errors' => $err,
            'cancel' => url('responsable/emplois/' . $e['id']), 'submit' => 'Générer les séances',
        ], 'responsable');
    }

    public function generer(array $p): void
    {
        $e = $this->emploi($p);
        $this->exigerBrouillon($e);
        [$d, $err] = Validator::run($this->champsGeneration(), $_POST);
        if ($err) {
            $this->retour('responsable/emplois/' . $e['id'] . '/generer', $err);
        }
        try {
            $r = Database::avecVerrou('edt_planning', 10, fn () => Database::transaction(
                fn () => Generateur::executer($e, $d['jours'], $d['creneaux'], (int) $d['max_par_semaine'])
            ));
        } catch (RegleMetierException $x) {
            Session::flash('error', $x->getMessage());
            redirect('responsable/emplois/' . $e['id']);
        }
        Logger::log('EMPLOI_GENERATION', 'emploi_temps', (int) $e['id'], ['seances_creees' => $r['crees'], 'cours_incomplets' => array_column($r['incomplets'], 'cours')]);
        Session::flash($r['crees'] > 0 ? 'success' : 'warning', $r['crees'] . ' séance(s) générée(s). Vérifiez le résultat et corrigez-le si besoin.');
        foreach (array_slice($r['incomplets'], 0, 8) as $i) {
            Session::flash('warning', $i['cours'] . ' : ' . $i['raison'] . '.');
        }
        redirect('responsable/emplois/' . $e['id']);
    }

    private function exigerNonSoumis(array $e): void
    {
        if ((Validation::derniere((int) $e['id'])['statut'] ?? '') === 'soumis') {
            Session::flash('error', 'En attente de la décision du directeur : modification impossible.');
            redirect('responsable/emplois/' . $e['id']);
        }
    }

    private function exigerBrouillon(array $e): void
    {
        $this->exigerNonSoumis($e);
        if ($e['statut'] !== 'BROUILLON') {
            Session::flash('error', 'Cet emploi du temps n\'est plus un brouillon. Utilisez « Réviser » pour le modifier.');
            redirect('responsable/emplois/' . $e['id']);
        }
    }
}
