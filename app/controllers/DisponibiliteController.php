<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Models\DemandeDisponibilite;

/** Espace responsable : lancer une demande de disponibilité, suivre les réponses, consulter les disponibilités. */
final class DisponibiliteController extends BaseController
{
    public function index(array $p = []): void
    {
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
        $msg = $r['destinataires'] . ' enseignant(s) notifié(s) : cloche immédiate, e-mail et WhatsApp à l\'envoi planifié.';
        if ($r['sans_compte'] > 0) {
            $msg .= ' ' . $r['sans_compte'] . ' enseignant(s) sans compte actif ont été ignoré(s).';
        }
        Session::flash('success', $msg);
        redirect('responsable/disponibilites');
    }
}
