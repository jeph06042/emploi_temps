<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Pagination;
use App\Models\Consultation;
use App\Models\Cours;
use App\Models\Planning;
use App\Models\Referentiel;

/** Pages de consultation du responsable : disponibilités, cours, salles, structure académique. */
final class ConsultationController extends BaseController
{
    public function disponibilites(): void
    {
        $enseignants = Planning::optionsEnseignants();
        $jours = array_combine(['LUNDI', 'MARDI', 'MERCREDI', 'JEUDI', 'VENDREDI', 'SAMEDI', 'DIMANCHE'], ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche']);
        $f = [
            'id_pers'    => array_key_exists((string) ($_GET['id_pers'] ?? ''), $enseignants) ? (string) $_GET['id_pers'] : '',
            'jour'       => array_key_exists((string) ($_GET['jour'] ?? ''), $jours) ? (string) $_GET['jour'] : '',
            'type_dispo' => in_array($_GET['type_dispo'] ?? '', ['DISPONIBLE', 'INDISPONIBLE'], true) ? $_GET['type_dispo'] : '',
        ];
        $page = Pagination::page();
        $this->view('admin/list', [
            'title' => 'Disponibilités des enseignants',
            'subtitle' => 'Déclarées par les enseignants. Une indisponibilité bloque la programmation ; une disponibilité absente du créneau déclenche un avertissement.',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['enseignant', 'Enseignant', 'text'], ['jour', 'Jour', 'text'], ['heure_debut', 'Début', 'heure'], ['heure_fin', 'Fin', 'heure'],
                          ['type_dispo', 'Type', 'badge', ['DISPONIBLE' => 'green', 'INDISPONIBLE' => 'rose']], ['commentaire', 'Commentaire', 'text']],
            'rows' => Consultation::dispos($f, 25, Pagination::decalage($page, 25)),
            'filters' => [
                'id_pers'    => ['label' => 'Enseignant', 'type' => 'select', 'options' => $enseignants, 'full' => true],
                'jour'       => ['label' => 'Jour', 'type' => 'select', 'options' => $jours],
                'type_dispo' => ['label' => 'Type', 'type' => 'select', 'options' => ['DISPONIBLE' => 'Disponible', 'INDISPONIBLE' => 'Indisponible']],
            ],
            'filterValues' => $f, 'total' => Consultation::compterDispos($f), 'page' => $page, 'perPage' => 25,
            'empty' => 'Aucune disponibilité déclarée pour ces critères.',
        ], 'responsable');
    }

    public function cours(): void
    {
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        foreach (['id_formation', 'id_filiere', 'numero_semestre'] as $k) {
            $f[$k] = ctype_digit((string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        }
        $page = Pagination::page();
        $rows = Cours::lister($f, 20, Pagination::decalage($page, 20));
        foreach ($rows as &$r) {
            $r['volume_hre'] .= ' h';
            $r['numero_semestre'] = 'S' . $r['numero_semestre'];
            $r['filieres'] = strtr((string) $r['filieres'], ['Génie Logiciel' => 'GLO', 'Génie Réseaux et Télécommunications' => 'GRT']);
        }
        unset($r);
        $this->view('admin/list', [
            'sansRetour' => ['code_cours', 'filieres'],
            'title' => 'Cours', 'subtitle' => 'Catalogue des cours disponibles pour la programmation (modifiable par l\'administrateur).',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['code_cours', 'Code', 'text'], ['libelle_cours', 'Intitulé', 'text'], ['volume_hre', 'Volume', 'text'], ['numero_semestre', 'Sem.', 'text'],
                          ['filieres', 'Filières', 'badges'], ['enseignants', 'Titulaires', 'badges']],
            'rows' => $rows,
            'filters' => [
                'q'            => ['label' => 'Recherche', 'hint' => 'Code ou intitulé'],
                'id_formation' => ['label' => 'Formation', 'type' => 'select', 'options' => Referentiel::options('SELECT id_formation AS v, libelle_formation AS l FROM formation ORDER BY libelle_formation')],
                'id_filiere'   => ['label' => 'Filière', 'type' => 'select', 'options' => Referentiel::options('SELECT id_filiere AS v, libelle_filiere AS l FROM filiere ORDER BY libelle_filiere')],
                'numero_semestre' => ['label' => 'Semestre (rang)', 'type' => 'number', 'min' => 1, 'max' => 12],
            ],
            'filterValues' => $f, 'total' => Cours::compter($f), 'page' => $page, 'perPage' => 20, 'empty' => 'Aucun cours.',
        ], 'responsable');
    }

    public function salles(): void
    {
        $rows = Consultation::salles();
        $this->view('admin/list', [
            'title' => 'Salles et capacités', 'subtitle' => 'La capacité est comparée à l\'effectif prévu à chaque programmation.',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['libelle_salle', 'Salle', 'text'], ['capacite', 'Capacité (places)', 'text'], ['nom_depart', 'Département', 'text'], ['nb_seances', 'Séances programmées', 'text']],
            'rows' => $rows, 'total' => count($rows), 'page' => 1, 'perPage' => max(1, count($rows)), 'empty' => 'Aucune salle.',
        ], 'responsable');
    }

    public function structure(): void
    {
        $rows = Consultation::structure();
        $this->view('admin/list', [
            'title' => 'Formations, filières et niveaux', 'subtitle' => 'Structure académique en lecture seule.',
            'createUrl' => null, 'createLabel' => '',
            'columns' => [['libelle_filiere', 'Filière', 'text'], ['nom_depart', 'Département', 'text'], ['formations', 'Formations', 'badges'], ['niveaux', 'Niveaux', 'badges']],
            'rows' => $rows, 'total' => count($rows), 'page' => 1, 'perPage' => max(1, count($rows)), 'empty' => 'Aucune filière.',
        ], 'responsable');
    }
}