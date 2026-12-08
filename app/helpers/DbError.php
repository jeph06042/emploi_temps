<?php
declare(strict_types=1);

namespace App\Helpers;

use PDOException;

/** Traduit une erreur SQL en message compréhensible, sans exposer la structure de la base. */
final class DbError
{
    public static function message(PDOException $e, string $contexte = 'cet enregistrement'): string
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        $msg  = (string) ($e->errorInfo[2] ?? $e->getMessage());
        error_log('Erreur SQL : ' . $e->getMessage());

        return match (true) {
            $code === 1062                      => "Une valeur unique est déjà utilisée par un autre enregistrement ($contexte).",
            $code === 1451                      => "Suppression impossible : $contexte est encore utilisé ailleurs dans l'application.",
            $code === 1452                      => 'Une des références choisies n\'existe pas.',
            $code === 4025 || $code === 3819    => 'Une valeur ne respecte pas les contraintes attendues (dates, horaires ou quantités).',
            $code === 1644                      => $msg,   // message métier levé par un trigger (voir schema.sql)
            default                             => 'Une erreur est survenue lors de l\'enregistrement. L\'incident a été journalisé.',
        };
    }
}
