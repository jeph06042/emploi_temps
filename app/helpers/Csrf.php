<?php
declare(strict_types=1);

namespace App\Helpers;

/** Jeton CSRF lié à la session, comparé en temps constant. */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function rotate(): void
    {
        unset($_SESSION['_csrf']);
    }

    public static function valid(?string $token): bool
    {
        return is_string($token) && $token !== '' && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $token);
    }

    /** Vérifie le jeton d'une requête modifiante (champ _csrf ou en-tête X-CSRF-TOKEN pour le JS). */
    public static function check(): void
    {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::valid($token)) {
            Logger::log('CSRF_INVALIDE', null, null, ['chemin' => request_path()]);
            abort(419);
        }
    }
}
