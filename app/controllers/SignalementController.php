<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Logger;
use App\Helpers\Session;

/** Espace responsable : signalements d'empêchement envoyés par les enseignants. */
final class SignalementController extends BaseController
{
    private const STATUTS = ['EN_COURS', 'TRAITE', 'REJETE'];

    private function lire(?int $id = null): array
    {
        return Database::all(
            'SELECT sg.id_signalement, sg.objet, sg.description, sg.statut, sg.date_creation,
                    p.prenom, p.nom, p.email, p.phone,
                    s.date_seance, s.heure_debut, s.heure_fin, s.id_emploi,
                    c.libelle_cours, sa.libelle_salle, fi.libelle_filiere
             FROM signalement_enseignant sg
             JOIN personne p ON p.id_pers = sg.id_pers
             LEFT JOIN seance s ON s.id_seance = sg.id_seance
             LEFT JOIN cours c ON c.id_cours = s.id_cours
             LEFT JOIN salle sa ON sa.id_salle = s.id_salle
             LEFT JOIN emploi_temps e ON e.id_emploi = s.id_emploi
             LEFT JOIN filiere fi ON fi.id_filiere = e.id_filiere'
             . ($id === null ? '' : ' WHERE sg.id_signalement = ?')
             . " ORDER BY sg.statut = 'NOUVEAU' DESC, sg.date_creation DESC",
            $id === null ? [] : [$id]
        );
    }

    public function index(): void
    {
        $this->view('responsable/signalements', ['title' => 'Signalements', 'signalements' => $this->lire(), 'unique' => false], 'responsable');
    }

    public function voir(array $p): void
    {
        $rows = $this->lire((int) $p['id']) ?: abort(404);
        $this->view('responsable/signalements', ['title' => 'Détail du signalement', 'signalements' => $rows, 'unique' => true], 'responsable');
    }

    public function statut(array $p): void
    {
        $id = (int) $p['id'];
        $statut = $this->input('statut');
        if (!$this->lire($id) || !in_array($statut, self::STATUTS, true)) {
            abort(404);
        }
        Database::exec(
            "UPDATE signalement_enseignant SET statut = ?, date_traitement = IF(? = 'EN_COURS', NULL, NOW()) WHERE id_signalement = ?",
            [$statut, $statut, $id]
        );
        Logger::log('SIGNALEMENT_STATUT', 'signalement_enseignant', $id, ['statut' => $statut]);
        Session::flash('success', 'Décision enregistrée.');
        redirect('responsable/signalements/' . $id);
    }
}
