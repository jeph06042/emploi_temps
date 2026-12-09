<?php /** @var array $cours */ ?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace étudiant</p>
  <h2>Mes cours</h2>
  <p class="ui-hero-text">Cours présents dans l'emploi du temps actuellement publié pour votre parcours.</p>
</section>

<?php if (!$cours): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span><strong>Aucun cours disponible</strong>Vérifiez qu'un emploi du temps a été publié pour votre semestre.</div></section>
<?php else: ?>
  <div data-filter-scope>
    <div class="ui-bar">
      <label class="ui-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" data-filter-input placeholder="Rechercher un code ou un intitulé…" aria-label="Rechercher un cours">
        <button type="button" data-filter-clear hidden aria-label="Effacer la recherche"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
      </label>
      <span class="ui-count" data-filter-count aria-live="polite"></span>
    </div>
    <div class="ui-cards">
      <?php foreach ($cours as $i => $c): ?>
        <article class="ui-course" data-filter-row data-reveal style="--i:<?= min($i, 8) ?>">
          <div><span class="ui-code"><?= e($c['code_cours']) ?></span></div>
          <h3><?= e($c['libelle_cours']) ?></h3>
          <div class="vol"><span>Volume horaire</span><b><?= (int) $c['volume_hre'] ?> h</b></div>
          <div class="meta"><span class="ui-pill navy">Semestre <?= (int) $c['numero_semestre'] ?></span></div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="ui-void" data-filter-empty hidden><span class="ic"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i></span><strong>Aucun résultat</strong>Aucun cours ne correspond à votre recherche.</div>
  </div>
<?php endif; ?>
