<?php
/** @var array $profil @var ?array $emploi @var array $seances */
$joursLib = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$aujourdhui = date('Y-m-d');
$maintenant = time();
$prochaine  = null;
$joursUtil  = [];
foreach ($seances ?: [] as $s) {
    $joursUtil[(int) date('N', strtotime($s['date_seance']))] = true;
    $fin = strtotime($s['date_seance'] . ' ' . $s['heure_fin']);
    $deb = strtotime($s['date_seance'] . ' ' . $s['heure_debut']);
    if ($fin !== false && $deb !== false && $fin >= $maintenant && ($prochaine === null || $deb < $prochaine['_deb'])) {
        $prochaine = $s + ['_deb' => $deb];
    }
}
ksort($joursUtil);
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace étudiant</p>
  <h2>Mon emploi du temps</h2>
  <div class="ui-chips">
    <span class="ui-chip"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><?= e($profil['libelle_formation']) ?></span>
    <span class="ui-chip"><i class="fa-solid fa-sitemap" aria-hidden="true"></i><?= e($profil['libelle_filiere']) ?></span>
    <span class="ui-chip"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>S<?= (int) $profil['numero_semestre'] ?></span>
    <?php if ($emploi): ?><span class="ui-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i><?= e(date('d/m/Y', strtotime($emploi['date_debut']))) ?> → <?= e(date('d/m/Y', strtotime($emploi['date_fin']))) ?> · <?= e($emploi['libelle_annee']) ?></span><?php endif; ?>
  </div>
</section>

<?php if (!$emploi): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i></span><strong>Aucune publication</strong>Aucun emploi du temps n'est actuellement publié pour votre filière et votre semestre.</div></section>
<?php elseif (!$seances): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span><strong>Emploi du temps vide</strong>L'emploi du temps publié ne contient aucune séance.</div></section>
<?php else: ?>

  <?php if ($prochaine): ?>
    <section class="ui-next" data-reveal aria-label="Prochaine séance">
      <span class="ui-badge" style="width:3rem;height:3rem"><i class="fa-solid fa-forward-step" aria-hidden="true"></i></span>
      <div style="min-width:0">
        <p class="k" style="margin:0"><?= $prochaine['date_seance'] === $aujourdhui ? "Prochaine séance · aujourd'hui" : 'Prochaine séance' ?></p>
        <h3><?= e($prochaine['code_cours']) ?> · <?= e($prochaine['libelle_cours']) ?></h3>
        <p style="margin:.2rem 0 0;font-size:.85rem;font-weight:600"><i class="fa-solid fa-door-open" aria-hidden="true"></i> <?= e($prochaine['libelle_salle']) ?><?= !empty($prochaine['enseignants']) ? ' · ' . e($prochaine['enseignants']) : '' ?></p>
      </div>
      <div class="when"><small><?= e($joursLib[(int) date('N', strtotime($prochaine['date_seance']))]) ?> <?= e(date('d/m/Y', strtotime($prochaine['date_seance']))) ?></small><?= e(substr($prochaine['heure_debut'], 0, 5)) ?> – <?= e(substr($prochaine['heure_fin'], 0, 5)) ?></div>
    </section>
  <?php endif; ?>

  <div data-filter-scope>
    <div class="ui-bar">
      <label class="ui-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" data-filter-input placeholder="Rechercher un cours, une salle, un enseignant…" aria-label="Rechercher dans l'emploi du temps">
        <button type="button" data-filter-clear hidden aria-label="Effacer la recherche"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
      </label>
      <span class="ui-count" data-filter-count aria-live="polite"></span>
    </div>
    <div class="ui-chips-bar" style="margin-bottom:1rem" role="group" aria-label="Filtrer par jour">
      <button type="button" class="ui-chipbtn is-on" data-filter-chip="jour" data-value="" aria-pressed="true">Tous les jours</button>
      <?php foreach ($joursUtil as $n => $_): ?>
        <button type="button" class="ui-chipbtn" data-filter-chip="jour" data-value="<?= (int) $n ?>" aria-pressed="false"><?= e($joursLib[$n]) ?></button>
      <?php endforeach; ?>
    </div>

    <section class="ui-card flush" data-reveal>
      <div class="ui-scroll">
        <table class="ui-table">
          <thead><tr><th>Date</th><th>Horaire</th><th>Code</th><th>Cours</th><th>Type</th><th>Salle</th><th>Enseignant(s)</th></tr></thead>
          <tbody>
          <?php foreach ($seances as $s): $est = $s['date_seance'] === $aujourdhui; ?>
            <tr data-filter-row data-jour="<?= (int) date('N', strtotime($s['date_seance'])) ?>" <?= $est ? 'class="is-today"' : '' ?>>
              <td class="main" data-label="Date"><?= e($joursLib[(int) date('N', strtotime($s['date_seance']))]) ?> <small style="display:inline;margin-left:.3rem"><?= e(date('d/m/Y', strtotime($s['date_seance']))) ?></small><?= $est ? ' <span class="ui-pill wait" style="margin-left:.4rem">Aujourd\'hui</span>' : '' ?></td>
              <td data-label="Horaire" style="white-space:nowrap"><?= e(substr($s['heure_debut'], 0, 5)) ?>–<?= e(substr($s['heure_fin'], 0, 5)) ?></td>
              <td data-label="Code"><span class="ui-code"><?= e($s['code_cours']) ?></span></td>
              <td data-label="Cours"><?= e($s['libelle_cours']) ?></td>
              <td data-label="Type"><span class="ui-pill navy"><?= e($s['type_seance']) ?></span></td>
              <td data-label="Salle"><?= e($s['libelle_salle']) ?></td>
              <td data-label="Enseignant(s)"><?= e($s['enseignants'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="ui-void" data-filter-empty hidden><span class="ic"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i></span><strong>Aucun résultat</strong>Aucune séance ne correspond à votre recherche.</div>
    </section>
  </div>
<?php endif; ?>
