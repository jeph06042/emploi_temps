<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use App\Helpers\Duree;
use DateTimeImmutable;

/**
 * Volumes horaires des cours.
 *
 * Une séance de l'emploi du temps est HEBDOMADAIRE : elle se répète chaque semaine sur toute la période de l'emploi.
 * Les heures d'un cours = durée de la séance × nombre de fois où ce jour tombe dans la période.
 *   - épuisé   : heures des périodes déjà PUBLIÉES (déduites dès la publication) ;
 *   - effectué : part de ces heures dont la date est déjà passée ;
 *   - restant  : volume du cours − épuisé − heures du brouillon en cours.
 * Chaque filière a son propre compteur, y compris pour les cours de tronc commun.
 */
final class VolumeCours
{
    /** Nombre de fois où le jour (0 = lundi … 6 = dimanche) tombe entre deux dates incluses. */
    public static function occurrences(int $jour, string $debut, string $fin): int
    {
        $d = new DateTimeImmutable($debut);
        $f = new DateTimeImmutable($fin);
        if ($f < $d) {
            return 0;
        }
        $nbJours = (int) $d->diff($f)->days + 1;
        $n = intdiv($nbJours, 7);
        $w0 = (int) $d->format('N') - 1;
        for ($i = 0, $reste = $nbJours % 7; $i < $reste; $i++) {
            if (($w0 + $i) % 7 === $jour) {
                $n++;
            }
        }
        return $n;
    }

    /** Heures (en secondes) d'une séance hebdomadaire sur une période. */
    public static function secondesPeriode(int $jour, string $hDebut, string $hFin, string $debut, string $fin): int
    {
        return Duree::secondes($hDebut, $hFin) * self::occurrences($jour, $debut, $fin);
    }

    /**
     * Séances comptées pour un cours, vues depuis un emploi du temps.
     * Sont comptés uniquement cet emploi et les périodes
     * déjà publiées de la même cible qui ne chevauchent pas cet emploi (les versions qu'il remplace sont ignorées).
     * @return array<string, array{sec:int, effectue:int, courant:bool}>
     */
    public static function sequences(array $emploi, int $idCours, ?int $sauf = null): array
    {
        $rows = Database::all(
            "SELECT WEEKDAY(s.date_seance) AS jour, s.heure_debut, s.heure_fin, e.id_emploi, e.date_debut, e.date_fin
             FROM seance s JOIN emploi_temps e ON e.id_emploi = s.id_emploi
             WHERE s.id_cours = ? AND e.id_semestre = ? AND e.statut <> 'ARCHIVE' AND s.id_seance <> ?
               AND e.id_formation = ? AND e.id_filiere = ?
               AND (e.id_emploi = ?
                    OR (e.statut = 'PUBLIE' AND (e.date_fin < ? OR e.date_debut > ?)))",
            [$idCours, $emploi['id_semestre'], $sauf ?? 0, $emploi['id_formation'], $emploi['id_filiere'], $emploi['id'], $emploi['date_debut'], $emploi['date_fin']]
        );
        $aujourdhui = date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $jour = (int) $r['jour'];
            $cle = $jour . '|' . $r['heure_debut'] . '|' . $r['heure_fin'] . '|' . $r['date_debut'] . '|' . $r['date_fin'];
            $duree = Duree::secondes($r['heure_debut'], $r['heure_fin']);
            $out[$cle] = [
                'sec'      => $duree * self::occurrences($jour, $r['date_debut'], $r['date_fin']),
                'effectue' => $duree * self::occurrences($jour, $r['date_debut'], min($r['date_fin'], $aujourdhui)),
                'courant'  => (int) $r['id_emploi'] === (int) $emploi['id'],
            ];
        }
        return $out;
    }

    /** Tableau des volumes pour l'éditeur d'un emploi du temps (une ligne par cours de la cible). */
    public static function pourEmploi(array $emploi): array
    {
        $cours = Database::all(
            'SELECT c.id_cours, c.code_cours, c.libelle_cours, c.volume_hre
             FROM cours c JOIN cours_filiere cf ON cf.id_cours = c.id_cours
             WHERE c.id_formation = ? AND c.numero_semestre = ? AND cf.id_filiere = ? ORDER BY c.code_cours',
            [$emploi['id_formation'], $emploi['numero'], $emploi['id_filiere']]
        );
        $out = [];
        foreach ($cours as $c) {
            $epuise = $periode = $effectue = 0;
            foreach (self::sequences($emploi, (int) $c['id_cours']) as $s) {
                if ($s['courant']) {
                    $periode += $s['sec'];
                } else {
                    $epuise += $s['sec'];
                    $effectue += $s['effectue'];
                }
            }
            $volume = (int) $c['volume_hre'] * 3600;
            $out[] = ['code' => $c['code_cours'], 'libelle' => $c['libelle_cours'], 'volume' => $volume,
                      'epuise' => $epuise, 'effectue' => $effectue, 'periode' => $periode,
                      'restant' => $volume - $epuise - $periode];
        }
        return $out;
    }

    /** Tableau global pour le dashboard : seules les périodes PUBLIÉES sont déduites. */
    public static function global(): array
    {
        $cours = Database::all('SELECT id_cours, code_cours, libelle_cours, volume_hre, numero_semestre FROM cours ORDER BY numero_semestre, code_cours');
        $rows = Database::all(
            "SELECT s.id_cours, WEEKDAY(s.date_seance) AS jour, s.heure_debut, s.heure_fin, e.date_debut, e.date_fin, e.id_filiere
             FROM seance s JOIN emploi_temps e ON e.id_emploi = s.id_emploi WHERE e.statut = 'PUBLIE'"
        );
        $aujourdhui = date('Y-m-d');
        $par = [];
        foreach ($rows as $r) {
            $jour = (int) $r['jour'];
            $cle = $jour . '|' . $r['heure_debut'] . '|' . $r['heure_fin'] . '|' . $r['date_debut'] . '|' . $r['date_fin'];
            $duree = Duree::secondes($r['heure_debut'], $r['heure_fin']);
            $par[(int) $r['id_cours']][(int) $r['id_filiere']][$cle] = [
                $duree * self::occurrences($jour, $r['date_debut'], $r['date_fin']),
                $duree * self::occurrences($jour, $r['date_debut'], min($r['date_fin'], $aujourdhui)),
            ];
        }
        // Une ligne par cours ET par filière : un cours commun garde un compteur pour chacune.
        $filieres = [];
        foreach (Database::all(
            'SELECT cf.id_cours, fi.id_filiere, fi.libelle_filiere
             FROM cours_filiere cf JOIN filiere fi ON fi.id_filiere = cf.id_filiere ORDER BY fi.id_filiere'
        ) as $l) {
            $filieres[(int) $l['id_cours']][(int) $l['id_filiere']] = strtr($l['libelle_filiere'], ['Génie Logiciel' => 'GLO', 'Génie Réseaux et Télécommunications' => 'GRT']);
        }
        $out = [];
        foreach ($cours as $c) {
            $volume = (int) $c['volume_hre'] * 3600;
            foreach ($filieres[(int) $c['id_cours']] ?? [0 => '—'] as $idFiliere => $filiere) {
                $seances = $par[(int) $c['id_cours']][$idFiliere] ?? [];
                $epuise = array_sum(array_column($seances, 0));
                $out[] = ['code' => $c['code_cours'], 'libelle' => $c['libelle_cours'], 'filiere' => $filiere, 'semestre' => (int) $c['numero_semestre'],
                          'volume' => $volume, 'epuise' => $epuise, 'effectue' => array_sum(array_column($seances, 1)), 'restant' => max(0, $volume - $epuise)];
            }
        }
        return $out;
    }
}
