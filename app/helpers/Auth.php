<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Config;

/** État d'authentification stocké en session. */
final class Auth
{
    private const ESPACES = ['ADMIN' => 'admin', 'RESPONSABLE' => 'responsable', 'ENSEIGNANT' => 'enseignant', 'ETUDIANT' => 'etudiant', 'DIRECTEUR' => 'directeur'];
    private const PRIORITE = ['ADMIN', 'RESPONSABLE', 'ENSEIGNANT', 'ETUDIANT','DIRECTEUR'];

    public static function login(array $user, array $roles): void
    {
        Session::regenerate();      // anti fixation de session
        Csrf::rotate();
        $_SESSION['auth'] = [
            'id'    => (int) $user['id_utilisateur'],
            'pers'  => (int) $user['id_pers'],
            'login' => $user['login'],
            'nom'   => trim($user['prenom'] . ' ' . $user['nom']),
            'roles' => array_values($roles),
        ];
    }

    public static function logout(): void
    {
        Session::destroy();
        session_start();
        Session::regenerate();
    }

    public static function check(): bool
    {
        return isset($_SESSION['auth']['id']);
    }

    public static function id(): ?int
    {
        return $_SESSION['auth']['id'] ?? null;
    }

    public static function persId(): ?int
    {
        return $_SESSION['auth']['pers'] ?? null;
    }

    public static function user(): ?array
    {
        return $_SESSION['auth'] ?? null;
    }

    public static function roles(): array
    {
        return $_SESSION['auth']['roles'] ?? [];
    }

    public static function setRoles(array $roles): void
    {
        $_SESSION['auth']['roles'] = array_values($roles);
    }

    public static function hasRole(string ...$roles): bool
    {
        return (bool) array_intersect($roles, self::roles());
    }

    /** Espaces accessibles. Un RESPONSABLE (toujours enseignant) accède aussi à l'espace enseignant. */
    public static function espaces(): array
    {
        $out = [];
        foreach (self::PRIORITE as $role) {
            if (self::hasRole($role)) {
                $out[] = self::ESPACES[$role];
            }
        }
        if (self::hasRole('RESPONSABLE') && !in_array('enseignant', $out, true)) {
            $out[] = 'enseignant';
        }
        return $out;
    }

    public static function espaceParDefaut(): ?string
    {
        return self::espaces()[0] ?? null;
    }

    public static function dashboardUrl(): string
    {
        $espace = self::espaceParDefaut();
        return $espace ? "$espace/dashboard" : 'login';
    }

    public static function libelleEspace(string $espace): string
    {
        return (string) Config::get("menu.espaces.$espace.0", $espace);
    }
}
