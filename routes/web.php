<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ProfilController;
use App\Config\Config;
use App\Controllers\ConsultationController;
use App\Controllers\CoursController;
use App\Controllers\DashboardController;
use App\Controllers\DirecteurController;
use App\Controllers\EmploiTempsController;
use App\Controllers\EnseignantController;
use App\Controllers\EtudiantController;
use App\Controllers\JournalController;
use App\Controllers\ReferentielController;
use App\Controllers\SeanceController;
use App\Controllers\SeancePlanningController;
use App\Controllers\NotificationController;
use App\Controllers\UtilisateurController;
use App\Helpers\Router;
use App\Controllers\DisponibiliteController;
use App\Controllers\EspaceEnseignantController;
use App\Controllers\EspaceEtudiantController;

return static function (Router $r): void {
    // Public
    $r->get('/',       [AuthController::class, 'home'],      ['auth' => false]);
    $r->get('/login',  [AuthController::class, 'showLogin'], ['auth' => false]);
    $r->post('/login', [AuthController::class, 'login'],     ['auth' => false]);

    // Authentifié (tous rôles)
    $r->post('/logout',               [AuthController::class, 'logout']);
    $r->get('/compte/mot-de-passe',   [AuthController::class, 'showChangePassword']);
    $r->post('/compte/mot-de-passe',  [AuthController::class, 'changePassword']);

    $r->get('/compte/profil',                 [ProfilController::class, 'index']);
    $r->post('/compte/profil/deverrouiller',  [ProfilController::class, 'deverrouiller']);
    $r->post('/compte/profil',                [ProfilController::class, 'update']);

    // Espaces — chaque route est protégée par rôle côté serveur
    $r->get('/admin/dashboard',       [DashboardController::class, 'admin'],       ['roles' => ['ADMIN']]);
    $r->get('/responsable/dashboard', [DashboardController::class, 'responsable'], ['roles' => ['RESPONSABLE']]);
    $r->get('/enseignant/dashboard',  [DashboardController::class, 'enseignant'],  ['roles' => ['ENSEIGNANT', 'RESPONSABLE']]);
    $r->get('/etudiant/dashboard',    [DashboardController::class, 'etudiant'],    ['roles' => ['ETUDIANT']]);

    // ----- Espace directeur -----
    $dir = ['roles' => ['DIRECTEUR']];
    $r->get('/directeur/dashboard',              [DirecteurController::class, 'index'], $dir);
    $r->get('/directeur/signatures',             [DirecteurController::class, 'signatures'], $dir);
    $r->get('/directeur/emplois',                [DirecteurController::class, 'emplois'], $dir);
    $r->get('/directeur/emplois/{id}',           [DirecteurController::class, 'emploi'], $dir);
    $r->post('/directeur/configurer',            [DirecteurController::class, 'configurer'], $dir);
    $r->post('/directeur/demandes/{id}/signer',  [DirecteurController::class, 'signer'], $dir);
    $r->post('/directeur/demandes/{id}/rejeter', [DirecteurController::class, 'rejeter'], $dir);
    $r->get('/verifier',                         [DirecteurController::class, 'verifier'], ['auth' => false]);

    // ----- Espace administrateur (module 3) -----
    $admin = ['roles' => ['ADMIN']];

    $r->get('/admin/utilisateurs',                       [UtilisateurController::class, 'index'], $admin);
    $r->get('/admin/utilisateurs/nouveau',               [UtilisateurController::class, 'nouveau'], $admin);
    $r->post('/admin/utilisateurs',                      [UtilisateurController::class, 'store'], $admin);
    $r->get('/admin/utilisateurs/{id}/modifier',         [UtilisateurController::class, 'modifier'], $admin);
    $r->post('/admin/utilisateurs/{id}',                 [UtilisateurController::class, 'update'], $admin);
    $r->post('/admin/utilisateurs/{id}/statut',          [UtilisateurController::class, 'statut'], $admin);
    $r->post('/admin/utilisateurs/{id}/reinitialiser',   [UtilisateurController::class, 'reinitialiser'], $admin);

    foreach (['enseignants' => EnseignantController::class, 'etudiants' => EtudiantController::class, 'cours' => CoursController::class] as $chemin => $classe) {
        $r->get("/admin/$chemin",                    [$classe, 'index'], $admin);
        $r->get("/admin/$chemin/nouveau",            [$classe, 'nouveau'], $admin);
        $r->post("/admin/$chemin",                   [$classe, 'store'], $admin);
        $r->get("/admin/$chemin/{id}/modifier",      [$classe, 'modifier'], $admin);
        $r->post("/admin/$chemin/{id}",              [$classe, 'update'], $admin);
        $r->post("/admin/$chemin/{id}/supprimer",    [$classe, 'supprimer'], $admin);
    }

    $r->get('/admin/seances',                        [SeanceController::class, 'index'], $admin);
    $r->post('/admin/seances/{id}/supprimer',        [SeanceController::class, 'supprimer'], $admin);
    $r->get('/admin/journal',                        [JournalController::class, 'index'], $admin);
    $r->get('/admin/journal/export',                 [\App\Controllers\ExportController::class, 'journal'], $admin);
    $r->get('/admin/enseignants/export-pdf',         [\App\Controllers\ExportController::class, 'enseignants'], $admin);
    $r->get('/admin/etudiants/export-pdf',           [\App\Controllers\ExportController::class, 'etudiants'], $admin);

    // Référentiels : une même série de routes pour chaque entrée de config/referentiels.php
    foreach (array_keys((array) Config::get('referentiels')) as $slug) {
        $o = $admin + ['args' => ['slug' => $slug]];
        $r->get("/admin/$slug",                      [ReferentielController::class, 'index'], $o);
        $r->get("/admin/$slug/nouveau",              [ReferentielController::class, 'nouveau'], $o);
        $r->post("/admin/$slug",                     [ReferentielController::class, 'store'], $o);
        $r->get("/admin/$slug/{id}/modifier",        [ReferentielController::class, 'modifier'], $o);
        $r->post("/admin/$slug/{id}",                [ReferentielController::class, 'update'], $o);
        $r->post("/admin/$slug/{id}/supprimer",      [ReferentielController::class, 'supprimer'], $o);
    }

    // ----- Espace responsable pédagogique (module 4) -----
    $resp = ['roles' => ['RESPONSABLE']];

    $r->get('/responsable/emplois',                         [EmploiTempsController::class, 'index'], $resp);
    $r->get('/responsable/emplois/nouveau',                 [EmploiTempsController::class, 'nouveau'], $resp);
    $r->post('/responsable/emplois',                        [EmploiTempsController::class, 'store'], $resp);
    $r->get('/responsable/emplois/{id}',                    [EmploiTempsController::class, 'show'], $resp);
    $r->get('/responsable/emplois/{id}/apercu',             [EmploiTempsController::class, 'apercu'], $resp);
    $r->post('/responsable/emplois/{id}/soumettre',         [EmploiTempsController::class, 'soumettre'], $resp);
    $r->post('/responsable/emplois/{id}/archiver',          [EmploiTempsController::class, 'archiver'], $resp);
    $r->post('/responsable/emplois/{id}/reviser',           [EmploiTempsController::class, 'reviser'], $resp);
    $r->post('/responsable/emplois/{id}/supprimer',         [EmploiTempsController::class, 'supprimer'], $resp);
    $r->get('/responsable/emplois/{id}/generer',            [EmploiTempsController::class, 'formGenerer'], $resp);
    $r->post('/responsable/emplois/{id}/generer',           [EmploiTempsController::class, 'generer'], $resp);

    $r->get('/responsable/emplois/{id}/seances/nouveau',    [SeancePlanningController::class, 'nouveau'], $resp);
    $r->post('/responsable/emplois/{id}/seances',           [SeancePlanningController::class, 'store'], $resp);
    $r->get('/responsable/emplois/{id}/journee',            [SeancePlanningController::class, 'journee'], $resp);
    $r->post('/responsable/emplois/{id}/journee',           [SeancePlanningController::class, 'storeJournee'], $resp);
    $r->get('/responsable/seances/{id}/modifier',           [SeancePlanningController::class, 'modifier'], $resp);
    $r->post('/responsable/seances/{id}',                   [SeancePlanningController::class, 'update'], $resp);
    $r->post('/responsable/seances/{id}/supprimer',         [SeancePlanningController::class, 'supprimer'], $resp);

    $r->get('/responsable/disponibilites',                  [DisponibiliteController::class, 'index'], $resp);
    $r->post('/responsable/disponibilites/demande',         [DisponibiliteController::class, 'demande'], $resp);
    $r->post('/responsable/disponibilites/{id}/relancer',   [DisponibiliteController::class, 'relancer'], $resp);
    $r->post('/responsable/disponibilites/{id}/relancer/{pers}', [DisponibiliteController::class, 'relancerEnseignant'], $resp);
    $r->get('/responsable/signalements',                    [\App\Controllers\SignalementController::class, 'index'], $resp);
    $r->get('/responsable/signalements/{id}',               [\App\Controllers\SignalementController::class, 'voir'], $resp);
    $r->post('/responsable/signalements/{id}',              [\App\Controllers\SignalementController::class, 'statut'], $resp);
    $r->get('/responsable/cours',                           [ConsultationController::class, 'cours'], $resp);
    $r->get('/responsable/salles',                          [ConsultationController::class, 'salles'], $resp);
    $r->get('/responsable/structure',                       [ConsultationController::class, 'structure'], $resp);
    $r->get('/responsable/disponibilites/{id}/pdf',         [DisponibiliteController::class, 'pdf'], $resp);

        // ----- Espace enseignant (module 5) -----
    $enseignant = ['roles' => ['ENSEIGNANT', 'RESPONSABLE']];
    $r->get('/enseignant/emploi', [EspaceEnseignantController::class, 'emploi'], $enseignant);
    $r->get('/enseignant/cours', [EspaceEnseignantController::class, 'cours'], $enseignant);
    $r->get('/enseignant/disponibilites', [EspaceEnseignantController::class, 'disponibilites'], $enseignant);
    $r->post('/enseignant/disponibilites', [EspaceEnseignantController::class, 'ajouterDisponibilite'], $enseignant);
    $r->post('/enseignant/disponibilites/{id}/supprimer', [EspaceEnseignantController::class, 'supprimerDisponibilite'], $enseignant);
    $r->get('/enseignant/signalements', [EspaceEnseignantController::class, 'signalements'], $enseignant);
    $r->post('/enseignant/signalements', [EspaceEnseignantController::class, 'signaler'], $enseignant);

     // ----- Espace étudiant (module 6) -----
    $etudiant = ['roles' => ['ETUDIANT']];
    $r->get('/etudiant/dashboard', [EspaceEtudiantController::class, 'dashboard'], $etudiant);
    $r->get('/etudiant/emploi', [EspaceEtudiantController::class, 'emploi'], $etudiant);
    $r->get('/etudiant/cours', [EspaceEtudiantController::class, 'cours'], $etudiant);

        // ----- Notifications (module 7) : mêmes écrans dans les quatre espaces -----
    foreach (['etudiant' => ['ETUDIANT'], 'enseignant' => ['ENSEIGNANT', 'RESPONSABLE'], 'responsable' => ['RESPONSABLE'], 'admin' => ['ADMIN'], 'directeur' => ['DIRECTEUR']] as $espace => $roles) {
        $o = ['roles' => $roles, 'args' => ['espace' => $espace]];
        $r->get("/$espace/notifications",                  [NotificationController::class, 'index'], $o);
        $r->post("/$espace/notifications/toutes-lues",     [NotificationController::class, 'toutesLues'], $o);
        $r->post("/$espace/notifications/{id}/lue",        [NotificationController::class, 'lue'], $o);
        $r->post("/$espace/notifications/{id}/ouvrir",     [NotificationController::class, 'ouvrir'], $o);
        $r->post("/$espace/notifications/{id}/supprimer",  [NotificationController::class, 'supprimer'], $o);
        $r->post("/$espace/notifications/tout-supprimer",   [NotificationController::class, 'toutSupprimer'], $o);
    }
    $r->get('/notifications/compteur',                     [NotificationController::class, 'compteur']);
};
