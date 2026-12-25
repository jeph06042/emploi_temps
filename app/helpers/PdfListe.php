<?php
declare(strict_types=1);

namespace App\Helpers;

use App\Config\Config;

require_once APP_PATH . '/lib/fpdf/fpdf.php';

/** Liste officielle ENSPD en PDF (A4 paysage) : en-tête bilingue, tableau à en-têtes répétés, pagination. */
final class PdfListe extends \FPDF
{
    private array $colonnes = [];   // [titre, largeur en mm, alignement]
    private bool $dansTableau = false;

    public function __construct()
    {
        parent::__construct('L', 'mm', 'A4');
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(false);
        $this->AliasNbPages();
    }

    /** Les polices de base de FPDF sont en Windows-1252. */
    private static function t(string $s): string
    {
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    public function Header(): void
    {
        if ($this->PageNo() === 1) {
            $this->enteteEcole();
        } elseif ($this->dansTableau) {
            $this->ligneTitres();
        }
    }

    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(138, 5, self::t('Édité le ' . date('d/m/Y à H:i')));
        $this->Cell(139, 5, self::t('Page ' . $this->PageNo() . ' / {nb}'), 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }

    private function enteteEcole(): void
    {
        $i = (array) Config::get('app.institution');
        $img = BASE_PATH . '/public/assets/images/';
        if (is_file($img . 'logo-udo.jpg')) {
            $this->Image($img . 'logo-udo.jpg', 14, 10, 0, 27);
        }
        if (is_file($img . 'logo-enspd.png')) {
            $this->Image($img . 'logo-enspd.png', 260, 10, 0, 27);
        }
        $fr = [
            mb_strtoupper($i['pays'] ?? 'République du Cameroun'),
            $i['devise'] ?? 'Paix – Travail – Patrie',
            mb_strtoupper($i['universite'] ?? 'Université de Douala'),
            mb_strtoupper($i['ecole'] ?? 'École Nationale Supérieure Polytechnique de Douala'),
            ($i['bp'] ?? 'B.P. 2701 Douala') . '  –  Tél. ' . ($i['telephone'] ?? '(237) 697 542 240'),
            'Site web : ' . ($i['site'] ?? 'www.enspd-udo.cm'),
        ];
        $en = [
            mb_strtoupper($i['pays_en'] ?? 'Republic of Cameroon'),
            $i['devise_en'] ?? 'Peace – Work – Fatherland',
            mb_strtoupper($i['universite_en'] ?? 'The University of Douala'),
            mb_strtoupper($i['ecole_en'] ?? 'National Higher Polytechnic School of Douala'),
            'P.O. Box : ' . ($i['bp_en'] ?? '2701 Douala'),
            'Email : ' . ($i['email'] ?? 'contact@enspd-udo.cm'),
        ];
        foreach ([[40, $fr], [150, $en]] as [$x, $lignes]) {
            $y = 10;
            foreach ($lignes as $n => $texte) {
                $this->SetFont('Helvetica', $n === 1 ? 'BI' : 'B', 9);
                $this->SetXY($x, $y);
                $this->Cell(107, 4, self::t($texte), 0, 0, 'C');
                $y += 4;
                if ($n === 1 || $n === 2) {
                    $this->Line($x + 46, $y + 0.5, $x + 61, $y + 0.5);
                    $y += 2;
                }
            }
        }
        $this->SetY(40);
    }

    /** @param string[] $sousTitres */
    public function titre(string $departement, string $titre, array $sousTitres = []): void
    {
        $this->AddPage();
        $this->SetFont('Times', 'B', 13);
        $this->Cell(0, 6, self::t('DÉPARTEMENT DE ' . mb_strtoupper($departement)), 0, 1, 'C');
        $this->SetFont('Times', 'B', 15);
        $this->Cell(0, 8, self::t(mb_strtoupper($titre)), 0, 1, 'C');
        $this->SetFont('Times', '', 11);
        foreach ($sousTitres as $s) {
            $this->Cell(0, 5, self::t($s), 0, 1, 'C');
        }
        $this->Ln(3);
    }

    private function ligneTitres(): void
    {
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetFillColor(22, 40, 90);
        $this->SetTextColor(255, 255, 255);
        foreach ($this->colonnes as [$titre, $l]) {
            $this->Cell($l, 9, self::t($titre), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
    }

    /** Découpe un texte pour qu'il tienne dans la largeur (les e-mails longs n'ont pas d'espace). */
    private function couper(string $texte, float $largeur): array
    {
        $lignes = [''];
        $max = $largeur - 2.5;
        foreach (preg_split('/(?<=[\s@._-])/u', $texte) ?: [$texte] as $morceau) {
            $n = count($lignes) - 1;
            if ($this->GetStringWidth(self::t($lignes[$n] . $morceau)) <= $max) {
                $lignes[$n] .= $morceau;
                continue;
            }
            if ($lignes[$n] !== '') {
                $lignes[] = '';
                $n++;
            }
            foreach (mb_str_split($morceau) as $c) {
                if ($this->GetStringWidth(self::t($lignes[$n] . $c)) > $max) {
                    $lignes[] = '';
                    $n++;
                }
                $lignes[$n] .= $c;
            }
        }
        return $lignes;
    }

    /**
     * @param array<int, array{0:string,1:float,2:string}> $colonnes  largeur totale : 277 mm
     * @param array<int, string[]> $lignes
     */
    public function tableau(array $colonnes, array $lignes): void
    {
        $this->colonnes = $colonnes;
        if ($this->GetY() > 180) {
            $this->AddPage();
        }
        $this->ligneTitres();
        $this->dansTableau = true;

        foreach ($lignes as $rang => $ligne) {
            $this->SetFont('Helvetica', '', 10);
            $cellules = [];
            foreach ($colonnes as $k => [, $l]) {
                $cellules[$k] = $this->couper((string) ($ligne[$k] ?? ''), $l);
            }
            $h = max(array_map('count', $cellules)) * 5 + 3;
            if ($this->GetY() + $h > 196) {
                $this->AddPage();
                $this->SetFont('Helvetica', '', 10);
            }
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ($colonnes as $k => [, $l, $align]) {
                $this->SetFillColor(241, 244, 250);
                $this->Rect($x, $y, $l, $h, $rang % 2 ? 'DF' : 'D');
                $haut = $y + ($h - count($cellules[$k]) * 5) / 2;
                foreach ($cellules[$k] as $n => $texte) {
                    $this->SetXY($x, $haut + $n * 5);
                    $this->Cell($l, 5, self::t(trim($texte)), 0, 0, $align);
                }
                $x += $l;
            }
            $this->SetXY($this->lMargin, $y + $h);
        }
        $this->dansTableau = false;
    }

    public function total(string $texte): void
    {
        if ($this->GetY() > 188) {
            $this->AddPage();
        }
        $this->Ln(3);
        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(0, 6, self::t($texte), 0, 1, 'R');
    }
}
