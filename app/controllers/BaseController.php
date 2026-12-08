<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Session;

abstract class BaseController
{
    /** Rend une vue dans le layout applicatif de l'espace courant. */
    protected function view(string $view, array $data = [], string $espace = ''): void
    {
        render($view, $data + ['espace' => $espace], 'app');
    }

    protected function input(string $key): string
    {
        return trim((string) ($_POST[$key] ?? ''));
    }

    protected function user(): array
    {
        return Auth::user() ?? [];
    }

    /** Revient sur le formulaire en conservant la saisie (sauf mots de passe) et en affichant les erreurs. */
    protected function retour(string $chemin, array $erreurs, ?string $message = null): never
    {
        Session::withOld($_POST);
        Session::withErrors($erreurs);
        Session::flash('error', $message ?? 'Le formulaire contient des erreurs. Corrigez les champs signalés.');
        redirect($chemin);
    }
}
