<?php /** @var array $cours */ ?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace enseignant</p>
  <h2>Mes cours</h2>
  <p class="ui-hero-text">Catalogue des enseignements dont vous êtes titulaire, selon les affectations enregistrées.</p>
</section>

<?php if (!$cours): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i></span><strong>Aucun cours attribué</strong>Aucun cours ne vous est actuellement attribué comme titulaire.</div></section>
<?php else: ?>
  <div data-filter-scope>
    <div class="ui-bar">
      <label class="ui-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" data-filter-input placeholder="Rechercher un cours, une filière…" aria-label="Rechercher un cours">
        <button type="button" data-filter-clear hidden aria-label="Effacer la recherche"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
      </label>
      <span class="ui-count" data-filter-count aria-live="polite"></span>
    </div>
    <section class="ui-card flush" data-reveal>
      <div class="ui-scroll">
        <table class="ui-table">
          <thead><tr><th>Code</th><th>Intitulé</th><th>Formation</th><th>Filières</th><th>Semestre</th><th class="num">Volume horaire</th></tr></thead>
          <tbody>
          <?php foreach ($cours as $c): ?>
            <tr data-filter-row>
              <td class="main" data-label="Code"><span class="ui-code"><?= e($c['code_cours']) ?></span></td>
              <td data-label="Intitulé"><?= e($c['libelle_cours']) ?></td>
              <td data-label="Formation"><?= e($c['libelle_formation']) ?></td>
              <td data-label="Filières"><?= e($c['filieres'] ?? '—') ?></td>
              <td data-label="Semestre"><span class="ui-pill navy">S<?= (int) $c['numero_semestre'] ?></span></td>
              <td class="num" data-label="Volume horaire"><strong><?= (int) $c['volume_hre'] ?> h</strong></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="ui-void" data-filter-empty hidden><span class="ic"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i></span><strong>Aucun résultat</strong>Aucun cours ne correspond à votre recherche.</div>
    </section>
  </div>
<?php endif; ?>
