<?php
declare(strict_types=1);

use App\Config\Database;
use App\Helpers\Validator;

/**
 * Référentiels administrables. Une entrée décrit : la table, les champs (mêmes clés que le Validator),
 * la requête de liste, les colonnes affichées, et d'éventuelles règles métier (validate / after_save).
 * Un champ "multi" avec "pivot" gère une association plusieurs-à-plusieurs.
 */

$optDepartements = 'SELECT id_depart AS v, nom_depart AS l FROM departement ORDER BY nom_depart';
$optNiveaux      = 'SELECT id_niveau AS v, libelle_niveau AS l FROM niveau ORDER BY id_niveau';
$optFilieres     = 'SELECT id_filiere AS v, libelle_filiere AS l FROM filiere ORDER BY libelle_filiere';
$optAnnees       = 'SELECT id_annee AS v, libelle_annee AS l FROM annee_acad ORDER BY date_debut DESC';
$optEnseignants  = "SELECT e.id_pers AS v, CONCAT(p.nom, ' ', p.prenom) AS l FROM enseignant e JOIN personne p ON p.id_pers = e.id_pers ORDER BY p.nom, p.prenom";

return [

    'niveaux' => [
        'table' => 'niveau', 'pk' => 'id_niveau', 'titre' => 'Niveaux', 'singulier' => 'niveau', 'f' => false,
        'sous_titre' => 'Niveaux d\'études proposés (Niveau 1 à Niveau 5…).', 'label' => 'libelle_niveau',
        'fields' => [
            'libelle_niveau' => ['label' => 'Libellé', 'required' => true, 'max' => 60, 'full' => true],
        ],
        'list_sql' => 'SELECT id_niveau AS id, libelle_niveau FROM niveau ORDER BY id_niveau',
        'columns'  => [['libelle_niveau', 'Libellé', 'text']],
    ],

    'departements' => [
        'table' => 'departement', 'pk' => 'id_depart', 'titre' => 'Départements', 'singulier' => 'département', 'f' => false,
        'sous_titre' => 'Départements, avec leur chef (obligatoirement un enseignant).', 'label' => 'nom_depart',
        'fields' => [
            'nom_depart'  => ['label' => 'Nom du département', 'required' => true, 'max' => 150, 'full' => true],
            'chef_depart' => ['label' => 'Chef de département', 'type' => 'select', 'options' => $optEnseignants, 'hint' => 'Facultatif. Seuls les enseignants enregistrés sont proposés.', 'full' => true],
        ],
        'list_sql' => "SELECT d.id_depart AS id, d.nom_depart, CONCAT(p.nom, ' ', p.prenom) AS chef,
                              (SELECT COUNT(*) FROM filiere f WHERE f.id_depart = d.id_depart) AS nb_filieres,
                              (SELECT COUNT(*) FROM salle s WHERE s.id_depart = d.id_depart) AS nb_salles
                       FROM departement d LEFT JOIN personne p ON p.id_pers = d.chef_depart ORDER BY d.nom_depart",
        'columns'  => [['nom_depart', 'Département', 'text'], ['chef', 'Chef', 'text'], ['nb_filieres', 'Filières', 'text'], ['nb_salles', 'Salles', 'text']],
    ],

    'filieres' => [
        'table' => 'filiere', 'pk' => 'id_filiere', 'titre' => 'Filières', 'singulier' => 'filière', 'f' => true,
        'sous_titre' => 'Filières par département et niveaux qu\'elles contiennent.', 'label' => 'libelle_filiere',
        'fields' => [
            'libelle_filiere' => ['label' => 'Libellé', 'required' => true, 'max' => 150],
            'id_depart'       => ['label' => 'Département', 'type' => 'select', 'required' => true, 'options' => $optDepartements],
            'niveaux'         => ['label' => 'Niveaux contenus', 'type' => 'multi', 'options' => $optNiveaux,
                                  'pivot' => ['table' => 'contenir', 'local' => 'id_filiere', 'foreign' => 'id_niveau']],
        ],
        'list_sql' => "SELECT f.id_filiere AS id, f.libelle_filiere, d.nom_depart,
                              (SELECT GROUP_CONCAT(n.libelle_niveau ORDER BY n.id_niveau SEPARATOR ',') FROM contenir c JOIN niveau n ON n.id_niveau = c.id_niveau WHERE c.id_filiere = f.id_filiere) AS niveaux
                       FROM filiere f JOIN departement d ON d.id_depart = f.id_depart ORDER BY f.libelle_filiere",
        'columns'  => [['libelle_filiere', 'Filière', 'text'], ['nom_depart', 'Département', 'text'], ['niveaux', 'Niveaux', 'badges']],
    ],

    'formations' => [
        'table' => 'formation', 'pk' => 'id_formation', 'titre' => 'Formations', 'singulier' => 'formation', 'f' => true,
        'sous_titre' => 'Formations, départements qui les proposent et filières rattachées.', 'label' => 'libelle_formation',
        'fields' => [
            'libelle_formation' => ['label' => 'Libellé', 'required' => true, 'max' => 150],
            'cycle'             => ['label' => 'Cycle', 'required' => true, 'max' => 60, 'hint' => 'Ex. Licence, Master, Ingénieur.'],
            'nombre_semestre'   => ['label' => 'Nombre de semestres', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 12],
            'departements'      => ['label' => 'Départements qui la proposent', 'type' => 'multi', 'options' => $optDepartements,
                                    'pivot' => ['table' => 'proposer', 'local' => 'id_formation', 'foreign' => 'id_depart']],
            'filieres'          => ['label' => 'Filières rattachées', 'type' => 'multi', 'options' => $optFilieres,
                                    'pivot' => ['table' => 'appartenir', 'local' => 'id_formation', 'foreign' => 'id_filiere']],
        ],
        'list_sql' => "SELECT fo.id_formation AS id, fo.libelle_formation, fo.cycle, fo.nombre_semestre,
                              (SELECT GROUP_CONCAT(fi.libelle_filiere ORDER BY fi.libelle_filiere SEPARATOR ',') FROM appartenir a JOIN filiere fi ON fi.id_filiere = a.id_filiere WHERE a.id_formation = fo.id_formation) AS filieres
                       FROM formation fo ORDER BY fo.libelle_formation",
        'columns'  => [['libelle_formation', 'Formation', 'text'], ['cycle', 'Cycle', 'text'], ['nombre_semestre', 'Semestres', 'text'], ['filieres', 'Filières', 'badges']],
    ],

    'annees' => [
        'table' => 'annee_acad', 'pk' => 'id_annee', 'titre' => 'Années académiques', 'singulier' => 'année académique', 'f' => true,
        'sous_titre' => 'Une seule année peut être courante à la fois.', 'label' => 'libelle_annee',
        'fields' => [
            'libelle_annee' => ['label' => 'Libellé', 'required' => true, 'max' => 20, 'hint' => 'Format 2026/2027.',
                                'pattern' => '#^\d{4}/\d{4}$#', 'pattern_message' => 'Utilisez le format 2026/2027.'],
            'est_courante'  => ['label' => 'Année courante', 'type' => 'checkbox', 'hint' => 'Remplace l\'année courante actuelle.'],
            'date_debut'    => ['label' => 'Date de début', 'type' => 'date', 'required' => true],
            'date_fin'      => ['label' => 'Date de fin', 'type' => 'date', 'required' => true],
        ],
        'validate' => static function (array $d, ?int $id): array {
            $e = [];
            Validator::ordre($d, 'date_debut', 'date_fin', $e, 'La date de fin doit être postérieure à la date de début.');
            return $e;
        },
        'after_save' => static function (\PDO $pdo, int $id, array $d): void {
            if (!empty($d['est_courante'])) {
                $pdo->prepare('UPDATE annee_acad SET est_courante = 0 WHERE id_annee <> ?')->execute([$id]);
            }
        },
        'list_sql' => 'SELECT id_annee AS id, libelle_annee, date_debut, date_fin, est_courante FROM annee_acad ORDER BY date_debut DESC',
        'columns'  => [['libelle_annee', 'Année', 'text'], ['date_debut', 'Début', 'date'], ['date_fin', 'Fin', 'date'], ['est_courante', 'Courante', 'bool']],
    ],

    'semestres' => [
        'table' => 'semestre', 'pk' => 'id_semestre', 'titre' => 'Semestres', 'singulier' => 'semestre', 'f' => false,
        'sous_titre' => 'Semestres de chaque année académique (le rang relie cours et étudiants).', 'label' => 'libelle_semestre',
        'fields' => [
            'id_annee'         => ['label' => 'Année académique', 'type' => 'select', 'required' => true, 'options' => $optAnnees],
            'numero'           => ['label' => 'Rang du semestre', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 12, 'hint' => 'Ex. 5 pour le semestre 5.'],
            'libelle_semestre' => ['label' => 'Libellé', 'required' => true, 'max' => 60],
            'date_debut'       => ['label' => 'Date de début', 'type' => 'date', 'required' => true],
            'date_fin'         => ['label' => 'Date de fin', 'type' => 'date', 'required' => true],
        ],
        'validate' => static function (array $d, ?int $id): array {
            $e = [];
            Validator::ordre($d, 'date_debut', 'date_fin', $e, 'La date de fin doit être postérieure à la date de début.');
            if (!$e && !empty($d['id_annee'])) {
                $a = Database::row('SELECT date_debut, date_fin FROM annee_acad WHERE id_annee = ?', [$d['id_annee']]);
                if ($a && ($d['date_debut'] < $a['date_debut'] || $d['date_fin'] > $a['date_fin'])) {
                    $e['date_debut'] = 'Le semestre doit rester dans l\'année académique (' . date_courte($a['date_debut']) . ' au ' . date_courte($a['date_fin']) . ').';
                }
            }
            return $e;
        },
        'list_sql' => 'SELECT s.id_semestre AS id, s.numero, s.libelle_semestre, a.libelle_annee, s.date_debut, s.date_fin
                       FROM semestre s JOIN annee_acad a ON a.id_annee = s.id_annee ORDER BY a.date_debut DESC, s.numero',
        'columns'  => [['libelle_annee', 'Année', 'text'], ['numero', 'Rang', 'text'], ['libelle_semestre', 'Semestre', 'text'], ['date_debut', 'Début', 'date'], ['date_fin', 'Fin', 'date']],
    ],

    'salles' => [
        'table' => 'salle', 'pk' => 'id_salle', 'titre' => 'Salles', 'singulier' => 'salle', 'f' => true,
        'sous_titre' => 'Salles et capacités, utilisées pour contrôler les effectifs lors de la programmation.', 'label' => 'libelle_salle',
        'fields' => [
            'libelle_salle' => ['label' => 'Nom de la salle', 'required' => true, 'max' => 60],
            'capacite'      => ['label' => 'Capacité (places)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 5000],
            'id_depart'     => ['label' => 'Département de rattachement', 'type' => 'select', 'required' => true, 'options' => $optDepartements, 'full' => true],
        ],
        'list_sql' => 'SELECT s.id_salle AS id, s.libelle_salle, s.capacite, d.nom_depart FROM salle s JOIN departement d ON d.id_depart = s.id_depart ORDER BY s.libelle_salle',
        'columns'  => [['libelle_salle', 'Salle', 'text'], ['capacite', 'Capacité', 'text'], ['nom_depart', 'Département', 'text']],
    ],

    'creneaux' => [
        'table' => 'creneau', 'pk' => 'id_creneau', 'titre' => 'Créneaux horaires', 'singulier' => 'créneau', 'f' => false,
        'sous_titre' => 'Plages types de la grille hebdomadaire (ex. 07H30-11H30 et 12H00-16H00).', 'label' => 'libelle',
        'fields' => [
            'libelle'     => ['label' => 'Libellé', 'required' => true, 'max' => 40],
            'ordre'       => ['label' => 'Ordre dans la journée', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 20],
            'heure_debut' => ['label' => 'Début', 'type' => 'time', 'required' => true],
            'heure_fin'   => ['label' => 'Fin', 'type' => 'time', 'required' => true],
        ],
        'validate' => static function (array $d, ?int $id): array {
            $e = [];
            Validator::ordre($d, 'heure_debut', 'heure_fin', $e, 'L\'heure de fin doit être postérieure à l\'heure de début.');
            return $e;
        },
        'list_sql' => 'SELECT id_creneau AS id, libelle, ordre, heure_debut, heure_fin FROM creneau ORDER BY ordre',
        'columns'  => [['ordre', 'Ordre', 'text'], ['libelle', 'Libellé', 'text'], ['heure_debut', 'Début', 'heure'], ['heure_fin', 'Fin', 'heure']],
    ],
];
