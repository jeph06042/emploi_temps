<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Pagination;
use App\Helpers\Session;
use App\Models\Notification;

/** Historique et lecture des notifications, identiques pour les cinq espaces (seul le menu change). */
final class NotificationController extends BaseController
{
    private const PAR_PAGE = 15;

    private function espace(array $p): string
    {
        return in_array($p['espace'] ?? '', ['admin', 'responsable', 'enseignant', 'etudiant', 'directeur'], true) ? $p['espace'] : abort(404);
    }

    public function index(array $p): void
    {
        $espace = $this->espace($p);
        $f = [
            'etat' => array_key_exists($_GET['etat'] ?? '', Notification::ETATS) ? $_GET['etat'] : '',
            'type' => array_key_exists($_GET['type'] ?? '', Notification::TYPES) ? $_GET['type'] : '',
        ];
        $id    = (int) Auth::id();
        $page  = Pagination::page();
        $total = Notification::compter($id, $f);

        $this->view('notifications/index', [
            'title' => 'Notifications', 'f' => $f, 'page' => $page, 'perPage' => self::PAR_PAGE, 'total' => $total,
            'rows' => Notification::lister($id, $f, self::PAR_PAGE, Pagination::decalage($page, self::PAR_PAGE)),
            'nonLues' => Notification::nonLues($id), 'base' => "$espace/notifications",
        ], $espace);
    }

    public function lue(array $p): void
    {
        $espace = $this->espace($p);
        // Notification inexistante ou appartenant à quelqu'un d'autre : même réponse (pas d'énumération possible)
        if (!Notification::marquerLue((int) Auth::id(), (int) $p['id'])) {
            abort(404);
        }
        redirect("$espace/notifications" . $this->requeteConservee());
    }

    /** Clic sur une notification : marquée lue, puis redirection vers la page concernée. */
    public function ouvrir(array $p): void
    {
        $espace = $this->espace($p);
        $lien = Notification::ouvrir((int) Auth::id(), (int) $p['id']);
        if ($lien === null) {
            abort(404);
        }
        redirect($lien !== '' ? $lien : "$espace/notifications");
    }

    public function toutesLues(array $p): void
    {
        $espace = $this->espace($p);
        $n = Notification::toutesLues((int) Auth::id());
        Session::flash('success', $n > 0 ? "$n notification(s) marquée(s) comme lue(s)." : 'Aucune notification non lue.');
        redirect("$espace/notifications" . $this->requeteConservee());
    }

    public function supprimer(array $p): void
    {
        $espace = $this->espace($p);
        if (!Notification::supprimer((int) Auth::id(), (int) $p['id'])) {
            abort(404);
        }
        Session::flash('success', 'Notification supprimée.');
        redirect("$espace/notifications" . $this->requeteConservee());
    }

    public function toutSupprimer(array $p): void
    {
        $espace = $this->espace($p);
        $n = Notification::supprimer((int) Auth::id());
        Session::flash('success', "$n notification(s) supprimée(s).");
        redirect("$espace/notifications");
    }

    /** Compteur pour la cloche (interrogé par le navigateur) : ne prolonge pas la session. */
    public function compteur(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['non_lues' => Notification::nonLues((int) Auth::id())]);
    }

    /** Conserve l'onglet (non lues / lues) après une action, sans jamais reprendre d'URL fournie par le client. */
    private function requeteConservee(): string
    {
        $etat = $_POST['etat'] ?? '';
        $page = (int) ($_POST['page'] ?? 1);
        $q = array_filter(['etat' => array_key_exists($etat, Notification::ETATS) ? $etat : null, 'page' => $page > 1 ? $page : null]);
        return $q ? '?' . http_build_query($q) : '';
    }
}