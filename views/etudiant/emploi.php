<?php
/**
 * Espace étudiant : emploi du temps publié, aperçu officiel (format ENSPD) + téléchargement PDF.
 *
 * @var array $profil @var array $documents @var bool $vide @var bool $publie
 */
$e = $documents[0]['e'] ?? null;
$slug = $e ? strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $e['libelle_filiere'])), '-')) : '';
$nomPdf = 'emploi-du-temps-' . ($slug !== '' ? $slug . '-' : '') . 's' . (int) ($e['numero'] ?? $profil['numero_semestre'] ?? 0) . '.pdf';
?>
<section class="ui-hero no-print" data-reveal>
  <p class="ui-hero-kicker">Espace étudiant</p>
  <h2>Mon emploi du temps</h2>
</section>

<?php if (!$publie || (!$documents && !$vide)): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i></span><strong>Aucune publication</strong>Aucun emploi du temps n'est actuellement publié pour votre filière et votre semestre.</div></section>
<?php elseif ($vide): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span><strong>Emploi du temps vide</strong>L'emploi du temps publié ne contient aucune séance.</div></section>
<?php else: ?>
  <?php require VIEW_PATH . '/layouts/partials/edt_document.php'; ?>
<?php endif; ?>
