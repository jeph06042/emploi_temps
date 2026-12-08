<?php
declare(strict_types=1);

namespace App\Helpers;

/** Durées et dates au format des emplois du temps de l'établissement (04H, 07H30, « 09 NOVEMBRE 2026 »). */
final class Duree
{
    private const MOIS = ['JANVIER', 'FÉVRIER', 'MARS', 'AVRIL', 'MAI', 'JUIN', 'JUILLET', 'AOÛT', 'SEPTEMBRE', 'OCTOBRE', 'NOVEMBRE', 'DÉCEMBRE'];

    public static function secondes(string $debut, string $fin): int
    {
        return self::versSecondes($fin) - self::versSecondes($debut);
    }

    public static function versSecondes(string $heure): int
    {
        [$h, $m, $s] = array_map('intval', explode(':', $heure . ':0:0'));
        return $h * 3600 + $m * 60 + $s;
    }

    /** 14400 => « 04H » ; 16200 => « 04H30 » */
    public static function format(int $secondes): string
    {
        $m = intdiv($secondes, 60);
        return sprintf('%02dH', intdiv($m, 60)) . ($m % 60 ? sprintf('%02d', $m % 60) : '');
    }

    /** 07:30:00 => « 07H30 » */
    public static function heure(string $t): string
    {
        return substr($t, 0, 2) . 'H' . substr($t, 3, 2);
    }

    public static function dateLongue(string $date): string
    {
        $d = new \DateTimeImmutable($date);
        return $d->format('d') . ' ' . self::MOIS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    }
}
