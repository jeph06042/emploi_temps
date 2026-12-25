<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Logger;
use App\Helpers\PdfListe;
use App\Models\Journal;
use App\Models\Personne;

/** Exports de l'espace administrateur : listes en PDF, journal en CSV. */
final class ExportController extends BaseController
{
    private const MAX = 100000;

    public function enseignants(): void
    {
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        $lignes = [];
        foreach (Personne::lister('enseignant', $f, self::MAX, 0) as $n => $r) {
            $lignes[] = [(string) ($n + 1), $r['nom'], $r['phone'] ?: '—', $r['email'] ?: '—',
                         $r['grade'] ?: '—', $r['specialite'] ?: '—', $r['login'] ?: 'Sans compte'];
        }

        $pdf = new PdfListe();
        $pdf->titre(self::departement(), 'Liste des enseignants GIT',
            array_values(array_filter([self::annee(), $f['q'] !== '' ? 'Recherche : ' . $f['q'] : ''])));
        $pdf->tableau([
            ['N°', 10, 'C'], ['Nom complet', 60, 'L'], ['Téléphone', 33, 'C'], ['E-mail', 66, 'L'],
            ['Grade', 30, 'C'], ['Spécialité', 46, 'L'], ['Compte', 32, 'L'],
        ], $lignes);
        $pdf->total('Total : ' . count($lignes) . ' enseignant(s)');
        $this->envoyerPdf($pdf, 'enseignants_GIT', count($lignes));
    }

    public function etudiants(): void
    {
        $f = ['q' => trim((string) ($_GET['q'] ?? ''))];
        foreach (['id_formation', 'id_filiere', 'numero_semestre'] as $k) {
            $f[$k] = ctype_digit((string) ($_GET[$k] ?? '')) ? (string) $_GET[$k] : '';
        }

        // Une section par formation / filière / semestre, chacune numérotée à partir de 1.
        $groupes = [];
        foreach (Personne::lister('etudiant', $f, self::MAX, 0) as $r) {
            $groupes[$r['libelle_formation'] . ' – ' . $r['libelle_filiere'] . ' – Semestre ' . $r['numero_semestre']][] = $r;
        }
        ksort($groupes, SORT_NATURAL);

        $pdf = new PdfListe();
        $pdf->titre(self::departement(), 'Liste des étudiants GIT',
            array_values(array_filter([self::annee(), $f['q'] !== '' ? 'Recherche : ' . $f['q'] : ''])));
        $total = 0;
        foreach ($groupes as $libelle => $etudiants) {
            $lignes = [];
            foreach ($etudiants as $n => $r) {
                $lignes[] = [(string) ($n + 1), $r['matricule'] ?: '—', $r['nom'], $r['phone'] ?: '—',
                             $r['email'] ?: '—', $r['login'] ?: 'Sans compte'];
            }
            if ($pdf->GetY() > 170) {
                $pdf->AddPage();
            }
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->Cell(0, 7, mb_convert_encoding($libelle, 'Windows-1252', 'UTF-8'), 0, 1);
            $pdf->tableau([
                ['N°', 10, 'C'], ['Matricule', 34, 'C'], ['Nom complet', 80, 'L'], ['Téléphone', 35, 'C'],
                ['E-mail', 78, 'L'], ['Compte', 40, 'L'],
            ], $lignes);
            $pdf->Ln(4);
            $total += count($lignes);
        }
        $pdf->total('Total : ' . $total . ' étudiant(s)');
        $this->envoyerPdf($pdf, 'etudiants_GIT', $total);
    }

    public function journal(): void
    {
        $f = JournalController::filtresRequete(Journal::optionsActions());
        Logger::log('EXPORT_JOURNAL_CSV', 'journal_action', null, array_filter($f));
        $lignes = Journal::lister($f, self::MAX, 0);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="journal_' . date('Y-m-d_His') . '.csv"');
        header('Cache-Control: private, no-store');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM : Excel affiche correctement les accents
        $ecrire = static fn (array $l) => fputcsv($out, array_map(self::cellule(...), $l), ';', '"', '');
        $ecrire(['N°', 'Date', 'Heure', 'Utilisateur', 'Action', 'Cible', 'Adresse IP', 'Navigateur', 'Détails']);
        foreach ($lignes as $r) {
            $t = strtotime((string) $r['date_action']);
            $ecrire([$r['id'], date('d/m/Y', $t), date('H:i:s', $t), $r['login'], $r['action'], $r['cible'],
                     $r['adresse_ip'], $r['user_agent'], JournalController::detailsLisibles($r['details'])]);
        }
        fclose($out);
        exit;
    }

    /** Neutralise l'injection de formules : un tableur exécuterait une cellule commençant par = + - @. */
    private static function cellule(mixed $v): string
    {
        $v = (string) $v;
        return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
    }

    private static function departement(): string
    {
        return (string) (Database::val("SELECT nom_depart FROM departement WHERE nom_depart LIKE 'Génie Informatique%' LIMIT 1")
            ?: 'Génie Informatique et Télécommunications');
    }

    /** Année académique déduite de la date (rentrée en septembre). */
    private static function annee(): string
    {
        $a = (int) date('Y') - ((int) date('n') < 9 ? 1 : 0);
        return "Année académique $a-" . ($a + 1);
    }

    private function envoyerPdf(PdfListe $pdf, string $nom, int $nombre): never
    {
        Logger::log('EXPORT_PDF', null, null, ['liste' => $nom, 'lignes' => $nombre]);
        header('Cache-Control: private, no-store');
        $pdf->Output('D', $nom . '_' . date('Y-m-d') . '.pdf');
        exit;
    }
}
