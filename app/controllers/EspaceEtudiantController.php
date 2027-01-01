<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Grille;
use App\Models\Emploi;
use App\Models\EspaceEtudiant;
use App\Models\Planning;

final class EspaceEtudiantController extends BaseController
{
    private function pers(): int { return (int) Auth::persId(); }
    private function utilisateur(): int { return (int) Auth::id(); }

    private function profilOu404(): array
    {
        return EspaceEtudiant::profil($this->pers()) ?? abort(404);
    }

    public function dashboard(): void
    {
        $profil = $this->profilOu404();
        $emploi = EspaceEtudiant::emploi($this->pers());
        $notifs = EspaceEtudiant::notifications($this->utilisateur(), 5);
        $this->view('etudiant/dashboard', [
            'title' => 'Mon espace étudiant', 'profil' => $profil, 'emploi' => $emploi,
            'notifications' => $notifs, 'nonLues' => EspaceEtudiant::compterNonLues($this->utilisateur()),
            'seances' => $emploi ? EspaceEtudiant::seances($this->pers()) : [],
        ], 'etudiant');
    }

    /** Emploi du temps publié : même document officiel que l'aperçu du responsable, en lecture seule + PDF. */
    public function emploi(): void
    {
        $profil = $this->profilOu404();
        $emploi = EspaceEtudiant::emploi($this->pers());
        $documents = [];
        $vide = false;

        if ($emploi) {
            $id = (int) ($emploi['id'] ?? $emploi['id_emploi'] ?? 0);
            $e = $id > 0 ? Emploi::trouver($id) : null;
            if ($e && $e['statut'] === 'PUBLIE') {
                $seances = Planning::seances($id);
                $vide = $seances === [];
                if (!$vide) {
                    $documents[] = [
                        'e'      => $e,
                        'grille' => Grille::construire($seances, Planning::creneaux(), Grille::lundi($e['date_debut'])),
                        'bilan'  => Planning::bilanCours($e),
                    ];
                }
            }
        }

        $this->view('etudiant/emploi', [
            'title' => 'Mon emploi du temps', 'profil' => $profil,
            'documents' => $documents, 'vide' => $vide, 'publie' => $emploi !== null,
        ], 'etudiant');
    }

    public function cours(): void
    {
        $this->profilOu404();
        $this->view('etudiant/cours', [
            'title' => 'Mes cours', 'cours' => EspaceEtudiant::cours($this->pers()),
        ], 'etudiant');
    }
}
