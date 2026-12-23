<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Auth;
use App\Helpers\Logger;
use App\Helpers\Session;
use App\Models\Personne;
use App\Models\Utilisateur;

/** Profil personnel : consultation, puis modification après saisie du mot de passe. */
final class ProfilController extends BaseController
{
    private const DUREE = 300; // secondes de déverrouillage

    /** La colonne adresse n'est affichée que si elle existe dans la table personne. */
    private function aAdresse(): bool
    {
        return (bool) Database::row("SHOW COLUMNS FROM personne LIKE 'adresse'");
    }

    private function personne(): array
    {
        $plus = $this->aAdresse() ? ', adresse' : '';
        return Database::row("SELECT matricule, nom, prenom, phone, email$plus FROM personne WHERE id_pers = ?", [(int) Auth::persId()]) ?: abort(404);
    }

    private function deverrouille(): bool
    {
        $p = $_SESSION['profil_ok'] ?? null;
        return $p && $p['id'] === Auth::id() && time() - $p['a'] < self::DUREE;
    }

    public function index(): void
    {
        $mode = ($_GET['modifier'] ?? '') === '1' ? ($this->deverrouille() ? 'edition' : 'mdp') : 'lecture';
        $this->view('profil/index', [
            'title' => 'Mon profil', 'mode' => $mode, 'p' => $this->personne(), 'aAdresse' => $this->aAdresse(),
        ], Auth::espaceParDefaut() ?? 'etudiant');
    }

    public function deverrouiller(): void
    {
        $hash = Utilisateur::hashActuel((int) Auth::id());
        if ($hash !== null && password_verify((string) ($_POST['mot_de_passe'] ?? ''), $hash)) {
            unset($_SESSION['profil_echecs']);
            $_SESSION['profil_ok'] = ['id' => Auth::id(), 'a' => time()];
            redirect('compte/profil?modifier=1');
        }
        $n = ($_SESSION['profil_echecs'] ?? 0) + 1;
        $_SESSION['profil_echecs'] = $n;
        Logger::log('PROFIL_MDP_ECHEC', 'utilisateur', (int) Auth::id());
        if ($n >= 5) {
            Auth::logout();
            Session::flash('error', 'Trop de tentatives : reconnectez-vous.');
            redirect('login');
        }
        Session::flash('error', 'Mot de passe incorrect.');
        redirect('compte/profil?modifier=1');
    }

    public function update(): void
    {
        if (!$this->deverrouille()) {
            redirect('compte/profil?modifier=1');
        }
        $avant = $this->personne();
        $d = ['email' => trim((string) ($_POST['email'] ?? '')), 'phone' => trim((string) ($_POST['phone'] ?? ''))];
        if ($this->aAdresse()) {
            $d['adresse'] = trim((string) ($_POST['adresse'] ?? ''));
        }

        $erreur = null;
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) {
            $erreur = 'Adresse e-mail invalide.';
        } elseif (Personne::emailExiste($d['email'], (int) Auth::persId())) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        } elseif ($d['phone'] !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $d['phone'])) {
            $erreur = 'Numéro de téléphone invalide.';
        } elseif (mb_strlen($d['adresse'] ?? '') > 200) {
            $erreur = 'Adresse trop longue (200 caractères maximum).';
        }
        if ($erreur) {
            Session::flash('error', $erreur);
            redirect('compte/profil?modifier=1');
        }

        // Seuls ces champs sont modifiables : jamais le nom ni le prénom
        $colonnes = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($d)));
        Database::exec("UPDATE personne SET $colonnes WHERE id_pers = ?", [...array_values($d), (int) Auth::persId()]);
        Logger::log('PROFIL_MODIFICATION', 'utilisateur', (int) Auth::id(), ['avant' => array_intersect_key($avant, $d), 'apres' => $d]);
        unset($_SESSION['profil_ok']);
        Session::flash('success', 'Profil mis à jour.');
        redirect('compte/profil');
    }
}
