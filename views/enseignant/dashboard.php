<?php /** @var array $stats */ ?>
<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
  <p class="text-sm font-semibold text-gold-300">Bonjour <?= e(App\Helpers\Auth::user()['nom'] ?? '') ?></p>
  <h2 class="mt-1 text-2xl font-bold">Votre espace enseignant</h2>
  <p class="mt-2 max-w-2xl text-sm text-navy-100">Accédez à votre planning publié, à vos cours attribués et à la gestion de vos disponibilités.</p>
</section>
<div class="grid gap-4 sm:grid-cols-3">
  <?= stat_card('fa-book-open-reader', 'Cours qui vous sont attribués', $stats['cours']) ?>
  <?= stat_card('fa-calendar-week', 'Séances à venir (publiées)', $stats['seances'], 'green') ?>
  <?= stat_card('fa-user-clock', 'Créneaux de disponibilité déclarés', $stats['dispos'], 'gold') ?>
</div>

<div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
  <a href="<?= e(url('enseignant/emploi')) ?>" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-navy-800 hover:border-gold-400"><i class="fa-solid fa-calendar-week mr-2"></i>Mon emploi du temps</a>
  <a href="<?= e(url('enseignant/cours')) ?>" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-navy-800 hover:border-gold-400"><i class="fa-solid fa-book-open-reader mr-2"></i>Mes cours</a>
  <a href="<?= e(url('enseignant/disponibilites')) ?>" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-navy-800 hover:border-gold-400"><i class="fa-solid fa-user-clock mr-2"></i>Mes disponibilités</a>
  <a href="<?= e(url('enseignant/signalements')) ?>" class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-navy-800 hover:border-gold-400"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Signaler un conflit</a>
</div>
