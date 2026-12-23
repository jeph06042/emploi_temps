<?php if (isset($documents)): ?>
  <a href="<?= e(url('directeur/emplois')) ?>" class="ui-btn ghost mb-4"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Retour</a>
  <?php require (glob(VIEW_PATH . '/*/edt_document.php') ?: glob(VIEW_PATH . '/*/*/edt_document.php'))[0]; ?>
<?php elseif (!$liste): ?>
  <p class="rounded-2xl border-2 border-dashed border-slate-300 p-8 text-center text-sm">Aucun emploi du temps publié pour le moment.</p>
<?php else: ?>
  <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
  <?php foreach ($liste as $l): ?>
    <a href="<?= e(url('directeur/emplois/' . $l['id'])) ?>" class="ui-card lift">
      <h2 class="ui-title"><?= e($l['libelle_filiere']) ?></h2>
      <p class="text-sm"><?= e($l['semestre']) ?></p>
      <p class="text-sm">Du <?= e($l['periode']) ?></p>
    </a>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
