<?php /** @var array $stats */ ?>
<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
  <p class="text-sm font-semibold text-gold-300">Responsable pédagogique</p>
  <h2 class="mt-1 text-2xl font-bold">Planification académique</h2>
  <p class="mt-2 max-w-2xl text-sm text-navy-100">Créez, programmez, vérifiez et publiez les emplois du temps.</p>
</section>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
  <?= stat_card('fa-pen-ruler', 'Brouillons en cours', $stats['brouillons'], 'gold') ?>
  <?= stat_card('fa-calendar-check', 'Emplois publiés', $stats['publies'], 'green') ?>
  <?= stat_card('fa-box-archive', 'Emplois archivés', $stats['archives']) ?>
  <?= stat_card('fa-chalkboard-user', 'Enseignants', $stats['enseignants']) ?>
  <?= stat_card('fa-door-open', 'Salles', $stats['salles']) ?>
  <?= stat_card('fa-book-open', 'Cours', $stats['cours']) ?>
</div>
<div class="mt-6 flex flex-wrap gap-3">
  <a href="<?= e(url('responsable/emplois/nouveau')) ?>" class="inline-flex items-center gap-2 rounded-lg bg-navy-800 px-5 py-3 text-sm font-bold text-white hover:bg-navy-700"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>Nouvel emploi du temps</a>
  <a href="<?= e(url('responsable/emplois')) ?>" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-navy-800 hover:bg-slate-50"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i>Voir les emplois du temps</a>
</div>
