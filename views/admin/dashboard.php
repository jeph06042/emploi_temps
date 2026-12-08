<?php /** @var array $stats */ ?>
<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
  <p class="text-sm font-semibold text-gold-300">Bonjour <?= e(App\Helpers\Auth::user()['nom'] ?? '') ?></p>
  <h2 class="mt-1 text-2xl font-bold">Vue d'ensemble de la plateforme</h2>
  <p class="mt-2 max-w-2xl text-sm text-navy-100">
    Comptes, structure académique et emplois du temps publiés.
  </p>
</section>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
  <?= stat_card('fa-users', 'Comptes utilisateurs', $stats['comptes']) ?>
  <?= stat_card('fa-user-check', 'Comptes actifs', $stats['actifs'], 'green') ?>
  <?= stat_card('fa-chalkboard-user', 'Enseignants', $stats['enseignants']) ?>
  <?= stat_card('fa-user-graduate', 'Étudiants', $stats['etudiants']) ?>
  <?= stat_card('fa-door-open', 'Salles', $stats['salles'], 'gold') ?>
  <?= stat_card('fa-book-open', 'Cours', $stats['cours'], 'gold') ?>
  <?= stat_card('fa-calendar-check', 'Emplois du temps publiés', $stats['publies'], 'green') ?>
  <?= stat_card('fa-clipboard-list', 'Actions journalisées (24 h)', $stats['actions_24h'], 'rose') ?>
</div>
