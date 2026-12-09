<?php
/** Formulaire générique : $title, $intro?, $action, $fields, $values, $errors, $cancel, $submit */
use App\Helpers\Csrf;
use App\Helpers\Form;
?>
<div style="max-width:52rem;margin:0 auto">
  <section class="ui-card open ui-formwrap" data-reveal>
    <div class="ui-head">
      <span class="ui-badge gold"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></span>
      <div>
        <h2 class="ui-title"><?= e($title) ?></h2>
        <?php if (!empty($intro)): ?><p class="ui-sub"><?= e($intro) ?></p><?php endif; ?>
      </div>
    </div>

    <form method="post" action="<?= e($action) ?>" data-validate data-loading novalidate>
      <?= Csrf::field() ?>
      <?= Form::champs($fields, $values, $errors) ?>
      <div class="ui-formactions">
        <a href="<?= e($cancel) ?>" class="ui-btn ghost"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Annuler</a>
        <button type="submit" class="ui-btn"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i><?= e($submit) ?></button>
      </div>
    </form>
  </section>
</div>
