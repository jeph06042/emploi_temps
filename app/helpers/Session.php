<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Config;

/** Sessions durcies : cookie HttpOnly/SameSite, mode strict, expiration par inactivité, liaison au navigateur. */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $cfg   = (array) Config::get('app.session');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        session_name($cfg['name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => base_url() ?: '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $fingerprint = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $now         = time();

        $expired = isset($_SESSION['_last']) && ($now - (int) $_SESSION['_last']) > (int) $cfg['idle_timeout'];
        $hijack  = isset($_SESSION['_fp']) && !hash_equals($_SESSION['_fp'], $fingerprint);
        if ($expired || $hijack) {
            self::destroy();
            session_start();
            if ($expired) {
                self::flash('warning', 'Votre session a expiré. Veuillez vous reconnecter.');
            }
        }
        $_SESSION['_last'] = $now;
        $_SESSION['_fp']   = $fingerprint;
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Détruit la session puis en rouvre une vierge (pour pouvoir afficher un message flash). */
    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        $flash = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flash;
    }

    public static function withOld(array $input, array $except = ['password', 'mot_de_passe', 'nouveau', 'confirmation', 'actuel', '_csrf']): void
    {
        $_SESSION['_old'] = array_diff_key($input, array_flip($except));
    }

    public static function withErrors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }

    /** Retourne [anciennes valeurs, erreurs] puis les efface : ils ne servent qu'une fois. */
    public static function pullFormState(): array
    {
        $state = [$_SESSION['_old'] ?? [], $_SESSION['_errors'] ?? []];
        unset($_SESSION['_old'], $_SESSION['_errors']);
        return $state;
    }

    public static function clearOld(): void
    {
        unset($_SESSION['_old']);
    }
}
