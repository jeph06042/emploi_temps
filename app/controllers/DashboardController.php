<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Models\Statistique;

final class DashboardController extends BaseController
{
    public function admin(): void
    {
        $this->view('admin/dashboard', ['title' => 'Tableau de bord', 'stats' => Statistique::admin()], 'admin');
    }
    public function responsable(): void
    {
        \App\Models\DemandeDisponibilite::rappelerResponsables();
        $this->view('responsable/dashboard', ['title' => 'Tableau de bord', 'stats' => Statistique::responsable()], 'responsable');
    }

    public function enseignant(): void
    {
        $this->view('enseignant/dashboard', ['title' => 'Tableau de bord', 'stats' => Statistique::enseignant((int) Auth::persId())], 'enseignant');
    }
    
    public function directeur(): void
    {
        $this->view('directeur/dashboard', ['title' => 'Tableau de bord', 'stats' => Statistique::directeur((int) Auth::persId())], 'directeur');
    }

    public function etudiant(): void
    {
        $stats = Statistique::etudiant((int) Auth::id(), (int) Auth::persId());
        $this->view('etudiant/dashboard', ['title' => 'Tableau de bord', 'stats' => $stats], 'etudiant');
    }
}