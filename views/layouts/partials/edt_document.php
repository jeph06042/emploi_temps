<?php
/**
 * Document officiel de l'emploi du temps (format ENSPD) : aperçu à l'écran + téléchargement PDF.
 * Partagé par l'espace étudiant et l'espace enseignant ; même rendu que l'aperçu du responsable.
 *
 * @var array  $documents  liste de ['e' => emploi, 'grille' => Grille::construire(), 'bilan' => ?array]
 * @var string $nomPdf     nom du fichier téléchargé
 */
use App\Config\Config;
use App\Helpers\Duree;

$inst = (array) Config::get('app.institution');
$logoGauche = url('assets/images/logo-udo.jpg');
$logoDroite = url('assets/images/logo-enspd.png');

// Cachet et signature : lus chiffrés en base, uniquement pour un emploi signé. Aucune image dans public/.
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
<style>
/* Responsive : la feuille garde sa mise en page A4 paysage (1100 px), elle est mise à l'échelle de l'écran puis zoomable */
.edt-viewport { width: 100%; overflow: auto; touch-action: pan-x pan-y; -webkit-overflow-scrolling: touch; }
.edt-fit { position: relative; margin: 0 auto; }
.edt-stage { width: 1100px; transform-origin: 0 0; }
.edt-document article { min-width: 0; margin-bottom: 2rem; padding: 36px 40px 40px; background: #fff;
    border: 1px solid #e2e8f0; border-radius: .75rem; box-shadow: 0 1px 3px rgba(15, 23, 42, .08); }
.edt-document .edt-table td > div { margin-bottom: .5rem; line-height: 1.25; }
.edt-document .edt-table td > div:last-child { margin-bottom: 0; }
.edt-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1rem; }
.edt-zoom { display: inline-flex; align-items: center; gap: .35rem; }
.edt-zoom output { min-width: 3.2rem; text-align: center; font-weight: 700; font-size: .85rem; }
@media print {
    .edt-viewport { overflow: visible; }
    .edt-fit { width: auto !important; height: auto !important; }
    .edt-stage { width: auto !important; transform: none !important; }
}
.edt-exporting .edt-viewport { overflow: visible !important; }
.edt-exporting .edt-fit { width: auto !important; height: auto !important; }
.edt-exporting .edt-stage { width: auto !important; transform: none !important; }
</style>
<div class="no-print edt-toolbar">
    <div class="edt-zoom" role="group" aria-label="Zoom">
        <button type="button" class="ui-btn ghost" data-zoom="out" aria-label="Dézoomer"><i class="fa-solid fa-magnifying-glass-minus" aria-hidden="true"></i></button>
        <output id="edt-zoom-label" aria-live="polite">100 %</output>
        <button type="button" class="ui-btn ghost" data-zoom="in" aria-label="Zoomer"><i class="fa-solid fa-magnifying-glass-plus" aria-hidden="true"></i></button>
        <button type="button" class="ui-btn ghost" data-zoom="fit"><i class="fa-solid fa-expand" aria-hidden="true"></i><span>Ajuster</span></button>
    </div>
    <button type="button" id="btn-export-pdf" class="ui-btn" data-fichier="<?= e($nomPdf) ?>">
        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
        <span>Télécharger en PDF</span>
    </button>
</div>

<div class="edt-viewport" id="edt-viewport">
<div class="edt-fit" id="edt-fit">
<div class="edt-stage" id="edt-stage">
<div class="edt-document">
<?php foreach ($documents as $element): ?>
    <?php
        $e = $element['e'];
        $grille = $element['grille'];
        $bilan = $element['bilan'];
        ['validation' => $v, 'sceaux' => $sceaux] = \App\Models\Validation::pourVue((int) $e['id']);
        $lienVerif = $sceaux ? url('verifier') . '?code=' . $v['code_verif'] : null;
        $annee = date('Y', strtotime($e['date_debut']));
        $sigleDepart = $e['sigle_depart'] ?? 'GIT';
    ?>
    <article>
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
                <?= !empty($e['date_publication']) ? e(date('d/m/Y', strtotime($e['date_publication']))) : '' ?>
            </span>
        </div>

        <?php
            // Réutilisation du partial existant : aucune modification de sa structure de données.
            $ajoutUrl = null;
            $abregerGrades = true;   // aperçu : Docteur → DR, Professeur → PR (l'éditeur garde les libellés complets)
            require VIEW_PATH . '/responsable/partials/grille.php';
        ?>

        <?php if ($bilan): ?>
        <footer class="edt-bilan">
            <span>Nombre d'EC prévus : <?= str_pad((string) $bilan['prevus'], 2, '0', STR_PAD_LEFT) ?></span>
            <span>Nombres d'EC programmés : <?= str_pad((string) $bilan['programmes'], 2, '0', STR_PAD_LEFT) ?></span>
            <span>Nombres d'EC restants : <?= str_pad((string) $bilan['restants'], 2, '0', STR_PAD_LEFT) ?></span>
        </footer>
        <?php endif; ?>

        <div class="edt-signature">
            Le Directeur
            <div class="edt-sceau">
            <?php if ($sceaux): ?>
                <img class="edt-cachet" src="<?= e($sceaux['cachet']) ?>" alt="Cachet">
                <img class="edt-sign" src="<?= e($sceaux['signature']) ?>" alt="Signature">
            <?php endif; ?>
            </div>
        </div>
        <?php if ($lienVerif): ?>
        <div style="display:flex;align-items:center;gap:10px;font:10px Arial,sans-serif">
            <div data-qr="<?= e($lienVerif) ?>"></div>
            <span>Scannez pour vérifier ce document.<br>Code : <?= e($v['code_verif']) ?></span>
        </div>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>
</div>
</div>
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
            if (window.edtRelayout) { window.edtRelayout(); }
            bouton.disabled = false;
            libelle.textContent = texte;
        }
    });
})();
</script>
<script>
(function () {
    var vp = document.getElementById('edt-viewport'), fit = document.getElementById('edt-fit'),
        stage = document.getElementById('edt-stage'), lbl = document.getElementById('edt-zoom-label');
    if (!vp || !fit || !stage) { return; }
    var NAT = 1100, MIN = 0.2, MAX = 3, scale = 1, auto = true;

    function fitScale() { return Math.min(1, vp.clientWidth / NAT); }
    function apply() {
        stage.style.transform = 'scale(' + scale + ')';
        fit.style.width = (NAT * scale) + 'px';
        fit.style.height = (stage.offsetHeight * scale) + 'px';
        lbl.textContent = Math.round(scale * 100) + ' %';
    }
    function set(s) {
        var ancien = scale, cx = (vp.scrollLeft + vp.clientWidth / 2) / (NAT * ancien), cy = (vp.scrollTop + vp.clientHeight / 2) / (stage.offsetHeight * ancien);
        scale = Math.max(MIN, Math.min(MAX, s));
        apply();
        vp.scrollLeft = cx * NAT * scale - vp.clientWidth / 2;
        vp.scrollTop = cy * stage.offsetHeight * scale - vp.clientHeight / 2;
    }
    function relayout() { if (auto) { scale = fitScale(); } apply(); }
    window.edtRelayout = relayout;

    document.querySelectorAll('[data-zoom]').forEach(function (b) {
        b.addEventListener('click', function () {
            var a = b.getAttribute('data-zoom');
            if (a === 'fit') { auto = true; scale = fitScale(); apply(); vp.scrollLeft = 0; return; }
            auto = false; set(scale * (a === 'in' ? 1.25 : 0.8));
        });
    });

    // Pincement à deux doigts
    var d0 = 0, s0 = 1;
    function dist(t) { return Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY); }
    vp.addEventListener('touchstart', function (ev) { if (ev.touches.length === 2) { d0 = dist(ev.touches); s0 = scale; } }, { passive: true });
    vp.addEventListener('touchmove', function (ev) {
        if (ev.touches.length === 2 && d0) { ev.preventDefault(); auto = false; set(s0 * dist(ev.touches) / d0); }
    }, { passive: false });
    vp.addEventListener('touchend', function () { d0 = 0; }, { passive: true });

    window.addEventListener('resize', relayout);
    window.addEventListener('load', relayout);
    relayout();
})();
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
if (window.QRCode) {
    document.querySelectorAll('[data-qr]').forEach(function (el) {
        new QRCode(el, { text: new URL(el.dataset.qr, location.href).href, width: 80, height: 80 });
    });
    if (window.edtRelayout) { window.edtRelayout(); }
}
</script>
