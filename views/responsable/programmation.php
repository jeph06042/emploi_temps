<?php
use App\Helpers\Csrf;

/** @var array $formations $filieres $semestres $emplois */
require_once __DIR__ . '/partials/ui.php';

$etats = [
    'BROUILLON' => ['Brouillon', 'wait'],
    'PUBLIE'    => ['Publié', 'ok'],
    'ARCHIVE'   => ['Archivé', 'mute'],
];
?>
<section class="ui-hero ui-reveal" style="--i:0">
  <p class="ui-hero-kicker">Responsable pédagogique</p>
  <h2>Gestion des emplois du temps</h2>
  <p class="ui-hero-text">Créez un brouillon par formation, filière et semestre, programmez les séances, contrôlez les conflits puis publiez la grille.</p>
  <div class="ui-chips">
    <span class="ui-chip"><i class="fa-solid fa-calendar-days"></i><?= count($emplois) ?> emploi<?= count($emplois) > 1 ? 's' : '' ?> du temps</span>
  </div>
</section>

<section class="ui-card ui-reveal" style="--i:1">
  <div class="ui-head">
    <span class="ui-badge gold"><i class="fa-solid fa-calendar-plus"></i></span>
    <div>
      <h3 class="ui-title">Créer un nouvel emploi du temps</h3>
      <p class="ui-sub">Un brouillon est créé : vous pourrez le compléter avant de le publier.</p>
    </div>
  </div>

  <form method="post" action="<?= e(url('responsable/programmation')) ?>" class="ui-form">
    <?= Csrf::field() ?>
    <div class="ui-grid three">
      <label class="ui-field"><span class="ui-label">Formation</span>
        <select required name="id_formation" class="ui-input"><?php foreach ($formations as $id => $v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select>
      </label>
      <label class="ui-field"><span class="ui-label">Filière</span>
        <select required name="id_filiere" class="ui-input"><?php foreach ($filieres as $id => $v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select>
      </label>
      <label class="ui-field"><span class="ui-label">Semestre</span>
        <select required name="id_semestre" class="ui-input"><?php foreach ($semestres as $id => $v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select>
      </label>
    </div>
    <div class="ui-grid two">
      <label class="ui-field"><span class="ui-label">Date de début</span>
        <input required type="date" name="date_debut" id="date_debut" class="ui-input">
      </label>
      <label class="ui-field"><span class="ui-label">Date de fin</span>
        <input required type="date" name="date_fin" id="date_fin" class="ui-input">
      </label>
    </div>
    <div class="ui-actions">
      <button class="ui-btn" type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i>Créer le brouillon</button>
    </div>
  </form>
</section>

<section class="ui-card ui-reveal" style="--i:2">
  <div class="ui-head">
    <span class="ui-badge"><i class="fa-solid fa-list"></i></span>
    <div>
      <h3 class="ui-title">Emplois du temps existants</h3>
      <p class="ui-sub">Ouvrez un emploi du temps pour le modifier, l'afficher ou l'archiver.</p>
    </div>
  </div>

  <?php if ($emplois): ?>
  <table class="ui-table">
    <thead>
      <tr><th>Formation / Filière</th><th>Semestre</th><th>Période</th><th>État</th><th>Actions</th></tr>
    </thead>
    <tbody>
    <?php foreach ($emplois as $e): ?>
      <?php [$libelle, $ton] = $etats[$e['statut']] ?? [$e['statut'], 'mute']; ?>
      <tr>
        <td class="main" data-label="Formation"><?= e($e['libelle_formation']) ?><small><?= e($e['libelle_filiere']) ?></small></td>
        <td data-label="Semestre">S<?= e($e['semestre']) ?></td>
        <td data-label="Période"><?= e(date_courte($e['date_debut'])) ?> – <?= e(date_courte($e['date_fin'])) ?></td>
        <td data-label="État"><span class="ui-pill <?= $ton ?>"><?= e($libelle) ?></span></td>
        <td class="actions" data-label="Actions">
          <a class="ui-btn ghost sm" href="<?= e(url('responsable/programmation/' . $e['id_emploi'])) ?>"><i class="fa-solid fa-folder-open" aria-hidden="true"></i>Ouvrir</a>
          <?php if ($e['statut'] === 'PUBLIE'): ?>
            <form method="post" action="<?= e(url('responsable/programmation/' . $e['id_emploi'] . '/archiver')) ?>" data-confirm="Archiver cet emploi du temps ?">
              <?= Csrf::field() ?>
              <button class="ui-btn danger sm" type="submit"><i class="fa-solid fa-box-archive" aria-hidden="true"></i>Archiver</button>
            </form>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="ui-vide">Aucun emploi du temps pour le moment.</p>
  <?php endif ?>
</section>

<script>
(function () {
    // La date de fin ne peut pas précéder la date de début
    var d = document.getElementById('date_debut'), f = document.getElementById('date_fin');
    if (!d || !f) return;
    d.addEventListener('change', function () {
        f.min = d.value;
        if (f.value && f.value < d.value) { f.value = d.value; }
    });
})();
</script>
