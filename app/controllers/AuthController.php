<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Config;
use App\Helpers\Auth;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\Utilisateur;

final class AuthController extends BaseController
{
    // Hash factice : sert à égaliser le temps de réponse quand l'identifiant n'existe pas (anti-énumération)
    private const HASH_FACTICE = '$2y$12$hpBGnshKNlNNHIVX2Y/kpOLpEaOJJoFFSPhBNVMIkbixPmZ/kIow2';

    public function home(): void
    {
        redirect(Auth::check() ? Auth::dashboardUrl() : 'login');
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect(Auth::dashboardUrl());
        }
        render('auth/login', ['title' => 'Connexion'], 'guest');
        Session::clearOld();
    }

    public function login(): void
    {
        $identifiant = $this->input('identifiant');
        $motDePasse  = (string) ($_POST['mot_de_passe'] ?? '');
        $max         = (int) Config::get('app.security.max_login_attempts');
        $minutes     = (int) Config::get('app.security.lockout_minutes');

        if ($identifiant === '' || $motDePasse === '' || mb_strlen($identifiant) > 150 || strlen($motDePasse) > 200) {
            $this->echec($identifiant, 'Renseignez votre identifiant et votre mot de passe.');
        }

        $user = Utilisateur::trouverParIdentifiant($identifiant);

        if ($user === null) {
            password_verify($motDePasse, self::HASH_FACTICE);
            Logger::log('LOGIN_ECHEC', 'utilisateur', null, ['identifiant' => mb_substr($identifiant, 0, 100), 'motif' => 'inconnu']);
            $this->echec($identifiant, 'Identifiant ou mot de passe incorrect.');
        }

        if ((int) $user['est_verrouille'] === 1) {
            Logger::log('LOGIN_VERROUILLE', 'utilisateur', (int) $user['id_utilisateur'], [], (int) $user['id_utilisateur']);
            $this->echec($identifiant, "Trop de tentatives. Réessayez dans quelques minutes.");
        }

        if (!password_verify($motDePasse, $user['mot_de_passe_hash'])) {
            Utilisateur::enregistrerEchec((int) $user['id_utilisateur'], $max, $minutes);
            Logger::log('LOGIN_ECHEC', 'utilisateur', (int) $user['id_utilisateur'], ['motif' => 'mot_de_passe'], (int) $user['id_utilisateur']);
            $this->echec($identifiant, 'Identifiant ou mot de passe incorrect.');
        }

        // Mot de passe correct : on peut maintenant informer d'un compte désactivé
        if (!(int) $user['est_actif']) {
            Logger::log('LOGIN_REFUSE_INACTIF', 'utilisateur', (int) $user['id_utilisateur'], [], (int) $user['id_utilisateur']);
            $this->echec($identifiant, 'Votre compte est désactivé. Contactez l\'administrateur.');
        }

        $roles = Utilisateur::rolesValides((int) $user['id_utilisateur']);
        if ($roles === []) {
            Logger::log('LOGIN_REFUSE_SANS_ROLE', 'utilisateur', (int) $user['id_utilisateur'], [], (int) $user['id_utilisateur']);
            $this->echec($identifiant, 'Aucun rôle valide n\'est associé à ce compte. Contactez l\'administrateur.');
        }

        if (password_needs_rehash($user['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
            Utilisateur::mettreAJourHash((int) $user['id_utilisateur'], password_hash($motDePasse, PASSWORD_DEFAULT));
        }

        $intended = $_SESSION['intended'] ?? null;
        Auth::login($user, $roles);
        Utilisateur::enregistrerSucces((int) $user['id_utilisateur']);
        Logger::log('LOGIN_SUCCES', 'utilisateur', (int) $user['id_utilisateur'], ['roles' => $roles]);
        Session::clearOld();
        unset($_SESSION['intended']);

        // Redirection vers la page demandée uniquement si c'est un chemin interne sans ambiguïté
        if (is_string($intended) && preg_match('#^/[a-z0-9/_-]*$#i', $intended) && $intended !== '/login') {
            redirect(ltrim($intended, '/'));
        }
        redirect(Auth::dashboardUrl());
    }

    public function logout(): void
    {
        Logger::log('LOGOUT', 'utilisateur', Auth::id());
        Auth::logout();
        Session::flash('success', 'Vous êtes déconnecté.');
        redirect('login');
    }

    public function showChangePassword(): void
    {
        $espace = Auth::espaceParDefaut() ?? 'etudiant';
        $this->view('auth/change_password', ['title' => 'Changer le mot de passe'], $espace);
        Session::clearOld();
    }

    public function changePassword(): void
    {
        $id        = (int) Auth::id();
        $actuel    = (string) ($_POST['actuel'] ?? '');
        $nouveau   = (string) ($_POST['nouveau'] ?? '');
        $confirm   = (string) ($_POST['confirmation'] ?? '');
        $min       = (int) Config::get('app.security.password_min_length');
        $erreurs   = [];

        $hash = Utilisateur::hashActuel($id);
        if ($hash === null || !password_verify($actuel, $hash)) {
            $erreurs[] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($nouveau) < $min) {
            $erreurs[] = "Le nouveau mot de passe doit contenir au moins $min caractères.";
        }
        if (!preg_match('/[a-z]/', $nouveau) || !preg_match('/[A-Z]/', $nouveau) || !preg_match('/\d/', $nouveau)) {
            $erreurs[] = 'Il doit contenir une minuscule, une majuscule et un chiffre.';
        }
        if ($nouveau !== $confirm) {
            $erreurs[] = 'La confirmation ne correspond pas.';
        }
        if ($actuel !== '' && $actuel === $nouveau) {
            $erreurs[] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
        }

        if ($erreurs) {
            Logger::log('MDP_CHANGEMENT_ECHEC', 'utilisateur', $id);
            foreach ($erreurs as $msg) {
                Session::flash('error', $msg);
            }
            redirect('compte/mot-de-passe');
        }

        Utilisateur::changerMotDePasse($id, password_hash($nouveau, PASSWORD_DEFAULT));
        Session::regenerate();
        Logger::log('MDP_CHANGEMENT', 'utilisateur', $id);
        Session::flash('success', 'Mot de passe modifié avec succès.');
        redirect(Auth::dashboardUrl());
    }

    private function echec(string $identifiant, string $message): never
    {
        Session::withOld(['identifiant' => mb_substr($identifiant, 0, 150)]);
        Session::flash('error', $message);
        redirect('login');
    }
}
