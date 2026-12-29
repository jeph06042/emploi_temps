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
use App\Models\Referentiel;
use PDOException;

final class EtudiantController extends BaseController
{
    private const PAR_PAGE = 15;

    private const OPT_FORMATIONS = 'SELECT id_formation AS v, libelle_formation AS l FROM formation ORDER BY libelle_formation';
    private const OPT_FILIERES   = 'SELECT id_filiere AS v, libelle_filiere AS l FROM filiere ORDER BY libelle_filiere';

    private function champs(?array $compte): array
    {
        $c = [
            'nom'             => ['label' => 'Nom', 'required' => true, 'max' => 80],
            'prenom'          => ['label' => 'Prénom', 'required' => true, 'max' => 80],
            'email'           => ['label' => 'Adresse e-mail', 'required' => true, 'max' => 150, 'format' => 'email'],
            'phone'           => ['label' => 'Téléphone', 'max' => 25],
            'matricule'       => ['label' => 'Matricule', 'max' => 30, 'hint' => 'Facultatif, unique.'],
            'id_formation'    => ['label' => 'Formation', 'type' => 'select', 'required' => true, 'options' => self::OPT_FORMATIONS, 'section' => 'Parcours'],
            'id_filiere'      => ['label' => 'Filière', 'type' => 'select', 'required' => true, 'options' => self::OPT_FILIERES, 'hint' => 'Doit appartenir à la formation choisie.'],
            'numero_semestre' => ['label' => 'Semestre en cours (rang)', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 12,
                                  'hint' => 'Détermine l\'emploi du temps visible : formation + filière + semestre.'],
        ];
        if ($compte === null) {
            $c['creer_compte'] = ['label' => 'Créer un compte de connexion', 'type' => 'checkbox', 'section' => 'Compte d\'accès', 'full' => true,
                                  'hint' => 'Génère un mot de passe provisoire affiché une seule fois.'];
            $c['login']        = ['label' => 'Identifiant', 'max' => 60, 'depends' => 'creer_compte', 'autocomplete' => 'off',
                                  'pattern' => '/^[a-z0-9._-]{3,60}$/', 'pattern_message' => 'De 3 à 60 caractères : minuscules, chiffres, point, tiret ou souligné.',
                                  'hint' => 'Laissé vide : déduit de l\'adresse e-mail.'];
        }
        return $c;
    }

    public function index(): void
    {
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        foreach (['id_formation', 'id_filiere', 'numero_semestre'] as $k) {
            $f[$k] = ctype_digit((string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        }
        $page  = Pagination::page();
        $total = Personne::compter('etudiant', $f);
        $rows  = Personne::lister('etudiant', $f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE));

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['numero_semestre'] = 'S' . $r['numero_semestre'];
            $r['est_actif'] = $r['login'] === null ? null : $r['est_actif'];
            $r['_actions'] = [
                ['label' => 'Modifier', 'icon' => 'fa-pen', 'url' => url("admin/etudiants/$id/modifier"), 'method' => 'get'],
                ['label' => 'Supprimer', 'icon' => 'fa-trash', 'url' => url("admin/etudiants/$id/supprimer"), 'method' => 'post', 'tone' => 'rose',
                 'confirm' => 'Supprimer l\'étudiant « ' . $r['nom'] . ' » ? Un étudiant qui a un compte ne peut pas être supprimé.', 'confirm_label' => 'Supprimer'],
            ];
        }
        unset($r);

        $this->view('admin/list', [
            'iconesSeules' => true,
            'title' => 'Étudiants', 'subtitle' => 'Inscription administrative : formation, filière et semestre déterminent l\'emploi du temps visible.',
            'exportUrl' => url('admin/etudiants/export-pdf') . '?' . http_build_query(array_filter($f)),
            'createUrl' => url('admin/etudiants/nouveau'), 'createLabel' => 'Nouvel étudiant',
            'columns' => [['matricule', 'Matricule', 'text'], ['nom', 'Nom', 'text'], ['libelle_formation', 'Formation', 'text'], ['libelle_filiere', 'Filière', 'text'],
                          ['numero_semestre', 'Semestre', 'text'], ['login', 'Compte', 'text']],
            'rows' => $rows,
            'filters' => [
                'q'            => ['label' => 'Recherche', 'hint' => 'Nom, e-mail ou matricule'],
                'id_formation' => ['label' => 'Formation', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FORMATIONS)],
                'id_filiere'   => ['label' => 'Filière', 'type' => 'select', 'options' => Referentiel::options(self::OPT_FILIERES)],
            ],
            'filterValues' => $f, 'total' => $total, 'page' => $page, 'perPage' => self::PAR_PAGE,
            'empty' => 'Aucun étudiant ne correspond à ces critères.',
        ], 'admin');
    }

    public function nouveau(): void
    {
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Nouvel étudiant', 'action' => url('admin/etudiants'), 'fields' => Referentiel::resoudre($this->champs(null)),
            'values' => $old, 'errors' => $err, 'cancel' => url('admin/etudiants'), 'submit' => 'Enregistrer',
        ], 'admin');
    }

    public function modifier(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Personne::trouver('etudiant', $id) ?? abort(404);
        [$old, $err] = Session::pullFormState();
        $this->view('admin/form', [
            'title' => 'Modifier l\'étudiant', 'action' => url("admin/etudiants/$id"),
            'fields' => Referentiel::resoudre($this->champs(Compte::compteDePersonne($id))),
            'values' => $old ?: $rec, 'errors' => $err, 'cancel' => url('admin/etudiants'), 'submit' => 'Enregistrer les modifications',
        ], 'admin');
    }

    private function valider(?array $compte, ?int $id): array
    {
        $creer = $compte === null && !empty($_POST['creer_compte']);
        if ($creer && trim((string) ($_POST['login'] ?? '')) === '') {
            $base = strtolower(strstr((string) ($_POST['email'] ?? ''), '@', true) ?: '');
            $_POST['login'] = substr(preg_replace('/[^a-z0-9._-]/', '', $base) ?? '', 0, 60);
        }
        $champs = Referentiel::resoudre($this->champs($compte));
        if ($compte === null && !$creer) {
            unset($champs['login']);
        }
        [$d, $err] = Validator::run($champs, $_POST);

        if (!isset($err['email']) && !empty($d['email']) && Personne::emailExiste($d['email'], $id)) {
            $err['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (!isset($err['matricule']) && !empty($d['matricule']) && Personne::matriculeExiste($d['matricule'], $id)) {
            $err['matricule'] = 'Ce matricule est déjà utilisé.';
        }
        if (empty($err['id_formation']) && empty($err['id_filiere']) && $d['id_formation'] && $d['id_filiere']
            && !Personne::filiereDansFormation((int) $d['id_formation'], (int) $d['id_filiere'])) {
            $err['id_filiere'] = 'Cette filière n\'est pas rattachée à la formation choisie.';
        }
        if (empty($err['id_formation']) && empty($err['numero_semestre']) && $d['id_formation'] && $d['numero_semestre']
            && $d['numero_semestre'] > Personne::semestresDeFormation((int) $d['id_formation'])) {
            $err['numero_semestre'] = 'Cette formation ne compte que ' . Personne::semestresDeFormation((int) $d['id_formation']) . ' semestres.';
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

    public function store(): void
    {
        [$d, $err, $creer] = $this->valider(null, null);
        if ($err) {
            $this->retour('admin/etudiants/nouveau', $err);
        }
        $mdp = Password::temporaire();
        try {
            $id = Database::transaction(function () use ($d, $creer, $mdp): int {
                $id = Personne::creer('etudiant', $d);
                if ($creer) {
                    Compte::creer($id, $d['login'], password_hash($mdp, PASSWORD_DEFAULT), ['ETUDIANT']);
                }
                return $id;
            });
        } catch (PDOException $e) {
            $this->retour('admin/etudiants/nouveau', [], DbError::message($e, 'cet étudiant'));
        }
        Logger::log('ETUDIANT_CREATION', 'etudiant', $id, ['nom' => $d['nom'], 'prenom' => $d['prenom'], 'compte' => $creer]);
        if ($creer) {
            Password::afficherUneFois($d['prenom'] . ' ' . $d['nom'], $d['login'], $mdp);
        }
        Session::flash('success', 'Étudiant enregistré.');
        redirect('admin/etudiants');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        Personne::trouver('etudiant', $id) ?? abort(404);
        $compte = Compte::compteDePersonne($id);
        [$d, $err, $creer] = $this->valider($compte, $id);
        $chemin = "admin/etudiants/$id/modifier";
        if ($err) {
            $this->retour($chemin, $err);
        }
        try {
            Personne::modifier('etudiant', $id, $d);
        } catch (PDOException $e) {
            $this->retour($chemin, [], DbError::message($e, 'cet étudiant'));
        }
        Logger::log('ETUDIANT_MODIFICATION', 'etudiant', $id, ['formation' => $d['id_formation'], 'filiere' => $d['id_filiere'], 'semestre' => $d['numero_semestre']]);

        if ($creer) {
            $mdp = Password::temporaire();
            try {
                Compte::creer($id, $d['login'], password_hash($mdp, PASSWORD_DEFAULT), ['ETUDIANT']);
                Logger::log('COMPTE_CREATION', 'etudiant', $id, ['login' => $d['login']]);
                Password::afficherUneFois($d['prenom'] . ' ' . $d['nom'], $d['login'], $mdp);
            } catch (PDOException $e) {
                Session::flash('error', DbError::message($e, 'ce compte'));
            }
        }
        Session::flash('success', 'Étudiant modifié.');
        redirect('admin/etudiants');
    }

    public function supprimer(array $p): void
    {
        $id  = (int) $p['id'];
        $rec = Personne::trouver('etudiant', $id) ?? abort(404);
        if (Compte::compteDePersonne($id) !== null) {
            Session::flash('error', 'Cet étudiant possède un compte : désactivez le compte plutôt que de supprimer la personne.');
            redirect('admin/etudiants');
        }
        try {
            Personne::supprimer($id);
            Logger::log('ETUDIANT_SUPPRESSION', 'etudiant', $id, ['nom' => $rec['nom'], 'prenom' => $rec['prenom']]);
            Session::flash('success', 'Étudiant supprimé.');
        } catch (PDOException $e) {
            Session::flash('error', DbError::message($e, 'cet étudiant'));
        }
        redirect('admin/etudiants');
    }
}
