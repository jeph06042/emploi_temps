<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Models\DemandeDisponibilite;

/** Espace enseignant : demandes de disponibilité reçues, déclaration des créneaux, envoi de la réponse. */
final class DemandeEnseignantController extends BaseController
{
    private function idPers(): int
    {
        return DemandeDisponibilite::idPersonne((int) Auth::id()) ?? abort(404);
    }

    private function demande(array $p, int $idPers): array
    {
        return DemandeDisponibilite::trouverPourEnseignant((int) $p['id'], $idPers) ?? abort(404);
    }

    public function index(array $p = []): void
    {
        $this->view('enseignant/demandes', [
            'title' => 'Demandes de disponibilité',
            'rows'  => DemandeDisponibilite::pourEnseignant($this->idPers()),
        ], 'enseignant');
    }

    public function show(array $p): void
    {
        $idPers = $this->idPers();
        $this->view('enseignant/demande', [
            'title'   => 'Demande de disponibilité',
            'demande' => $this->demande($p, $idPers),
            'dispos'  => DemandeDisponibilite::disposDe($idPers),
            'jours'   => DemandeDisponibilite::JOURS,
        ], 'enseignant');
    }

    public function ajouter(array $p): void
    {
        $idPers = $this->idPers();
        $this->demande($p, $idPers);
        $d = [
            'jour'        => (string) ($_POST['jour'] ?? ''),
            'heure_debut' => (string) ($_POST['heure_debut'] ?? ''),
            'heure_fin'   => (string) ($_POST['heure_fin'] ?? ''),
            'type_dispo'  => (string) ($_POST['type_dispo'] ?? ''),
            'commentaire' => trim((string) ($_POST['commentaire'] ?? '')),
        ];
        $heure = static fn (string $h): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h);
        if (!isset(DemandeDisponibilite::JOURS[$d['jour']]) || !in_array($d['type_dispo'], ['DISPONIBLE', 'INDISPONIBLE'], true)
            || !$heure($d['heure_debut']) || !$heure($d['heure_fin']) || $d['heure_fin'] <= $d['heure_debut'] || mb_strlen($d['commentaire']) > 255) {
            Session::flash('warning', 'Créneau invalide : vérifiez le jour, le type et les heures (la fin doit suivre le début).');
        } else {
            DemandeDisponibilite::ajouterDispo($idPers, $d);
            Session::flash('success', 'Créneau enregistré.');
        }
        redirect('enseignant/demandes/' . (int) $p['id']);
    }

    public function supprimer(array $p): void
    {
        $idPers = $this->idPers();
        $this->demande($p, $idPers);
        DemandeDisponibilite::supprimerDispo($idPers, (int) $p['dispo']);
        Session::flash('success', 'Créneau supprimé.');
        redirect('enseignant/demandes/' . (int) $p['id']);
    }

    public function repondre(array $p): void
    {
        $idPers = $this->idPers();
        $this->demande($p, $idPers);
        try {
            DemandeDisponibilite::repondre((int) $p['id'], $idPers);
            Session::flash('success', 'Votre réponse a été envoyée au responsable pédagogique.');
        } catch (RegleMetierException $e) {
            Session::flash('warning', $e->getMessage());
        }
        redirect('enseignant/demandes/' . (int) $p['id']);
    }
}
