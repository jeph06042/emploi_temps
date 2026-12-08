<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Auth;
use App\Helpers\Session;
use App\Models\Utilisateur;

/**
 * Vérifie à CHAQUE requête que la session correspond à un compte toujours actif :
 * un compte désactivé par l'administrateur est déconnecté immédiatement.
 */
final class AuthMiddleware
{
    public static function handle(): void
    {
        if (!Auth::check()) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $_SESSION['intended'] = request_path();
            }
            Session::flash('info', 'Connectez-vous pour accéder à cette page.');
            redirect('login');
        }

        $etat = Utilisateur::etatSession((int) Auth::id());
        if ($etat === null || !(int) $etat['est_actif']) {
            Auth::logout();
            Session::flash('error', 'Votre compte est désactivé. Contactez l\'administrateur.');
            redirect('login');
        }

        // Les rôles sont relus en base : retrait de rôle ou changement de profil pris en compte sans reconnexion
        Auth::setRoles(Utilisateur::rolesValides((int) Auth::id()));

        $chemin = request_path();
        if ((int) $etat['doit_changer_mdp'] === 1 && !in_array($chemin, ['/compte/mot-de-passe', '/logout'], true)) {
            Session::flash('warning', 'Pour votre sécurité, définissez un nouveau mot de passe avant de continuer.');
            redirect('compte/mot-de-passe');
        }
    }
}
