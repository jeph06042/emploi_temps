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

<script>
(() => {
  const cases = [...document.querySelectorAll('input[type="checkbox"][name^="roles"]')];
  const dir = cases.find(c => c.value === 'DIRECTEUR');
  if (!dir) return;
  const pris = <?= json_encode(!empty($directeurPris)) ?>;
  if (pris) dir.checked = false;

  const maj = () => {
    const autre = cases.some(c => c !== dir && c.checked);
    cases.forEach(c => {
      c.disabled = c === dir ? pris || (autre && !dir.checked) : dir.checked && !c.checked;
      (c.closest('label') || c.parentElement).style.opacity = c.disabled ? '.45' : '1';
    });
  };
  cases.forEach(c => c.addEventListener('change', maj));
  maj();
})();
</script>
