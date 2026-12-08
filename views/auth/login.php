<?php
use App\Config\Config;
use App\Helpers\Csrf;
$inst = Config::get('app.institution');
?>
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

  <!-- Panneau institutionnel -->
  <section class="relative hidden overflow-hidden bg-navy-900 text-white lg:flex lg:flex-col lg:justify-between lg:p-14">
    <div class="absolute inset-0 opacity-[0.07]" aria-hidden="true"
         style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 72px 56px;"></div>
    <div class="relative flex items-center gap-4">
      <img src="<?= e(asset('images/favicon.svg')) ?>" alt="" class="h-14 w-14">
      <div class="leading-tight">
        <p class="text-lg font-bold"><?= e($inst['sigle']) ?></p>
        <p class="text-sm text-navy-200"><?= e($inst['universite']) ?></p>
      </div>
    </div>

    <div class="relative max-w-lg">
      <p class="mb-3 text-sm font-semibold text-gold-300"><?= e($inst['pays']) ?> · <?= e($inst['devise']) ?></p>
      <h1 class="text-4xl font-extrabold leading-tight">Les emplois du temps, sans conflit de salle ni d'enseignant.</h1>
      <p class="mt-5 text-navy-200">Planifiez, vérifiez et publiez les emplois du temps de chaque filière. Les étudiants sont prévenus dès la publication.</p>
    </div>

    <p class="relative text-xs text-navy-300"><?= e($inst['ecole']) ?></p>
  </section>

  <!-- Formulaire -->
  <section class="flex items-center justify-center px-6 py-12">
    <div class="w-full max-w-md">
      <div class="mb-8 flex items-center gap-3 lg:hidden">
        <img src="<?= e(asset('images/favicon.svg')) ?>" alt="" class="h-11 w-11">
        <p class="font-bold text-navy-900"><?= e(Config::get('app.name')) ?></p>
      </div>

      <h2 class="text-2xl font-bold text-navy-900">Connexion</h2>
      <p class="mt-1 mb-6 text-sm text-slate-500">Utilisez l'identifiant fourni par l'administration.</p>

      <?php require VIEW_PATH . '/layouts/partials/flash.php'; ?>

      <form method="post" action="<?= e(url('login')) ?>" data-validate novalidate class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <?= Csrf::field() ?>

        <div>
          <label for="identifiant" class="mb-1.5 block text-sm font-semibold text-navy-900">Identifiant ou adresse e-mail</label>
          <div class="relative">
            <i class="fa-solid fa-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
            <input id="identifiant" name="identifiant" type="text" required autocomplete="username" autofocus maxlength="150"
                   value="<?= old('identifiant') ?>"
                   class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-3 text-sm focus:border-navy-500 focus:ring-2 focus:ring-gold-300">
          </div>
          <p data-error-for="identifiant" class="mt-1 hidden text-xs text-rose-600">Saisissez votre identifiant.</p>
        </div>

        <div>
          <label for="mot_de_passe" class="mb-1.5 block text-sm font-semibold text-navy-900">Mot de passe</label>
          <div class="relative">
            <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400" aria-hidden="true"></i>
            <input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password" maxlength="200"
                   class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-11 text-sm focus:border-navy-500 focus:ring-2 focus:ring-gold-300">
            <button type="button" data-toggle-password="mot_de_passe" aria-label="Afficher le mot de passe"
                    class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-2 text-slate-400 hover:text-navy-700"><i class="fa-solid fa-eye"></i></button>
          </div>
          <p data-error-for="mot_de_passe" class="mt-1 hidden text-xs text-rose-600">Saisissez votre mot de passe.</p>
        </div>

        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-navy-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-navy-700 focus-visible:ring-2 focus-visible:ring-gold-400">
          <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Se connecter
        </button>
      </form>

      <p class="mt-6 text-center text-xs text-slate-500">Mot de passe oublié ? Demandez une réinitialisation à l'administrateur.</p>
    </div>
  </section>
</div>
