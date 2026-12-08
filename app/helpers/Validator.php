<?php
declare(strict_types=1);

namespace App\Helpers;

use DateTimeImmutable;

/**
 * Validation côté serveur pilotée par des définitions de champs.
 * Types : text, number, date, time, select, multi, checkbox.
 * Clés communes : label, required, max/min, format (email), pattern + pattern_message, options.
 * Retourne [données nettoyées, erreurs par champ].
 */
final class Validator
{
    public static function run(array $champs, array $saisie): array
    {
        $data = [];
        $err  = [];

        foreach ($champs as $nom => $def) {
            if (!empty($def['ignore'])) {
                continue;
            }
            $type  = $def['type'] ?? 'text';
            $label = $def['label'] ?? $nom;
            $brut  = $saisie[$nom] ?? null;

            if ($type === 'checkbox') {
                $data[$nom] = in_array((string) $brut, ['1', 'on', 'true'], true) ? 1 : 0;
                continue;
            }

            if ($type === 'multi') {
                $options = $def['options'] ?? [];
                $liste   = [];
                foreach (is_array($brut) ? $brut : [] as $v) {
                    if (!is_scalar($v) || !array_key_exists((string) $v, $options)) {
                        $err[$nom] = "Un choix de « $label » n'est pas valide.";
                        break;
                    }
                    $liste[] = ctype_digit((string) $v) ? (int) $v : (string) $v;
                }
                if (!isset($err[$nom]) && !empty($def['required']) && $liste === []) {
                    $err[$nom] = "Sélectionnez au moins un élément pour « $label ».";
                }
                $data[$nom] = array_values(array_unique($liste, SORT_REGULAR));
                continue;
            }

            $s = is_scalar($brut) ? trim((string) $brut) : '';
            if ($s === '') {
                if (!empty($def['required'])) {
                    $err[$nom] = "Le champ « $label » est obligatoire.";
                }
                $data[$nom] = null;
                continue;
            }

            switch ($type) {
                case 'number':
                    $n = filter_var($s, FILTER_VALIDATE_INT);
                    $min = $def['min'] ?? 0;
                    $max = $def['max'] ?? 1000000;
                    if ($n === false || $n < $min || $n > $max) {
                        $err[$nom] = "« $label » doit être un entier entre $min et $max.";
                        $data[$nom] = null;
                    } else {
                        $data[$nom] = $n;
                    }
                    break;

                case 'date':
                    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
                    if (!$d || $d->format('Y-m-d') !== $s) {
                        $err[$nom] = "« $label » n'est pas une date valide.";
                        $data[$nom] = null;
                    } else {
                        $data[$nom] = $s;
                    }
                    break;

                case 'time':
                    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $s)) {
                        $err[$nom] = "« $label » n'est pas une heure valide (HH:MM).";
                        $data[$nom] = null;
                    } else {
                        $data[$nom] = strlen($s) === 5 ? $s . ':00' : $s;
                    }
                    break;

                case 'select':
                    $options = $def['options'] ?? [];
                    if (!array_key_exists($s, $options)) {
                        $err[$nom] = "Le choix de « $label » n'est pas valide.";
                        $data[$nom] = null;
                    } else {
                        $data[$nom] = ctype_digit($s) ? (int) $s : $s;
                    }
                    break;

                default: // text
                    $max = $def['max'] ?? 255;
                    if (mb_strlen($s) > $max) {
                        $err[$nom] = "« $label » ne doit pas dépasser $max caractères.";
                    } elseif (($def['format'] ?? '') === 'email' && !filter_var($s, FILTER_VALIDATE_EMAIL)) {
                        $err[$nom] = "« $label » n'est pas une adresse e-mail valide.";
                    } elseif (isset($def['pattern']) && !preg_match($def['pattern'], $s)) {
                        $err[$nom] = $def['pattern_message'] ?? "« $label » a un format invalide.";
                    }
                    $data[$nom] = ($def['format'] ?? '') === 'email' ? mb_strtolower($s) : $s;
            }
        }
        return [$data, $err];
    }

    /** Ajoute une erreur sur $fin si $fin n'est pas strictement postérieure à $debut. */
    public static function ordre(array $data, string $debut, string $fin, array &$erreurs, string $message, bool $strict = true): void
    {
        if (isset($erreurs[$debut]) || isset($erreurs[$fin]) || empty($data[$debut]) || empty($data[$fin])) {
            return;
        }
        if ($strict ? $data[$fin] <= $data[$debut] : $data[$fin] < $data[$debut]) {
            $erreurs[$fin] = $message;
        }
    }
}
