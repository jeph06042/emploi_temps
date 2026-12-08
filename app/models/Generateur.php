<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Duree;
use DateTimeImmutable;

/**
 * Génération automatique d'un brouillon (algorithme glouton sous contraintes).
 * Elle n'écrase rien : elle ajoute des séances normales, que le responsable peut ensuite corriger à la main.
 *
 * Pour chaque cours restant à programmer (les plus contraints d'abord), on parcourt les jours de la période et
 * les créneaux choisis, en limitant le nombre de séances par semaine. Une séance n'est créée que si TOUTES les
 * règles de Conflits sont respectées : étudiants, enseignant titulaire, salle assez grande et libre, volume horaire.
 * Les cours de tronc commun déjà programmés dans une autre filière sont d'abord rejoints à l'identique.
 */
final class Generateur
{
    /** @return array{crees: int, incomplets: array<int, array{cours: string, raison: string}>} */
    public static function executer(array $emploi, array $jours, array $creneauxIds, int $maxParSemaine): array
    {
        set_time_limit(120);
        Conflits::viderCache();
        $rapport  = ['crees' => 0, 'incomplets' => []];
        $creneaux = array_values(array_filter(Planning::creneaux(), fn ($c) => in_array((int) $c['id_creneau'], $creneauxIds, true)));
        $salles   = Database::all('SELECT id_salle, capacite FROM salle ORDER BY capacite, libelle_salle');
        $debut    = max($emploi['date_debut'], $emploi['sem_debut']);
        $fin      = min($emploi['date_fin'], $emploi['sem_fin']);

        $cours = Planning::coursDeCible($emploi);
        $titulaires = [];
        foreach ($cours as $c) {
            $titulaires[$c['id_cours']] = array_map('intval', array_column(Database::all('SELECT id_pers FROM dispenser WHERE id_cours = ?', [$c['id_cours']]), 'id_pers'));
        }
        // Les cours les plus contraints (peu de titulaires, gros volume) sont placés en premier
        usort($cours, fn ($a, $b) => [count($titulaires[$a['id_cours']]), -$a['volume_hre']] <=> [count($titulaires[$b['id_cours']]), -$b['volume_hre']]);

        $charge = [];   // séances déjà placées par enseignant : répartit la charge entre titulaires
        foreach ($cours as $c) {
            $idCours = (int) $c['id_cours'];
            $max     = (int) $c['volume_hre'] * 3600;
            $restant = $max - Conflits::secondesProgrammees($emploi, $idCours, null);
            if ($restant <= 0) {
                continue;
            }

            // 1) rejoindre les séances communes déjà posées dans une autre filière
            foreach (self::seancesCommunes($emploi, $idCours, $debut, $fin) as $j) {
                if ($restant <= 0) {
                    break;
                }
                $cand = ['id_seance' => null, 'id_cours' => $idCours, 'id_salle' => (int) $j['id_salle'], 'date' => $j['date_seance'], 'debut' => $j['heure_debut'], 'fin' => $j['heure_fin'], 'enseignants' => $j['enseignants']];
                if (!Conflits::bloquants(Conflits::analyser($emploi, $cand))) {
                    Planning::creer((int) $emploi['id'], self::donnees($cand, $c['libelle_cours']));
                    $rapport['crees']++;
                    $restant = $max - Conflits::secondesProgrammees($emploi, $idCours, null);
                }
            }
            if ($restant <= 0) {
                continue;
            }
            if (!$titulaires[$idCours]) {
                $rapport['incomplets'][] = ['cours' => $c['code_cours'], 'raison' => 'aucun enseignant titulaire : renseignez-le dans Cours (espace administrateur)'];
                continue;
            }

            // 2) placement glouton
            $parSemaine = [];
            for ($d = new DateTimeImmutable($debut); $d->format('Y-m-d') <= $fin && $restant > 0; $d = $d->modify('+1 day')) {
                if (!in_array((int) $d->format('N'), $jours, true)) {
                    continue;
                }
                $semaine = $d->format('o-W');
                if (($parSemaine[$semaine] ?? 0) >= $maxParSemaine) {
                    continue;
                }
                foreach ($creneaux as $cr) {
                    $duree = min(Duree::secondes($cr['heure_debut'], $cr['heure_fin']), $restant);
                    if ($duree < 1800) {
                        continue;
                    }
                    $heureFin = gmdate('H:i:s', Duree::versSecondes($cr['heure_debut']) + $duree);
                    $cand = ['id_seance' => null, 'id_cours' => $idCours, 'id_salle' => 0, 'date' => $d->format('Y-m-d'), 'debut' => $cr['heure_debut'], 'fin' => $heureFin, 'enseignants' => []];

                    if (Conflits::bloquants(array_merge(Conflits::verifierCadre($emploi, $cand), Conflits::verifierGroupe($emploi, $cand)))) {
                        continue;
                    }
                    $choix = self::choisir($emploi, $cand, $titulaires[$idCours], $salles, $charge);
                    if ($choix === null) {
                        continue;
                    }
                    $cand['id_salle'] = $choix['salle'];
                    $cand['enseignants'] = [$choix['enseignant']];
                    if (Conflits::bloquants(Conflits::verifierVolume($emploi, $cand))) {
                        break 2;   // volume atteint
                    }
                    Planning::creer((int) $emploi['id'], self::donnees($cand, $c['libelle_cours']));
                    $charge[$choix['enseignant']] = ($charge[$choix['enseignant']] ?? 0) + 1;
                    $parSemaine[$semaine] = ($parSemaine[$semaine] ?? 0) + 1;
                    $rapport['crees']++;
                    $restant -= $duree;
                    break;   // une séance par jour et par cours
                }
            }
            if ($restant > 0) {
                $rapport['incomplets'][] = ['cours' => $c['code_cours'], 'raison' => Duree::format($restant) . ' non programmées (période, disponibilités, salles ou limite par semaine insuffisantes)'];
            }
        }
        return $rapport;
    }

    /** Premier couple (enseignant titulaire, salle) libre et conforme pour la séance candidate. */
    private static function choisir(array $emploi, array $cand, array $titulaires, array $salles, array $charge): ?array
    {
        usort($titulaires, fn ($a, $b) => ($charge[$a] ?? 0) <=> ($charge[$b] ?? 0));
        $effectif = Conflits::effectif($emploi, $cand['id_cours']);
        foreach ($titulaires as $t) {
            if (Conflits::bloquants(Conflits::verifierEnseignant($emploi, $cand, $t))) {
                continue;
            }
            foreach ($salles as $s) {
                if ((int) $s['capacite'] < $effectif) {
                    continue;
                }
                $essai = ['id_salle' => (int) $s['id_salle']] + $cand;
                if (!Conflits::bloquants(Conflits::verifierSalle($emploi, $essai))) {
                    return ['enseignant' => $t, 'salle' => (int) $s['id_salle']];
                }
            }
        }
        return null;
    }

    private static function seancesCommunes(array $emploi, int $idCours, string $debut, string $fin): array
    {
        $rows = Database::all(
            "SELECT DISTINCT s.date_seance, s.heure_debut, s.heure_fin, s.id_salle, MIN(s.id_seance) AS ref
             FROM seance s JOIN emploi_temps e ON e.id_emploi = s.id_emploi
             WHERE s.id_cours = ? AND e.statut <> 'ARCHIVE' AND e.id_semestre = ? AND e.id_emploi <> ?
               AND NOT (e.id_formation = ? AND e.id_filiere = ?) AND s.date_seance BETWEEN ? AND ?
               AND NOT EXISTS (SELECT 1 FROM seance x WHERE x.id_emploi = ? AND x.id_cours = s.id_cours AND x.date_seance = s.date_seance AND x.heure_debut = s.heure_debut)
             GROUP BY s.date_seance, s.heure_debut, s.heure_fin, s.id_salle ORDER BY s.date_seance, s.heure_debut",
            [$idCours, $emploi['id_semestre'], $emploi['id'], $emploi['id_formation'], $emploi['id_filiere'], $debut, $fin, $emploi['id']]
        );
        foreach ($rows as &$r) {
            $r['enseignants'] = array_map('intval', array_column(Database::all('SELECT id_pers FROM seance_enseignant WHERE id_seance = ?', [$r['ref']]), 'id_pers'));
        }
        return $rows;
    }

    private static function donnees(array $cand, string $libelle): array
    {
        return ['libelle_seance' => $libelle, 'id_cours' => $cand['id_cours'], 'id_salle' => $cand['id_salle'], 'date_seance' => $cand['date'],
                'heure_debut' => $cand['debut'], 'heure_fin' => $cand['fin'], 'type_seance' => 'CM', 'enseignants' => $cand['enseignants']];
    }
}
