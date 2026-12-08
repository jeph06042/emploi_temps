<?php
use App\Config\Config;
use App\Helpers\Csrf;
$min = (int) Config::get('app.security.password_min_length');
?>
<div class="mx-auto max-w-xl">
  <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h2 class="text-lg font-bold text-navy-900">Définir un nouveau mot de passe</h2>
    <p class="mt-1 mb-6 text-sm text-slate-500">Au moins <?= $min ?> caractères, avec une minuscule, une majuscule et un chiffre.</p>

    <form method="post" action="<?= e(url('compte/mot-de-passe')) ?>" data-validate novalidate class="space-y-5">
      <?= Csrf::field() ?>

      <?php foreach ([['actuel', 'Mot de passe actuel', 'current-password'], ['nouveau', 'Nouveau mot de passe', 'new-password'], ['confirmation', 'Confirmer le nouveau mot de passe', 'new-password']] as [$id, $label, $auto]): ?>
        <div>
          <label for="<?= $id ?>" class="mb-1.5 block text-sm font-semibold text-navy-900"><?= $label ?></label>
          <div class="relative">
            <input id="<?= $id ?>" name="<?= $id ?>" type="password" required autocomplete="<?= $auto ?>" maxlength="200"
                   class="w-full rounded-lg border border-slate-300 py-2.5 pl-3 pr-11 text-sm focus:border-navy-500 focus:ring-2 focus:ring-gold-300">
            <button type="button" data-toggle-password="<?= $id ?>" aria-label="Afficher le mot de passe" class="absolute right-2 top-1/2 -translate-y-1/2 rounded p-2 text-slate-400 hover:text-navy-700"><i class="fa-solid fa-eye"></i></button>
          </div>
          <?php if ($id === 'nouveau'): ?>
            <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100" aria-hidden="true"><div id="pwd-meter" class="h-1.5 w-0 rounded-full"></div></div>
          <?php endif; ?>
          <p data-error-for="<?= $id ?>" class="mt-1 hidden text-xs text-rose-600">Ce champ est obligatoire.</p>
        </div>
      <?php endforeach; ?>

      <div class="flex justify-end gap-3 pt-2">
        <button type="submit" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-700">Enregistrer le mot de passe</button>
      </div>
    </form>
  </div>
</div>
