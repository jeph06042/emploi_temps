<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\DbError;
use App\Helpers\Logger;
use App\Helpers\Pagination;
use App\Helpers\Password;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Compte;
use App\Models\Personne;
use PDOException;

final class UtilisateurController extends BaseController
{
    private const PAR_PAGE = 15;
    private const LOGIN_REGEX = '/^[a-z0-9._-]{3,60}$/';

    private function champLogin(): array
    {
        return ['label' => 'Identifiant de connexion', 'required' => true, 'max' => 60, 'autocomplete' => 'off',
                'pattern' => self::LOGIN_REGEX, 'pattern_message' => 'De 3 à 60 caractères : minuscules, chiffres, point, tiret ou souligné.',
                'hint' => 'L\'utilisateur peut aussi se connecter avec son adresse e-mail.'];
    }

    /** Vrai si un autre compte actif est déjà Directeur */
    private function directeurPris(array $rolesActuels = []): bool
    {
        return !in_array('DIRECTEUR', $rolesActuels, true)
            && Compte::compter(['q' => '', 'statut' => '1', 'role' => 'DIRECTEUR']) > 0;
    }

    private function erreurDirecteur(array $roles, array $rolesActuels = []): ?string
    {
        if (!in_array('DIRECTEUR', $roles, true)) {
            return null;
        }
        if (count($roles) > 1) {
            return 'Le Directeur ne peut pas cumuler d\'autre rôle.';
        }
        return $this->directeurPris($rolesActuels) ? 'Il y a déjà un Directeur actif.' : null;
    }

    public function index(): void
    {
        $f = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'statut' => in_array($_GET['statut'] ?? '', ['0', '1'], true) ? $_GET['statut'] : '',
            'role'   => array_key_exists($_GET['role'] ?? '', Compte::ROLES) ? $_GET['role'] : '',
        ];
        $page  = Pagination::page();
        $total = Compte::compter($f);
        $rows  = Compte::lister($f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));
        $moi   = (int) Auth::id();

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['roles'] = $r['roles'] ?? '';
            $r['_actions'] = [['label' => 'Rôles', 'icon' => 'fa-user-tag', 'url' => url("admin/utilisateurs/$id/modifier"), 'method' => 'get']];
            if ($id !== $moi) {
                $actif = (bool) $r['est_actif'];
                $r['_actions'][] = [
                    'label' => $actif ? 'Désactiver' : 'Activer', 'icon' => $actif ? 'fa-user-slash' : 'fa-user-check',
                    'url' => url("admin/utilisateurs/$id/statut"), 'method' => 'post', 'tone' => $actif ? 'rose' : 'green',
                    'confirm' => ($actif ? 'Désactiver' : 'Réactiver') . ' le compte « ' . $r['login'] . ' » ?',
                    'confirm_label' => $actif ? 'Désactiver' : 'Activer',
                ];
                $r['_actions'][] = [
                    'label' => 'Réinitialiser', 'icon' => 'fa-key', 'url' => url("admin/utilisateurs/$id/reinitialiser"), 'method' => 'post', 'tone' => 'gold',
                    'confirm' => 'Générer un nouveau mot de passe provisoire pour « ' . $r['login'] . ' » ? L\'ancien cessera de fonctionner.',
                    'confirm_label' => 'Réinitialiser',
                ];
            }
        }
        unset($r);

        $this->view('admin/list', [
            'iconesSeules' => true,
            'title' => 'Utilisateurs et rôles',
            'subtitle' => 'Comptes de connexion. L\'administrateur est seul habilité à les créer et à attribuer les rôles.',
            'createUrl' => url('admin/utilisateurs/nouveau'), 'createLabel' => 'Nouveau compte',
            'columns' => [['login', 'Identifiant', 'text'], ['nom', 'Nom', 'text'], ['email', 'E-mail', 'text'], ['roles', 'Rôles', 'badges'],
                          ['est_actif', 'Statut', 'statut'], ['derniere_connexion', 'Dernière connexion', 'datetime']],
            'rows' => $rows,
            'filters' => [
                'q'      => ['label' => 'Recherche', 'hint' => 'Identifiant, nom ou e-mail'],
                'statut' => ['label' => 'Statut', 'type' => 'select', 'options' => ['1' => 'Actifs', '0' => 'Désactivés']],
                'role'   => ['label' => 'Rôle', 'type' => 'select', 'options' => Compte::ROLES],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucun compte ne correspond à ces critères.',
        ], 'admin');
    }

    public function nouveau(): void
    {
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Nouveau compte',
            'intro' => 'Un mot de passe provisoire est généré et affiché une seule fois. Le premier accès impose son changement.',
            'action' => url('admin/utilisateurs'), 'fields' => $this->champsCreation(),
            'values' => $old, 'errors' => $err, 'cancel' => url('admin/utilisateurs'), 'submit' => 'Créer le compte',
            'directeurPris' => $this->directeurPris(),
        ], 'admin');
    }

    private function champsCreation(): array
    {
        return [
            'id_pers' => ['label' => 'Personne', 'type' => 'select', 'required' => true, 'full' => true,
                          'options' => [0 => '— Nouvelle personne (compte administratif) —'] + Compte::personnesSansCompte(),
                          'hint' => 'Seules les personnes sans compte sont listées. Créez d\'abord un enseignant ou un étudiant depuis leurs menus.'],
            'nom'     => ['label' => 'Nom', 'required' => true, 'max' => 80, 'depends' => ['id_pers', '0']],
            'prenom'  => ['label' => 'Prénom', 'required' => true, 'max' => 80, 'depends' => ['id_pers', '0']],
            'email'   => ['label' => 'Adresse e-mail', 'required' => true, 'max' => 150, 'format' => 'email', 'depends' => ['id_pers', '0'], 'full' => true],
            'login'   => $this->champLogin() + ['section' => 'Accès'],
            'roles'   => ['label' => 'Rôles', 'type' => 'multi', 'required' => true, 'options' => Compte::ROLES,
                          'hint' => 'Responsable et Enseignant exigent un profil enseignant ; Étudiant exige un profil étudiant.'],
        ];
    }

    public function store(): void
    {
        $nouvelle = ($_POST['id_pers'] ?? '') === '0';
        $champs   = $this->champsCreation();
        if (!$nouvelle) {
            foreach (['nom', 'prenom', 'email'] as $k) {
                $champs[$k]['ignore'] = true;
            }
        }
        [$d, $err] = Validator::run($champs, $_POST);

        if (!isset($err['login']) && Compte::loginExiste((string) $d['login'])) {
            $err['login'] = 'Cet identifiant est déjà utilisé.';
        }
        if ($nouvelle && !isset($err['email']) && Personne::emailExiste((string) $d['email'])) {
            $err['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (!$err) {
            if ($m = $this->erreurDirecteur($d['roles'])) {
                $err['roles'] = $m;
            } elseif ($nouvelle && array_diff($d['roles'], ['ADMIN', 'DIRECTEUR'])) {
                $err['roles'] = 'Une personne sans profil ne peut être qu\'Administrateur ou Directeur.';
            } elseif (!$nouvelle && ($m = Compte::erreurRoles((int) $d['id_pers'], $d['roles']))) {
                $err['roles'] = $m;
            }
        }
        if ($err) {
            $this->retour('admin/utilisateurs/nouveau', $err);
        }

        $mdp = Password::temporaire();
        try {
            [$idPers, $id] = \App\Config\Database::transaction(function () use ($nouvelle, $d, $mdp): array {
                $idPers = $nouvelle ? Personne::creerSimple($d['nom'], $d['prenom'], $d['email']) : (int) $d['id_pers'];
                return [$idPers, Compte::creer($idPers, $d['login'], password_hash($mdp, PASSWORD_DEFAULT), $d['roles'])];
            });
        } catch (PDOException $e) {
            $this->retour('admin/utilisateurs/nouveau', [], DbError::message($e, 'ce compte'));
        }

        Logger::log('COMPTE_CREATION', 'utilisateur', $id, ['login' => $d['login'], 'roles' => $d['roles'], 'id_pers' => $idPers]);
        Password::afficherUneFois(Personne::libelle($idPers), $d['login'], $mdp);
        Session::flash('success', 'Compte créé.');
        redirect('admin/utilisateurs');
    }

    public function modifier(array $p): void
    {
        $c = Compte::trouver((int) $p['id']) ?? abort(404);
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Modifier les rôles',
            'intro' => $c['prenom'] . ' ' . $c['nom'] . ' · ' . $c['email'],
            'action' => url('admin/utilisateurs/' . $c['id']),
            'fields' => ['roles' => $this->champsCreation()['roles']],
            'values' => $old ?: ['login' => $c['login'], 'roles' => $c['roles']], 'errors' => $err,
            'cancel' => url('admin/utilisateurs'), 'submit' => 'Enregistrer les modifications',
            'directeurPris' => $this->directeurPris($c['roles']),
        ], 'admin');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        $c  = Compte::trouver($id) ?? abort(404);
        $chemin = "admin/utilisateurs/$id/modifier";
        [$d, $err] = Validator::run(['roles' => $this->champsCreation()['roles']], $_POST);
        $d['login'] = $c['login']; // l'identifiant n'est plus modifiable ici

        if (!$err) {
            $retireAdmin = in_array('ADMIN', $c['roles'], true) && !in_array('ADMIN', $d['roles'], true);
            if ($m = Compte::erreurRoles((int) $c['id_pers'], $d['roles'])) {
                $err['roles'] = $m;
            } elseif ($retireAdmin && $id === Auth::id()) {
                $err['roles'] = 'Vous ne pouvez pas retirer votre propre rôle administrateur.';
            } elseif ($retireAdmin && $c['est_actif'] && Compte::adminsActifs($id) === 0) {
                $err['roles'] = 'Ce compte est le dernier administrateur actif : le rôle ne peut pas être retiré.';
            }
        }
        if (!isset($err['roles']) && ($m = $this->erreurDirecteur($d['roles'], $c['roles']))) {
            $err['roles'] = $m;
        }
        if ($err) {
            $this->retour($chemin, $err);
        }

        try {
            Compte::modifier($id, $d['login'], $d['roles']);
        } catch (PDOException $e) {
            $this->retour($chemin, [], DbError::message($e, 'ce compte'));
        }
        Logger::log('COMPTE_MODIFICATION', 'utilisateur', $id, ['avant' => ['login' => $c['login'], 'roles' => $c['roles']], 'apres' => ['login' => $d['login'], 'roles' => $d['roles']]]);
        Session::flash('success', 'Compte modifié.');
        redirect('admin/utilisateurs');
    }

    public function statut(array $p): void
    {
        $id = (int) $p['id'];
        $c  = Compte::trouver($id) ?? abort(404);
        if ($id === Auth::id()) {
            Session::flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            redirect('admin/utilisateurs');
        }
        $desactiver = (bool) $c['est_actif'];
        if ($desactiver && in_array('ADMIN', $c['roles'], true) && Compte::adminsActifs($id) === 0) {
            Session::flash('error', 'Impossible : ce compte est le dernier administrateur actif.');
            redirect('admin/utilisateurs');
        }
        if (!$desactiver && in_array('DIRECTEUR', $c['roles'], true) && $this->directeurPris()) {
            Session::flash('error', 'Impossible : il y a déjà un Directeur actif.');
            redirect('admin/utilisateurs');
        }
        Compte::definirStatut($id, !$desactiver);
        Logger::log($desactiver ? 'COMPTE_DESACTIVATION' : 'COMPTE_ACTIVATION', 'utilisateur', $id, ['login' => $c['login']]);
        Session::flash('success', 'Compte « ' . $c['login'] . ' » ' . ($desactiver ? 'désactivé' : 'activé') . '.');
        redirect('admin/utilisateurs');
    }

    public function reinitialiser(array $p): void
    {
        $id = (int) $p['id'];
        $c  = Compte::trouver($id) ?? abort(404);
        if ($id === Auth::id()) {
            Session::flash('error', 'Pour votre propre compte, utilisez « Changer le mot de passe ».');
            redirect('admin/utilisateurs');
        }
        $mdp = Password::temporaire();
        Compte::reinitialiserMotDePasse($id, password_hash($mdp, PASSWORD_DEFAULT));
        Logger::log('COMPTE_MDP_REINITIALISE', 'utilisateur', $id, ['login' => $c['login']]);
        Password::afficherUneFois($c['prenom'] . ' ' . $c['nom'], $c['login'], $mdp);
        Session::flash('success', 'Mot de passe réinitialisé.');
        redirect('admin/utilisateurs');
    }
}
