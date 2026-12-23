<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Grille;
use App\Helpers\Logger;
use App\Helpers\RegleMetierException;
use App\Helpers\Session;
use App\Models\Emploi;
use App\Models\Planning;
use App\Models\Validation;

/** Espace du directeur. */
final class DirecteurController extends BaseController
{
    public function index(): void
    {
        $this->page('accueil');
    }

    public function signatures(): void
    {
        $this->page('signatures');
    }

    public function emplois(): void
    {
        $this->view('directeur/emplois', ['title' => 'Emplois du temps', 'liste' => Emploi::lister(['statut' => 'PUBLIE'], 100, 0)], 'directeur');
    }

    public function emploi(array $p): void
    {
        $e = Emploi::trouver((int) $p['id']);
        if (!$e || $e['statut'] !== 'PUBLIE') {
            abort(404);
        }
        $grille = Grille::construire(Planning::seances((int) $e['id']), Planning::creneaux(), Grille::lundi($e['date_debut']));
        $this->view('directeur/emplois', ['title' => $e['libelle_filiere'], 'documents' => [['e' => $e, 'grille' => $grille, 'bilan' => null]],
            'nomPdf' => 'emploi-du-temps-' . $e['id'] . '.pdf'], 'directeur');
    }

    private function page(string $vue, ?string $secret = null): void
    {
        $demandes = [];
        foreach (Validation::enAttente() as $d) {
            $e = Emploi::trouver((int) $d['id_emploi']);
            $seances = Planning::seances((int) $e['id']);
            $demandes[] = $d + ['e' => $e, 'grille' => Grille::construire($seances, Planning::creneaux(), Grille::lundi($e['date_debut']))];
        }
        $configure = Validation::configure((int) Auth::id());
        $this->view('directeur/dashboard', [
            'title'     => $vue === 'accueil' ? 'Tableau de bord' : 'Emplois à signer',
            'vue'       => $vue,
            'demandes'  => $demandes,
            'configure' => $configure,
            'secret'    => $secret,
        ], 'directeur');
    }

    private function image(string $champ): string
    {
        $f = $_FILES[$champ] ?? null;
        if (!$f || $f['error'] || $f['size'] > 1048576 || (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) !== 'image/png') {
            throw new RegleMetierException('Image PNG de 1 Mo maximum attendue.');
        }
        return (string) file_get_contents($f['tmp_name']);
    }

    public function configurer(): void
    {
        try {
            $secret = Validation::enroler((int) Auth::id(), $this->image('signature'), $this->image('cachet'), (string) ($_POST['phrase'] ?? ''));
        } catch (RegleMetierException $x) {
            Session::flash('error', $x->getMessage());
            redirect('directeur/signatures');
        }
        Logger::log('DIRECTEUR_CONFIGURATION', 'utilisateur', (int) Auth::id());
        $this->page('signatures', $secret);
    }

    public function signer(array $p): void
    {
        try {
            Validation::signer((int) $p['id'], (int) Auth::id(), (string) ($_POST['phrase'] ?? ''), trim((string) ($_POST['code'] ?? '')));
            Logger::log('EMPLOI_SIGNATURE', 'validation_edt', (int) $p['id']);
            Session::flash('success', 'Emploi du temps signé et publié.');
        } catch (RegleMetierException $x) {
            Session::flash('error', $x->getMessage());
        }
        redirect('directeur/signatures');
    }

    public function rejeter(array $p): void
    {
        try {
            Validation::rejeter((int) $p['id'], (int) Auth::id(), (string) ($_POST['motif'] ?? ''));
            Logger::log('EMPLOI_REJET', 'validation_edt', (int) $p['id']);
            Session::flash('success', 'Emploi du temps rejeté.');
        } catch (RegleMetierException $x) {
            Session::flash('error', $x->getMessage());
        }
        redirect('directeur/signatures');
    }

    public function verifier(): void
    {
        $v = Validation::verifier((string) ($_GET['code'] ?? ''));
        require VIEW_PATH . '/directeur/verifier.php';
    }
}
