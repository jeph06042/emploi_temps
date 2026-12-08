<?php
/** Formulaire générique : $title, $intro?, $action, $fields, $values, $errors, $cancel, $submit */
use App\Helpers\Csrf;
use App\Helpers\Form;
?>
<div class="mx-auto max-w-3xl">
  <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h2 class="text-lg font-bold text-navy-900"><?= e($title) ?></h2>
    <?php if (!empty($intro)): ?><p class="mt-1 text-sm text-slate-500"><?= e($intro) ?></p><?php endif; ?>

    <form method="post" action="<?= e($action) ?>" data-validate novalidate class="mt-6">
      <?= Csrf::field() ?>
      <?= Form::champs($fields, $values, $errors) ?>
      <div class="mt-8 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
        <a href="<?= e($cancel) ?>" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler</a>
        <button type="submit" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-700"><?= e($submit) ?></button>
      </div>
    </form>
  </div>
</div>
