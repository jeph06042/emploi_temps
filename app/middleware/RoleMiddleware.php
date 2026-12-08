<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\Logger;

/** Contrôle d'autorisation côté serveur (principe du moindre privilège). */
final class RoleMiddleware
{
    public static function handle(string ...$rolesAutorises): void
    {
        if (!Auth::hasRole(...$rolesAutorises)) {
            Logger::log('ACCES_REFUSE', null, null, ['chemin' => request_path(), 'roles_requis' => $rolesAutorises]);
            abort(403);
        }
    }
}
