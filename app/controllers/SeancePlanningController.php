<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\DbError;
use App\Helpers\Duree;
use App\Helpers\Logger;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Conflits;
use App\Models\Emploi;
use App\Models\Planning;
use PDOException;

/**
 * Programmation des séances d'un brouillon. L'emploi du temps est défini par semestre :
 * une séance = un cours + un jour de la semaine + un créneau (pas de date à saisir).
 */
final class SeancePlanningController extends BaseController
{
    private const JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi'];

    /**
     * Ajoute à chaque cours le temps qu'il reste à programmer : « CODE · Intitulé — reste 37h sur 45h ».
     * Même calcul que le contrôle de volume (séances communes comptées une fois, autres filières du semestre incluses).
     * $sauf = séance en cours de modification, pour ne pas compter ses propres heures.
     */
    private function coursAvecReste(array $e, array $options, ?int $sauf = null): array
    {
        if (!$options) {
            return $options;
        }
        $ids = array_map('intval', array_keys($options));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $volumes = array_column(Database::all("SELECT id_cours, volume_hre FROM cours WHERE id_cours IN ($in)", $ids), 'volume_hre', 'id_cours');

        foreach ($options as $id => $libelle) {
            $max = (int) ($volumes[$id] ?? 0) * 3600;
            if ($max <= 0) {
                continue;
            }
            $reste = max(0, $max - Conflits::secondesProgrammees($e, (int) $id, $sauf));
            $options[$id] = $libelle . ' — ' . ($reste > 0 ? 'reste ' . Duree::format($reste) . ' sur ' . Duree::format($max) : 'volume de ' . Duree::format($max) . ' atteint');
        }
        return $options;
    }

    private function champs(array $e, ?int $sauf = null, bool $avecReste = false): array
    {
        $cours = Planning::optionsCours($e);
        return [
            'id_cours'       => ['label' => 'Cours', 'type' => 'select', 'required' => true, 'options' => $avecReste ? $this->coursAvecReste($e, $cours, $sauf) : $cours, 'full' => true],
            'jour'           => ['label' => 'Jour', 'type' => 'select', 'required' => true, 'options' => self::JOURS],
            'id_creneau'     => ['label' => 'Créneau type', 'type' => 'select', 'options' => Planning::optionsCreneaux(), 'ignore' => true, 'hint' => 'Remplit les heures ci-dessous ; ajustables.'],
            'heure_debut'    => ['label' => 'Début', 'type' => 'time', 'required' => true],
            'heure_fin'      => ['label' => 'Fin', 'type' => 'time', 'required' => true],
            'id_salle'       => ['label' => 'Salle', 'type' => 'select', 'required' => true, 'options' => Planning::optionsSalles()],
            'type_seance'    => ['label' => 'Type de séance', 'type' => 'select', 'required' => true, 'options' => Planning::TYPES],
            'enseignants'    => ['label' => 'Intervenant(s)', 'type' => 'multi', 'required' => true, 'options' => Planning::optionsEnseignants(),
                                 'hint' => 'Plusieurs enseignants possibles pour une séance partagée.'],
            'libelle_seance' => ['label' => 'Libellé libre (facultatif)', 'max' => 150, 'full' => true],
        ];
    }

    private function brouillon(int $idEmploi): array
    {
        $e = Emploi::trouver($idEmploi) ?? abort(404);
        if ($e['statut'] !== 'BROUILLON') {
            Session::flash('error', 'Cet emploi du temps n\'est plus un brouillon : utilisez « Réviser » pour le modifier.');
            redirect("responsable/emplois/$idEmploi");
        }
        return $e;
    }

    private function formulaire(array $e, ?int $sauf, array $values, array $err, string $titre, string $intro, string $action): void
    {
        $occupation = Planning::occupation((int) $e['id'], $sauf);
        $nbCreneaux = count(Planning::creneaux());
        // Un jour est grisé quand tous ses créneaux (matin ET après-midi) sont déjà pris
        $pleins = array_map('intval', array_keys(array_filter($occupation, fn ($l) => count($l) >= $nbCreneaux)));

        $this->view('responsable/seance_form', [
            'title' => $titre, 'intro' => $intro, 'action' => $action, 'fields' => $this->champs($e, $sauf, true),
            'values' => $values, 'errors' => $err, 'occupation' => $occupation, 'pleins' => $pleins,
            'cancel' => url('responsable/emplois/' . $e['id']), 'submit' => 'Vérifier et enregistrer',
        ], 'responsable');
    }

    public function nouveau(array $p): void
    {
        $e = $this->brouillon((int) $p['id']);
        [$old, $err] = Session::pullFormState();
        $jour = isset($_GET['date']) && strtotime((string) $_GET['date']) ? (int) date('N', strtotime((string) $_GET['date'])) : '';
        $this->formulaire(
            $e, null, $old ?: ['type_seance' => 'CM', 'jour' => $jour], $err, 'Programmer une séance',
            $e['libelle_filiere'] . ' · ' . $e['libelle_semestre'] . ' · du ' . date_courte($e['date_debut']) . ' au ' . date_courte($e['date_fin']),
            url('responsable/emplois/' . $e['id'] . '/seances')
        );
    }

    public function modifier(array $p): void
    {
        $s = Planning::trouver((int) $p['id']) ?? abort(404);
        $e = $this->brouillon((int) $s['id_emploi']);
        [$old, $err] = Session::pullFormState();
        $s['jour'] = (int) date('N', strtotime($s['date_seance']));
        $s['id_creneau'] = substr($s['heure_debut'], 0, 5) . '|' . substr($s['heure_fin'], 0, 5);
        $this->formulaire(
            $e, (int) $s['id_seance'], $old ?: $s, $err, 'Modifier la séance',
            $e['libelle_filiere'] . ' · ' . $e['libelle_semestre'], url('responsable/seances/' . $s['id_seance'])
        );
    }

    public function store(array $p): void
    {
        $e = $this->brouillon((int) $p['id']);
        $this->enregistrer($e, null, 'responsable/emplois/' . $e['id'] . '/seances/nouveau');
    }

    public function update(array $p): void
    {
        $s = Planning::trouver((int) $p['id']) ?? abort(404);
        $e = $this->brouillon((int) $s['id_emploi']);
        $this->enregistrer($e, (int) $s['id_seance'], 'responsable/seances/' . $s['id_seance'] . '/modifier');
    }

    private function enregistrer(array $e, ?int $idSeance, string $retour): void
    {
        [$d, $err] = Validator::run($this->champs($e), $_POST);
        Validator::ordre($d, 'heure_debut', 'heure_fin', $err, 'L\'heure de fin doit être postérieure à l\'heure de début.');

        if (!$err) {
            // Le jour choisi est enregistré sous la forme de sa première occurrence dans la période
            $d['date_seance'] = Planning::dateDuJour($e, (int) $d['jour']);
            if ($d['date_seance'] > $e['date_fin']) {
                $err['jour'] = 'Ce jour n\'existe pas dans la période de l\'emploi du temps.';
            }
        }
        if ($err) {
            $this->retour($retour, $err);
        }
        $candidat = ['id_seance' => $idSeance, 'id_cours' => $d['id_cours'], 'id_salle' => $d['id_salle'], 'date' => $d['date_seance'],
                     'debut' => $d['heure_debut'], 'fin' => $d['heure_fin'], 'enseignants' => $d['enseignants']];

        try {
            // « vérifier puis écrire » sous verrou : deux planificateurs ne peuvent pas valider le même créneau
            $res = Database::avecVerrou('edt_planning', 10, function () use ($e, $candidat, $d, $idSeance) {
                Conflits::viderCache();
                $messages = Conflits::analyser($e, $candidat);
                if (Conflits::bloquants($messages)) {
                    return ['messages' => $messages];
                }
                if ($idSeance === null) {
                    $id = Planning::creer((int) $e['id'], $d);
                } else {
                    Planning::modifier($idSeance, $d);
                    $id = $idSeance;
                }
                return ['messages' => $messages, 'id' => $id];
            });
        } catch (RegleMetierException $x) {
            $this->retour($retour, [], $x->getMessage());
        } catch (PDOException $x) {
            $this->retour($retour, [], DbError::message($x, 'cette séance'));
        }

        if (!isset($res['id'])) {
            Logger::log('SEANCE_REFUSEE_CONFLIT', 'seance', $idSeance, ['emploi' => (int) $e['id'], 'conflits' => array_column(Conflits::bloquants($res['messages']), 'code')]);
            Session::withOld($_POST);
            foreach (Conflits::bloquants($res['messages']) as $m) {
                Session::flash('error', $m['message']);
            }
            Session::flash('error', 'Séance non enregistrée : résolvez les conflits ci-dessus.');
            redirect($retour);
        }

        Logger::log($idSeance === null ? 'SEANCE_CREATION' : 'SEANCE_MODIFICATION', 'seance', (int) $res['id'], ['emploi' => (int) $e['id'], 'cours' => $d['id_cours'], 'jour' => $d['jour']]);
        Session::flash('success', $idSeance === null ? 'Séance programmée.' : 'Séance modifiée.');
        foreach ($res['messages'] as $m) {   // avertissements non bloquants
            Session::flash('warning', $m['message']);
        }
        redirect('responsable/emplois/' . $e['id']);
    }

    // ------------------------------------------------------------------ journée (matin + après-midi)

    public function journee(array $p): void
    {
        $e = $this->brouillon((int) $p['id']);
        [$old, $err] = Session::pullFormState();
        $jour = isset($_GET['date']) && strtotime((string) $_GET['date']) ? (int) date('N', strtotime((string) $_GET['date'])) : '';
        $occupation = Planning::occupation((int) $e['id']);
        $nbCreneaux = count(Planning::creneaux());
        $pleins = array_map('intval', array_keys(array_filter($occupation, fn ($l) => count($l) >= $nbCreneaux)));

        $this->view('responsable/journee_form', [
            'title' => 'Programmer une journée',
            'intro' => $e['libelle_filiere'] . ' · ' . $e['libelle_semestre'] . ' · du ' . date_courte($e['date_debut']) . ' au ' . date_courte($e['date_fin']),
            'action' => url('responsable/emplois/' . $e['id'] . '/journee'), 'jours' => self::JOURS, 'creneaux' => Planning::creneaux(),
            'cours' => $this->coursAvecReste($e, Planning::optionsCours($e)), 'salles' => Planning::optionsSalles(), 'types' => Planning::TYPES, 'enseignants' => Planning::optionsEnseignants(),
            'values' => $old ?: ['jour' => $jour], 'errors' => $err, 'occupation' => $occupation, 'pleins' => $pleins,
            'cancel' => url('responsable/emplois/' . $e['id']), 'urlSeance' => url('responsable/emplois/' . $e['id'] . '/seances/nouveau'),
        ], 'responsable');
    }

    public function storeJournee(array $p): void
    {
        $e = $this->brouillon((int) $p['id']);
        $retour = 'responsable/emplois/' . $e['id'] . '/journee';
        $err = [];

        $jour = (int) ($_POST['jour'] ?? 0);
        $date = '';
        if (!isset(self::JOURS[$jour])) {
            $err['jour'] = 'Choisissez un jour.';
        } else {
            $date = Planning::dateDuJour($e, $jour);
            if ($date > $e['date_fin']) {
                $err['jour'] = 'Ce jour n\'existe pas dans la période de l\'emploi du temps.';
            }
        }

        $optCours = Planning::optionsCours($e);
        $optSalles = Planning::optionsSalles();
        $optEns = array_map('intval', array_keys(Planning::optionsEnseignants()));
        $blocs = [];
        foreach (Planning::creneaux() as $c) {
            $id = (string) $c['id_creneau'];
            $b = (array) ($_POST['blocs'][$id] ?? []);
            $idCours = (string) ($b['id_cours'] ?? '');
            if ($idCours === '') {
                continue;   // aucun cours sur ce créneau
            }
            $cle = 'bloc_' . $id;
            $salle = (string) ($b['id_salle'] ?? '');
            $type = (string) ($b['type_seance'] ?? '');
            $ens = array_values(array_unique(array_map('intval', (array) ($b['enseignants'] ?? []))));
            if (!isset($optCours[$idCours])) {
                $err[$cle] = 'Cours invalide.';
            } elseif (!isset($optSalles[$salle])) {
                $err[$cle] = 'Choisissez une salle.';
            } elseif (!isset(Planning::TYPES[$type])) {
                $err[$cle] = 'Choisissez un type de séance.';
            } elseif (!$ens || array_diff($ens, $optEns)) {
                $err[$cle] = 'Choisissez au moins un intervenant.';
            } else {
                $blocs[] = ['libelle' => $c['libelle'], 'd' => [
                    'id_cours' => (int) $idCours, 'id_salle' => (int) $salle, 'date_seance' => $date,
                    'heure_debut' => $c['heure_debut'], 'heure_fin' => $c['heure_fin'], 'type_seance' => $type,
                    'enseignants' => $ens, 'libelle_seance' => trim((string) ($b['libelle_seance'] ?? '')) ?: null,
                ]];
            }
        }
        if (!$err && !$blocs) {
            $err['blocs'] = 'Choisissez au moins un cours (matin ou après-midi).';
        }
        if ($err) {
            $this->retour($retour, $err);
        }

        $candidat = fn (array $d): array => ['id_seance' => null, 'id_cours' => $d['id_cours'], 'id_salle' => $d['id_salle'], 'date' => $d['date_seance'],
                                              'debut' => $d['heure_debut'], 'fin' => $d['heure_fin'], 'enseignants' => $d['enseignants']];
        $marquer = function (array $messages, string $libelle): array {
            foreach ($messages as &$m) {
                $m['message'] = $libelle . ' : ' . $m['message'];
            }
            return $messages;
        };

        try {
            $res = Database::avecVerrou('edt_planning', 10, function () use ($e, $blocs, $candidat, $marquer) {
                Conflits::viderCache();
                $tous = [];
                $refus = false;
                foreach ($blocs as $b) {   // 1) tout est contrôlé avant d'écrire quoi que ce soit
                    $m = $marquer(Conflits::analyser($e, $candidat($b['d'])), $b['libelle']);
                    $refus = $refus || (bool) Conflits::bloquants($m);
                    $tous = array_merge($tous, $m);
                }
                if ($refus) {
                    return ['messages' => $tous, 'ids' => []];
                }
                $ids = [];
                foreach ($blocs as $i => $b) {   // 2) écriture ; la 2e séance est recontrôlée (volume d'un même cours)
                    if ($i > 0) {
                        $m = $marquer(Conflits::analyser($e, $candidat($b['d'])), $b['libelle']);
                        if (Conflits::bloquants($m)) {
                            return ['messages' => $m, 'ids' => $ids, 'partiel' => true];
                        }
                    }
                    $ids[] = Planning::creer((int) $e['id'], $b['d']);
                }
                return ['messages' => $tous, 'ids' => $ids];
            });
        } catch (RegleMetierException $x) {
            $this->retour($retour, [], $x->getMessage());
        } catch (PDOException $x) {
            $this->retour($retour, [], DbError::message($x, 'cette journée'));
        }

        $uniques = [];
        foreach ($res['messages'] as $m) {
            $uniques[$m['message']] = $m;
        }

        if (!$res['ids'] || !empty($res['partiel'])) {
            Logger::log('SEANCE_REFUSEE_CONFLIT', 'seance', null, ['emploi' => (int) $e['id'], 'jour' => $jour, 'conflits' => array_column(Conflits::bloquants(array_values($uniques)), 'code')]);
            foreach (Conflits::bloquants(array_values($uniques)) as $m) {
                Session::flash('error', $m['message']);
            }
            if ($res['ids']) {   // la première séance est déjà enregistrée
                Session::flash('warning', 'Une séance a été enregistrée, mais la seconde est refusée : corrigez-la depuis la grille.');
                redirect('responsable/emplois/' . $e['id']);
            }
            Session::withOld($_POST);
            Session::flash('error', 'Journée non enregistrée : résolvez les conflits ci-dessus.');
            redirect($retour);
        }

        foreach ($res['ids'] as $idSeance) {
            Logger::log('SEANCE_CREATION', 'seance', (int) $idSeance, ['emploi' => (int) $e['id'], 'jour' => $jour]);
        }
        Session::flash('success', count($res['ids']) > 1 ? 'Journée programmée : ' . count($res['ids']) . ' séances enregistrées.' : 'Séance programmée.');
        foreach ($uniques as $m) {
            Session::flash('warning', $m['message']);
        }
        redirect('responsable/emplois/' . $e['id']);
    }

    public function supprimer(array $p): void
    {
        $s = Planning::trouver((int) $p['id']) ?? abort(404);
        $e = $this->brouillon((int) $s['id_emploi']);
        Planning::supprimer((int) $s['id_seance']);
        Logger::log('SEANCE_SUPPRESSION', 'seance', (int) $s['id_seance'], ['emploi' => (int) $e['id']]);
        Session::flash('success', 'Séance supprimée.');
        redirect('responsable/emplois/' . $e['id']);
    }
}
