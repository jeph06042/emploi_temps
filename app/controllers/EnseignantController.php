<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\DbError;
use App\Helpers\Logger;
use App\Helpers\Pagination;
use App\Helpers\Password;
use App\Helpers\Session;
use App\Helpers\Validator;
use App\Models\Compte;
use App\Models\Personne;
use PDOException;

final class EnseignantController extends BaseController
{
    private const PAR_PAGE = 15;

    /** Champs communs ; la section « compte » dépend de l'existence d'un compte pour cette personne. */
    private function champs(?array $compte): array
    {
        $c = [
            'nom'        => ['label' => 'Nom', 'required' => true, 'max' => 80],
            'prenom'     => ['label' => 'Prénom', 'required' => true, 'max' => 80],
            'email'      => ['label' => 'Adresse e-mail', 'required' => true, 'max' => 150, 'format' => 'email'],
            'phone'      => ['label' => 'Téléphone', 'max' => 25],
            'matricule'  => ['label' => 'Matricule', 'max' => 30, 'hint' => 'Facultatif, unique.'],
            'specialite' => ['label' => 'Spécialité', 'max' => 120, 'section' => 'Profil enseignant'],
            'grade'      => ['label' => 'Grade', 'max' => 60, 'hint' => 'Ex. Dr, Pr, Chargé de cours.'],
        ];
        if ($compte === null) {
            $c['creer_compte'] = ['label' => 'Créer un compte de connexion', 'type' => 'checkbox', 'section' => 'Compte d\'accès',
                                  'hint' => 'Génère un mot de passe provisoire affiché une seule fois.', 'full' => true];
            $c['login']        = ['label' => 'Identifiant', 'max' => 60, 'depends' => 'creer_compte', 'autocomplete' => 'off',
                                  'pattern' => '/^[a-z0-9._-]{3,60}$/', 'pattern_message' => 'De 3 à 60 caractères : minuscules, chiffres, point, tiret ou souligné.',
                                  'hint' => 'Laissé vide : déduit de l\'adresse e-mail.'];
            $c['responsable'] = ['label' => 'Responsable pédagogique', 'type' => 'checkbox', 'depends' => 'creer_compte',
                                 'hint' => 'Ajoute le rôle de planification académique.'];
        } else {
            $c['responsable'] = ['label' => 'Responsable pédagogique', 'type' => 'checkbox', 'section' => 'Compte d\'accès', 'full' => true,
                                 'hint' => 'Compte « ' . $compte['login'] . ' ». Le rôle ajoute l\'accès à la planification.'];
        }
        return $c;
    }

    public function index(): void
    {
        $f     = ['q' => trim((string) ($_GET['q'] ?? ''))];
        $page  = Pagination::page();
        $total = Personne::compter('enseignant', $f);
        $rows  = Personne::lister('enseignant', $f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['roles'] = $r['roles'] ?? '';
            $r['est_actif'] = $r['login'] === null ? null : $r['est_actif'];
            $r['_actions'] = [
                ['label' => 'Modifier', 'icon' => 'fa-pen', 'url' => url("admin/enseignants/$id/modifier"), 'method' => 'get'],
                ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("admin/enseignants/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                 'confirm' => 'Supprimer l\'enseignant « ' . $r['nom'] . ' » ? Un enseignant qui a un compte ne peut pas être supprimé.', 'confirm_label' => 'Supprimer'],
            ];
        }
        unset($r);

        $this->view('admin/list', [
            'iconesSeules' => true,
            'title' => 'Enseignants', 'subtitle' => 'Profils enseignants, comptes associés et responsables pédagogiques.',
            'exportUrl' => url('admin/enseignants/export-pdf') . '?' . http_build_query(array_filter($f)),
            'createUrl' => url('admin/enseignants/nouveau'), 'createLabel' => 'Nouvel enseignant',
            'columns' => [['nom', 'Nom', 'text'], ['email', 'E-mail', 'text'], ['specialite', 'Spécialité', 'text'], ['grade', 'Grade', 'text'],
                          ['login', 'Compte', 'text'], ['roles', 'Rôles', 'badges']],
            'rows' => $rows, 'filters' => ['q' => ['label' => 'Recherche', 'hint' => 'Nom, e-mail ou matricule']],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucun enseignant ne correspond à ces critères.',
        ], 'admin');
    }

    public function nouveau(): void
    {
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Nouvel enseignant', 'action' => url('admin/enseignants'), 'fields' => $this->champs(null),
            'values' => $old, 'errors' => $err, 'cancel' => url('admin/enseignants'), 'submit' => 'Enregistrer',
        ], 'admin');
    }

    public function modifier(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Personne::trouver('enseignant', $id) ?? abort(404);
        $compte = Compte::compteDePersonne($id);
        $rec['responsable'] = $compte && in_array('RESPONSABLE', $compte['roles'], true) ? 1 : 0;
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Modifier l\'enseignant', 'action' => url("admin/enseignants/$id"), 'fields' => $this->champs($compte),
            'values' => $old ?: $rec, 'errors' => $err, 'cancel' => url('admin/enseignants'), 'submit' => 'Enregistrer les modifications',
        ], 'admin');
    }

    /** Valide la saisie et contrôle l'unicité ; renvoie [données, erreurs]. */
    private function valider(?array $compte, ?int $id): array
    {
        $creer = $compte === null && !empty($_POST['creer_compte']);
        if ($creer && trim((string) ($_POST['login'] ?? '')) === '') {
            $_POST['login'] = self::deduireLogin((string) ($_POST['email'] ?? ''));
        }
        $champs = $this->champs($compte);
        if ($compte === null && !$creer) {
            unset($champs['login'], $champs['responsable']);
        }
        [$d, $err] = Validator::run($champs, $_POST);

        if (!isset($err['email']) && !empty($d['email']) && Personne::emailExiste($d['email'], $id)) {
            $err['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (!isset($err['matricule']) && !empty($d['matricule']) && Personne::matriculeExiste($d['matricule'], $id)) {
            $err['matricule'] = 'Ce matricule est déjà utilisé.';
        }
        if ($creer && !isset($err['login'])) {
            if (empty($d['login'])) {
                $err['login'] = 'Renseignez un identifiant.';
            } elseif (Compte::loginExiste($d['login'])) {
                $err['login'] = 'Cet identifiant est déjà utilisé : choisissez-en un autre.';
            }
        }
        return [$d, $err, $creer];
    }

    private static function deduireLogin(string $email): string
    {
        $base = strtolower(strstr($email, '@', true) ?: $email);
        return substr(preg_replace('/[^a-z0-9._-]/', '', $base) ?? '', 0, 60);
    }

    public function store(): void
    {
        [$d, $err, $creer] = $this->valider(null, null);
        if ($err) {
            $this->retour('admin/enseignants/nouveau', $err);
        }

        $mdp = Password::temporaire();
        try {
            $id = Database::transaction(function () use ($d, $creer, $mdp): int {
                $id = Personne::creer('enseignant', $d);
                if ($creer) {
                    $roles = $d['responsable'] ? ['ENSEIGNANT', 'RESPONSABLE'] : ['ENSEIGNANT'];
                    Compte::creer($id, $d['login'], password_hash($mdp, PASSWORD_DEFAULT), $roles);
                }
                return $id;
            });
        } catch (PDOException $e) {
            $this->retour('admin/enseignants/nouveau', [], DbError::message($e, 'cet enseignant'));
        }

        Logger::log('ENSEIGNANT_CREATION', 'enseignant', $id, ['nom' => $d['nom'], 'prenom' => $d['prenom'], 'compte' => $creer, 'responsable' => $creer && $d['responsable']]);
        if ($creer) {
            Password::afficherUneFois($d['prenom'] . ' ' . $d['nom'], $d['login'], $mdp);
        }
        Session::flash('success', 'Enseignant enregistré.');
        redirect('admin/enseignants');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        Personne::trouver('enseignant', $id) ?? abort(404);
        $compte = Compte::compteDePersonne($id);
        [$d, $err, $creer] = $this->valider($compte, $id);
        $chemin = "admin/enseignants/$id/modifier";
        if ($err) {
            $this->retour($chemin, $err);
        }

        $mdp = Password::temporaire();
        try {
            Database::transaction(function (\PDO $pdo) use ($id, $d, $compte): void {
                Personne::modifier('enseignant', $id, $d);
                if ($compte !== null) {
                    $roles = array_values(array_diff($compte['roles'], ['RESPONSABLE']));
                    if (!empty($d['responsable'])) {
                        $roles[] = 'RESPONSABLE';
                    }
                    if (array_diff($roles, $compte['roles']) || array_diff($compte['roles'], $roles)) {
                        Compte::poserRoles($pdo, (int) $compte['id'], array_unique($roles));
                    }
                }
            });
        } catch (PDOException $e) {
            $this->retour($chemin, [], DbError::message($e, 'cet enseignant'));
        }
        if ($compte !== null && (bool) $d['responsable'] !== in_array('RESPONSABLE', $compte['roles'], true)) {
            Logger::log($d['responsable'] ? 'ROLE_RESPONSABLE_ATTRIBUE' : 'ROLE_RESPONSABLE_RETIRE', 'enseignant', $id, ['login' => $compte['login']]);
        }
        Logger::log('ENSEIGNANT_MODIFICATION', 'enseignant', $id, ['nom' => $d['nom'], 'prenom' => $d['prenom']]);

        if ($creer) {   // un compte est ajouté à un enseignant qui n'en avait pas
            try {
                Compte::creer($id, $d['login'], password_hash($mdp, PASSWORD_DEFAULT), $d['responsable'] ? ['ENSEIGNANT', 'RESPONSABLE'] : ['ENSEIGNANT']);
                Logger::log('COMPTE_CREATION', 'enseignant', $id, ['login' => $d['login']]);
                Password::afficherUneFois($d['prenom'] . ' ' . $d['nom'], $d['login'], $mdp);
            } catch (PDOException $e) {
                Session::flash('error', DbError::message($e, 'ce compte'));
            }
        }
        Session::flash('success', 'Enseignant modifié.');
        redirect('admin/enseignants');
    }

    public function supprimer(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Personne::trouver('enseignant', $id) ?? abort(404);
        if (Compte::compteDePersonne($id) !== null) {
            Session::flash('error', 'Cet enseignant possède un compte : désactivez le compte plutôt que de supprimer la personne, pour conserver l\'historique.');
            redirect('admin/enseignants');
        }
        try {
            Personne::supprimer($id);
            Logger::log('ENSEIGNANT_SUPPRESSION', 'enseignant', $id, ['nom' => $rec['nom'], 'prenom' => $rec['prenom']]);
            Session::flash('success', 'Enseignant supprimé.');
        } catch (PDOException $e) {
            Session::flash('error', DbError::message($e, 'cet enseignant'));
        }
        redirect('admin/enseignants');
    }
}
