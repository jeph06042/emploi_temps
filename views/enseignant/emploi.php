<?php
/**
 * Espace enseignant : mon emploi du temps, aperçu officiel (format ENSPD) + téléchargement PDF.
 * Un document (une page du PDF) par filière / semestre où j'interviens.
 *
 * @var array $documents
 */
$nomPdf = 'mon-emploi-du-temps.pdf';
?>
<section class="ui-hero no-print" data-reveal>
  <p class="ui-hero-kicker">Espace enseignant · Planning personnel</p>
  <h2>Mon emploi du temps</h2>
</section>

<?php if (!$documents): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span><strong>Aucune séance</strong>Aucune séance publiée ne vous est affectée pour le moment.</div></section>
<?php else: ?>
  <?php require VIEW_PATH . '/layouts/partials/edt_document.php'; ?>
<?php endif; ?>
