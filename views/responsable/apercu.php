<?php
/**
 * Aperçu officiel et impression de l'emploi du temps (format ENSPD).
 * La grille est fournie par le contrôleur et rendue par le partial existant.
 */
use App\Config\Config;
use App\Helpers\Csrf;
use App\Helpers\Duree;

$inst = (array) Config::get('app.institution');
$base = 'responsable/emplois/' . $e['id'];
$statuts = [
    'BROUILLON' => 'Brouillon',
    'PUBLIE' => 'Publié',
    'ARCHIVE' => 'Archivé',
];
$statut = $statuts[$e['statut']] ?? $e['statut'];
$estBrouillon = $e['statut'] === 'BROUILLON';
// Fournis par le contrôleur : $validation (ligne validation_edt ou null)
// et $sceaux = ['cachet' => data URI, 'signature' => data URI] pour une version signée.
$validation = $validation ?? null;
$sceaux = $sceaux ?? [];
$enAttente = $estBrouillon && ($validation['statut'] ?? '') === 'soumis';
$rejete = $estBrouillon && ($validation['statut'] ?? '') === 'rejete';
$signe = $e['statut'] === 'PUBLIE' && ($validation['statut'] ?? '') === 'publie';
$peutSoumettre = $estBrouillon && !$enAttente && (int) ($bilan['programmes'] ?? 0) > 0;
if ($enAttente) { $statut = 'En attente de signature'; }
if ($rejete) { $statut = 'Rejeté'; }
$annee = date('Y', strtotime($e['date_debut']));
$sigleDepart = $e['sigle_depart'] ?? 'GIT';

// Logos : à déposer dans public/assets/images/
$logoGauche = url('assets/images/logo-udo.jpg');
$logoDroite = url('assets/images/logo-enspd.png');

// Cachet et signature : plus aucun fichier public. Affichés uniquement sur une version signée.
$cachet = $signe ? ($sceaux['cachet'] ?? null) : null;
$signatureImg = $signe ? ($sceaux['signature'] ?? null) : null;

// Nom du fichier PDF : emploi-du-temps-<filiere>-s<numero>.pdf
$slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $e['libelle_filiere'])), '-'));
$nomPdf = 'emploi-du-temps-' . ($slug !== '' ? $slug . '-' : '') . 's' . (int) ($e['numero'] ?? 0) . '.pdf';
?>
<style>
/* ===== Document officiel : écran + impression ===== */
.edt-document {
    width: 100%;
    color: #000;
    background: #fff;
    font-family: "Times New Roman", Times, serif;
}

/* --- Bloc d'en-tête (logos + textes + REF) centré, REF sous le logo gauche --- */
.edt-document .edt-bloc-entete {
    width: fit-content;
    max-width: 100%;
    margin: 16px auto 12px;
}

/* --- En-tête institutionnel --- */
.edt-document .edt-entete {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9.5px;
    line-height: 1.3;
    font-weight: 700;
    text-align: center;
}
.edt-document .edt-logo { width: 80px; height: 80px; object-fit: contain; flex: none; }
.edt-document .edt-colonne { flex: 0 1 380px; }
.edt-document .edt-colonne p { margin: 2px 0; }
.edt-document .edt-colonne .edt-trait {
    width: 55px;
    margin: 4px auto;
    border: 0;
    border-top: 1px solid #000;
}
.edt-document .edt-colonne .edt-adresse { margin-top: 10px; }

/* --- Référence + tampon de date --- */
.edt-document .edt-ref {
    margin: 6px 0 0;
    text-align: left;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 9.5px;
    font-weight: 700;
}
.edt-document .edt-titre {
    position: relative;
    margin: 0 0 8px;
    text-align: center;
    line-height: 1.5;
}
.edt-document .edt-titre h2 {
    margin: 0 0 2px;
    font-size: 17px;
    font-weight: 700;
    text-transform: uppercase;
}
.edt-document .edt-titre p {
    margin: 2px 0;
    font-size: 11.5px;
    font-weight: 700;
}
.edt-document .edt-date-publication {
    position: absolute;
    right: 0;
    top: 55%;
    color: #9f1239;
    font-family: "Courier New", monospace;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;
}

/* --- Grille --- */
.edt-document .edt-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    font-family: "Times New Roman", Times, serif;
    font-size: 10.5px;
    font-weight: 700;
    text-align: center;
}
.edt-document .edt-table th,
.edt-document .edt-table td {
    border: 1px solid #000;
    padding: 4px 3px;
    vertical-align: middle;
    overflow-wrap: anywhere;
}
.edt-document .edt-table th {
    background: #e7e6e6;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
}
.edt-document .edt-table .edt-heure {
    width: 9%;
    white-space: nowrap;
    font-weight: 700;
}
.edt-document .edt-table .edt-pause {
    padding: 1px 4px;
    background: #bfbfbf;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0;
}

/* --- Bilan et signature --- */
.edt-document .edt-bilan {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-top: 10px;
    padding: 3px 10px;
    background: #e7e6e6;
    font-size: 11.5px;
    font-style: italic;
    font-weight: 700;
}
.edt-document .edt-signature {
    margin-top: 10px;
    padding-right: 30px;
    text-align: right;
    font-size: 14px;
    font-weight: 700;
}

/* --- Cachet + signature numériques --- */
.edt-document .edt-sceau { position: relative; height: 90px; }
.edt-document .edt-cachet { position: absolute; right: 90px; top: -4px; height: 90px; opacity: .9; }
.edt-document .edt-sign { position: absolute; right: 10px; top: 8px; height: 60px; }

@media print {
    @page { size: A4 landscape; margin: 8mm; }
    body { background: #fff !important; }
    .no-print { display: none !important; }
    .edt-document {
        width: 100%;
        margin: 0;
        padding: 0;
    }
    .edt-document article {
        page-break-after: always;
        break-after: page;
        margin: 0 !important;
        padding: 6mm !important;
        border: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
    }
    .edt-document article:last-child {
        page-break-after: auto;
        break-after: auto;
    }
    .edt-document .edt-table { font-size: 10px; }
    .edt-document .edt-table th,
    .edt-document .edt-table td { padding: 4px 3px; }
    .edt-document .edt-table th,
    .edt-document .edt-bilan,
    .edt-document .edt-pause {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>

<div class="no-print mb-4 flex flex-wrap items-center justify-between gap-3">
    <a href="<?= e(url($base)) ?>"
       class="inline-flex items-center gap-2 text-sm font-semibold text-navy-700 hover:underline">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        Retour à l'éditeur
    </a>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" data-print
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <i class="fa-solid fa-print" aria-hidden="true"></i>
            Imprimer
        </button>

        <button type="button" id="btn-export-pdf" data-fichier="<?= e($nomPdf) ?>"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">
            <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
            <span>Exporter en PDF</span>
        </button>

        <?php if ($peutSoumettre): ?>
            <form method="post"
                  action="<?= e(url("$base/soumettre")) ?>"
                  data-confirm="Envoyer au directeur ? La grille sera verrouillée jusqu'à sa décision."
                  data-confirm-label="Envoyer">
                <?= Csrf::field() ?>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold"
                        style="background:#0a6cff;color:#fff;cursor:pointer;">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    Envoyer au directeur
                </button>
            </form>
        <?php elseif ($e['statut'] === 'PUBLIE'): ?>
            <span class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-700">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                Publié
            </span>
        <?php endif; ?>
    </div>
</div>

<?php if ($e['statut'] !== 'PUBLIE'): ?>
    <p class="no-print mb-4 rounded-lg border border-gold-300 bg-gold-50 px-4 py-3 text-sm text-gold-700">
        <i class="fa-solid fa-triangle-exclamation mr-2" aria-hidden="true"></i>
        Document « <?= e($statut) ?> » :
        <?php if ($enAttente): ?>
            envoyé au directeur, il sera publié dès sa signature.
        <?php elseif ($rejete): ?>
            motif du rejet : <?= e($validation['motif']) ?>
        <?php elseif ($estBrouillon): ?>
            il n’est pas encore visible. Envoyez-le au directeur pour signature.
        <?php else: ?>
            cette version est archivée.
        <?php endif; ?>
    </p>
<?php endif; ?>

<?php if (!$grilles): ?>
    <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
        Aucune séance programmée à afficher.
    </p>
<?php endif; ?>

<div class="edt-document">
<?php foreach ($grilles as $i => $element): ?>
    <?php
        $l = $element['lundi'];
        $grille = $element['grille'];
    ?>
    <article class="mb-8 rounded-xl border border-slate-200 bg-white shadow-sm" style="padding:36px 40px 40px;">
        <div class="edt-bloc-entete">
        <header class="edt-entete">
            <img class="edt-logo" src="<?= e($logoGauche) ?>" alt="Logo Université de Douala">

            <div class="edt-colonne">
                <p><?= e(mb_strtoupper($inst['pays'] ?? 'RÉPUBLIQUE DU CAMEROUN')) ?></p>
                <p><em><?= e($inst['devise'] ?? 'Paix – Travail – Patrie') ?></em></p>
                <hr class="edt-trait">
                <p><?= e(mb_strtoupper($inst['universite'] ?? 'UNIVERSITÉ DE DOUALA')) ?></p>
                <hr class="edt-trait">
                <p><?= e(mb_strtoupper($inst['ecole'] ?? 'ÉCOLE NATIONALE SUPÉRIEURE POLYTECHNIQUE DE DOUALA')) ?></p>
                <div class="edt-adresse">
                    <p><?= e($inst['bp'] ?? 'B.P. 2701 Douala') ?></p>
                    <p>Tél. <?= e($inst['telephone'] ?? '(237) 697 542 240') ?></p>
                    <p>Site web : <?= e($inst['site'] ?? 'www.enspd-udo.cm') ?></p>
                </div>
            </div>

            <div class="edt-colonne">
                <p><?= e(mb_strtoupper($inst['pays_en'] ?? 'REPUBLIC OF CAMEROON')) ?></p>
                <p><em><?= e($inst['devise_en'] ?? 'Peace – Work – Fatherland') ?></em></p>
                <hr class="edt-trait">
                <p><?= e(mb_strtoupper($inst['universite_en'] ?? 'THE UNIVERSITY OF DOUALA')) ?></p>
                <hr class="edt-trait">
                <p><?= e(mb_strtoupper($inst['ecole_en'] ?? 'NATIONAL HIGHER POLYTECHNIC SCHOOL OF DOUALA')) ?></p>
                <div class="edt-adresse">
                    <p>P.O. Box : <?= e($inst['bp_en'] ?? '2701 Douala') ?></p>
                    <p>Phone : <?= e($inst['telephone'] ?? '(237) 697 542 240') ?></p>
                    <p>Email : <?= e($inst['email'] ?? 'contact@enspd-udo.cm') ?></p>
                </div>
            </div>

            <img class="edt-logo" src="<?= e($logoDroite) ?>" alt="Logo ENSPD">
        </header>

        <p class="edt-ref">REF : <?= e($annee) ?> /...../D-ENSPD/DAARC/<?= e($sigleDepart) ?></p>
        </div>

        <div class="edt-titre">
            <h2>Département de <?= e(mb_strtoupper($e['nom_depart'])) ?></h2>
            <p>OPTION : <?= e(mb_strtoupper($e['libelle_filiere'])) ?></p>
            <p>EMPLOI DE TEMPS – PÉRIODE DU
                <?= e(mb_strtoupper(Duree::dateLongue($e['date_debut']))) ?>
                AU <?= e(mb_strtoupper(Duree::dateLongue($e['date_fin']))) ?>
            </p>
            <p><?= e($e['libelle_semestre']) ?> – <?= e($inst['sigle'] ?? 'ENSPD') ?>
                (<?= e($e['libelle_formation']) ?>)
            </p>
            <p>ANNÉE ACADÉMIQUE <?= e($e['libelle_annee']) ?></p>

            <span class="edt-date-publication">
                <?= !empty($e['date_publication'])
                    ? e(date('d/m/Y', strtotime($e['date_publication'])))
                    : e($statut) ?>
            </span>
        </div>

        <?php
            // Réutilisation du partial existant : aucune modification de sa structure de données.
            $ajoutUrl = null;
            $abregerGrades = true;   // aperçu : Docteur → DR, Professeur → PR (l'éditeur garde les libellés complets)
            require VIEW_PATH . '/responsable/partials/grille.php';
        ?>

        <footer class="edt-bilan">
            <span>Nombre d'EC prévus : <?= str_pad((string) $bilan['prevus'], 2, '0', STR_PAD_LEFT) ?></span>
            <span>Nombres d'EC programmés : <?= str_pad((string) $bilan['programmes'], 2, '0', STR_PAD_LEFT) ?></span>
            <span>Nombres d'EC restants : <?= str_pad((string) $bilan['restants'], 2, '0', STR_PAD_LEFT) ?></span>
        </footer>

        <div class="edt-signature">
            Le Directeur
            <?php if ($signe): ?>
                <div style="font-size:11px">Signé le <?= e(date('d/m/Y', strtotime($validation['signe_le']))) ?> · Code : <?= e($validation['code_verif']) ?></div>
            <?php endif; ?>
            <div class="edt-sceau">
                <?php if ($cachet): ?><img class="edt-cachet" src="<?= e($cachet) ?>" alt="Cachet"><?php endif; ?>
                <?php if ($signatureImg): ?><img class="edt-sign" src="<?= e($signatureImg) ?>" alt="Signature"><?php endif; ?>
            </div>
        </div>
    </article>
<?php endforeach; ?>
</div>

<style>
/* Pendant l'export PDF : rendu « feuille » sans cadre ni ombre */
.edt-exporting .edt-document article { border: 0 !important; border-radius: 0 !important; box-shadow: none !important; margin: 0 !important;
    box-sizing: border-box !important; width: 1060px !important; max-width: none !important; padding: 14px 22px 10px !important; }
.edt-exporting .edt-document .edt-bloc-entete { width: 100% !important; margin: 4px auto 8px !important; }
.edt-exporting .edt-document .edt-colonne { flex: 1 1 0 !important; }
.edt-exporting .edt-document .edt-entete { font-size: 12.5px !important; }
.edt-exporting .edt-document .edt-logo { width: 84px !important; height: 84px !important; }
.edt-exporting .edt-document .edt-ref { font-size: 12.5px !important; }
.edt-exporting .edt-document .edt-titre h2 { font-size: 22px !important; }
.edt-exporting .edt-document .edt-titre p { font-size: 15px !important; }
.edt-exporting .edt-document .edt-date-publication { font-size: 13px !important; }
.edt-exporting .edt-document .edt-table { width: 100% !important; font-size: 14px !important; }
.edt-exporting .edt-document .edt-table th { font-size: 15px !important; padding: 6px 4px !important; }
.edt-exporting .edt-document .edt-table td { padding: 6px 4px !important; }
.edt-exporting .edt-document .edt-table .edt-heure { font-size: 14px !important; }
.edt-exporting .edt-document .edt-table .edt-pause { font-size: 13px !important; }
.edt-exporting .edt-document .edt-bilan { font-size: 14px !important; margin-top: 8px !important; }
.edt-exporting .edt-document .edt-signature { font-size: 17px !important; margin-top: 8px !important; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
<script>
(function () {
    var bouton = document.getElementById('btn-export-pdf');
    if (!bouton) { return; }

    bouton.addEventListener('click', async function () {
        var pages = Array.prototype.slice.call(document.querySelectorAll('.edt-document article'));
        if (!pages.length) { return; }
        // Bibliothèques indisponibles (hors ligne, CDN bloqué) : repli sur la boîte d'impression (« Enregistrer en PDF »)
        if (!window.html2canvas || !window.jspdf) { window.print(); return; }

        var libelle = bouton.querySelector('span');
        var texte = libelle.textContent;
        bouton.disabled = true;
        libelle.textContent = 'Génération…';
        document.body.classList.add('edt-exporting');

        try {
            var PDF = window.jspdf.jsPDF;
            var pdf = new PDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
            var L = 297, H = 210, M = 8;

            for (var i = 0; i < pages.length; i++) {
                // Police fixée à 14 px : on élargit la page (donc les colonnes) jusqu'à ce que tout tienne sur l'A4 paysage
                // sans réduction de hauteur, pour que le PDF remplisse toute la largeur.
                var ratio = (H - 2 * M) / (L - 2 * M);
                var largeur = 1100;
                for (; largeur <= 1800; largeur += 50) {
                    pages[i].style.setProperty('width', largeur + 'px', 'important');
                    if (pages[i].offsetHeight / largeur <= ratio) { break; }
                }
                var canvas = await window.html2canvas(pages[i], { scale: 3, backgroundColor: '#ffffff', useCORS: true, windowWidth: largeur + 300,
                    onclone: function (doc) { doc.body.classList.add('edt-exporting'); } });
                var w = L - 2 * M;
                var h = canvas.height * w / canvas.width;
                if (h > H - 2 * M) {            // tient toujours sur une page A4 paysage
                    h = H - 2 * M;
                    w = canvas.width * h / canvas.height;
                }
                if (i > 0) { pdf.addPage(); }
                pdf.addImage(canvas.toDataURL('image/jpeg', 0.95), 'JPEG', (L - w) / 2, M, w, h);
            }
            pdf.save(bouton.dataset.fichier || 'emploi-du-temps.pdf');
        } catch (err) {
            window.print();
        } finally {
            pages.forEach(function (p) { p.style.removeProperty('width'); });
            document.body.classList.remove('edt-exporting');
            bouton.disabled = false;
            libelle.textContent = texte;
        }
    });
})();
</script>
