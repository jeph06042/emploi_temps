<?php
declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;

/**
 * Construit la grille (jours en colonnes, créneaux en lignes).
 * L'emploi du temps est défini par semestre : une seule grille, rangée par jour de la semaine.
 */
final class Grille
{
    public const JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public static function lundi(string $date): DateTimeImmutable
    {
        $d = new DateTimeImmutable($date);
        return $d->modify('-' . ((int) $d->format('N') - 1) . ' days');
    }

    /** Lundis de chaque semaine touchée par la période. */
    public static function semaines(string $debut, string $fin): array
    {
        $out = [];
        for ($l = self::lundi($debut); $l->format('Y-m-d') <= $fin; $l = $l->modify('+7 days')) {
            $out[] = $l;
        }
        return $out;
    }

    /**
     * @param array $seances  toutes les séances de l'emploi (Planning::seances)
     * @param array $creneaux créneaux types [heure_debut, heure_fin] toujours affichés
     * @param DateTimeImmutable $lundi lundi de la première semaine (sert aux liens « ajouter » du jour)
     */
    public static function construire(array $seances, array $creneaux, DateTimeImmutable $lundi): array
    {
        $jourDe = fn (array $s): int => (int) (new DateTimeImmutable($s['date_seance']))->format('N');
        $nbJours = array_filter($seances, fn ($s) => $jourDe($s) === 7) ? 7 : 6;

        $jours = [];
        for ($i = 0; $i < $nbJours; $i++) {
            $jours[] = ['nom' => self::JOURS[$i], 'date' => $lundi->modify("+$i days")];
        }

        $plages = [];
        foreach ($creneaux as $c) {
            $plages[substr($c['heure_debut'], 0, 5) . '-' . substr($c['heure_fin'], 0, 5)] = [$c['heure_debut'], $c['heure_fin']];
        }
        foreach ($seances as $s) {
            $plages[substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5)] ??= [$s['heure_debut'], $s['heure_fin']];
        }
        uasort($plages, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $lignes = [];
        $finPrecedente = null;
        foreach ($plages as $cle => [$debut, $fin]) {
            if ($finPrecedente !== null && Duree::secondes($finPrecedente, $debut) >= 900) {
                $lignes[] = ['pause' => true];
            }
            $cellules = array_fill(0, $nbJours, []);
            foreach ($seances as $s) {
                if (substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5) === $cle) {
                    $cellules[$jourDe($s) - 1][] = $s;
                }
            }
            $lignes[] = ['pause' => false, 'debut' => $debut, 'fin' => $fin, 'cellules' => $cellules];
            $finPrecedente = $fin;
        }
        return ['jours' => $jours, 'lignes' => $lignes, 'nb_seances' => count($seances)];
    }
}
