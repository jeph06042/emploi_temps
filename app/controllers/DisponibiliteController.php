<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\PdfListe;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Models\DemandeDisponibilite;

/** Espace responsable : lancer une demande de disponibilité, suivre les réponses, consulter les disponibilités. */
final class DisponibiliteController extends BaseController
{
    public function index(array $p = []): void
    {
        DemandeDisponibilite::archiverExpirees();
        DemandeDisponibilite::rappelerResponsables();
        $enseignants = DemandeDisponibilite::enseignants();
        $selected = ctype_digit((string) ($_GET['enseignant'] ?? '')) ? (int) $_GET['enseignant'] : 0;
        if ($selected && !in_array($selected, array_map('intval', array_column($enseignants, 'id_pers')), true)) {
            $selected = 0;
        }
        $this->view('responsable/disponibilites', [
            'title'       => 'Disponibilités des enseignants',
            'enseignants' => $enseignants,
            'selected'    => $selected,
            'rows'        => DemandeDisponibilite::dispos($selected ?: null),
            'suivi'       => DemandeDisponibilite::suivi(),
        ], 'responsable');
    }

    public function relancer(array $p): void
    {
        try {
            $n = DemandeDisponibilite::relancer((int) $p['id'], (string) ($_POST['date_limite'] ?? ''), (int) Auth::id());
            Session::flash('success', "Demande relancée auprès de $n enseignant(s).");
        } catch (RegleMetierException $e) {
            Session::flash('warning', $e->getMessage());
        }
        redirect('responsable/disponibilites');
    }

    public function relancerEnseignant(array $p): void
    {
        try {
            $nom = DemandeDisponibilite::relancerEnseignant((int) $p['id'], (int) $p['pers'], (int) Auth::id());
            Session::flash('success', "Rappel envoyé à $nom.");
        } catch (RegleMetierException $e) {
            Session::flash('warning', $e->getMessage());
        }
        redirect('responsable/disponibilites?onglet=demandes');
    }

    /** PDF classé des réponses reçues pour une demande (reflète les créneaux déclarés au moment du téléchargement). */
    public function pdf(array $p): void
    {
        $id = (int) $p['id'];
        $d = DemandeDisponibilite::trouver($id) ?? abort(404);
        $tous = DemandeDisponibilite::destinataires($id);
        $repondus = array_values(array_filter($tous, static fn (array $x): bool => $x['date_reponse'] !== null));
        usort($repondus, static fn (array $a, array $b): int => $a['date_reponse'] <=> $b['date_reponse']);
        $attente = array_values(array_filter($tous, static fn (array $x): bool => $x['date_reponse'] === null));
        $date = static fn (string $v): string => date('d/m/Y', strtotime($v));

        $pdf = new PdfListe();
        $pdf->titre('Génie Informatique et Télécommunications', 'Réponses à la demande de disponibilité', [
            $d['titre'],
            'Période du ' . $date($d['periode_debut']) . ' au ' . $date($d['periode_fin']) . ' – Réponses : ' . count($repondus) . ' / ' . count($tous),
        ]);
        $section = static function (string $texte) use ($pdf): void {
            if ($pdf->GetY() > 165) {
                $pdf->AddPage();
            }
            $pdf->SetFont('Helvetica', 'B', 11);
            $pdf->Cell(0, 7, mb_convert_encoding($texte, 'Windows-1252', 'UTF-8'), 0, 1);
        };
        foreach ($repondus as $x) {
            $lignes = [];
            foreach (DemandeDisponibilite::disposDemande($id, (int) $x['id_pers']) as $r) {
                $lignes[] = [DemandeDisponibilite::JOURS[$r['jour']] ?? $r['jour'],
                             substr($r['heure_debut'], 0, 5) . ' – ' . substr($r['heure_fin'], 0, 5),
                             $r['type_dispo'] === 'DISPONIBLE' ? 'Disponible' : 'Indisponible', $r['commentaire'] ?: '—'];
            }
            $section($x['prenom'] . ' ' . $x['nom'] . ' – répondu le ' . $date($x['date_reponse']));
            $pdf->tableau([['Jour', 45, 'L'], ['Horaire', 45, 'C'], ['Statut', 40, 'C'], ['Commentaire', 147, 'L']],
                $lignes ?: [['—', '—', '—', 'Aucun créneau enregistré actuellement.']]);
            $pdf->Ln(4);
        }
        if ($attente) {
            $section('Sans réponse');
            $pdf->tableau([['N°', 15, 'C'], ['Nom complet', 100, 'L'], ['E-mail', 112, 'L'], ['Téléphone', 50, 'C']],
                array_map(static fn (array $x, int $i): array => [(string) ($i + 1), $x['prenom'] . ' ' . $x['nom'], $x['email'] ?: '—', $x['phone'] ?: '—'],
                    $attente, array_keys($attente)));
        }
        header('Cache-Control: private, no-store');
        $pdf->Output('D', 'disponibilites_demande_' . $id . '_' . date('Y-m-d') . '.pdf');
        exit;
    }

    public function demande(array $p = []): void
    {
        $d = [
            'titre'         => trim((string) ($_POST['titre'] ?? '')),
            'message'       => trim((string) ($_POST['message'] ?? '')),
            'periode_debut' => (string) ($_POST['periode_debut'] ?? ''),
            'periode_fin'   => (string) ($_POST['periode_fin'] ?? ''),
            'date_limite'   => (string) ($_POST['date_limite'] ?? ''),
        ];
        $ids = array_filter((array) ($_POST['enseignants'] ?? []), static fn ($v): bool => ctype_digit((string) $v));

        $erreurs = [];
        if ($d['titre'] === '' || mb_strlen($d['titre']) > 150) {
            $erreurs[] = 'L\'objet est obligatoire (150 caractères maximum).';
        }
        if ($d['message'] === '' || mb_strlen($d['message']) > 500) {
            $erreurs[] = 'Le message est obligatoire (500 caractères maximum).';
        }
        foreach (['periode_debut' => 'La date de début de période', 'periode_fin' => 'La date de fin de période', 'date_limite' => 'La date limite'] as $k => $libelle) {
            $dt = \DateTime::createFromFormat('Y-m-d', $d[$k]);
            if (!$dt || $dt->format('Y-m-d') !== $d[$k]) {
                $erreurs[] = "$libelle est invalide.";
            }
        }
        if (!$erreurs && $d['periode_fin'] < $d['periode_debut']) {
            $erreurs[] = 'La fin de la période doit être postérieure à son début.';
        }
        if (!$erreurs && $d['date_limite'] < date('Y-m-d')) {
            $erreurs[] = 'La date limite ne peut pas être dans le passé.';
        }
        if (!$ids) {
            $erreurs[] = 'Choisissez au moins un enseignant.';
        }
        if ($erreurs) {
            Session::flash('warning', implode(' ', $erreurs));
            redirect('responsable/disponibilites');
        }

        try {
            $r = DemandeDisponibilite::lancer($d, (int) Auth::id(), $ids);
        } catch (RegleMetierException $e) {
            Session::flash('warning', $e->getMessage());
            redirect('responsable/disponibilites');
        }
        $msg = $r['destinataires'] . ' enseignant(s) ont été notifié(s) de la demande de disponibilité.';
        if ($r['sans_compte'] > 0) {
            $msg .= ' ' . $r['sans_compte'] . ' enseignant(s) sans compte actif ont été ignoré(s).';
        }
        Session::flash('success', $msg);
        redirect('responsable/disponibilites');
    }
}
