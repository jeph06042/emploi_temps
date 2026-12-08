<div class="flex min-h-screen items-center justify-center px-6">
  <div class="max-w-md text-center">
    <span class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-navy-800 text-gold-300"><i class="fa-solid fa-clock-rotate-left text-2xl" aria-hidden="true"></i></span>
    <p class="text-sm font-semibold text-gold-600">Erreur <?= (int) ($code ?? 400) ?></p>
    <h1 class="mt-1 text-2xl font-bold text-navy-900"><?= e($title ?? 'Erreur') ?></h1>
    <p class="mt-2 text-slate-600"><?= ($code ?? 0) === 419 ? 'Le formulaire a expiré ou n\'est pas valide. Rechargez la page et recommencez.' : 'La requête n\'a pas pu aboutir.' ?></p>
    <a href="<?= e(url('login')) ?>" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-700">Retour à la connexion</a>
  </div>
</div>
