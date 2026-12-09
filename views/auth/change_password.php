<?php
use App\Config\Config;
use App\Helpers\Csrf;
$min = (int) Config::get('app.security.password_min_length');
?>
<div class="ui-formwrap" style="max-width:40rem;margin:0 auto">
  <section class="ui-card" data-reveal>
    <div class="ui-head">
      <span class="ui-badge gold"><i class="fa-solid fa-key" aria-hidden="true"></i></span>
      <div>
        <h2 class="ui-title">Définir un nouveau mot de passe</h2>
        <p class="ui-sub">Au moins <?= $min ?> caractères, avec une minuscule, une majuscule et un chiffre.</p>
      </div>
    </div>

    <form method="post" action="<?= e(url('compte/mot-de-passe')) ?>" data-validate data-loading novalidate class="ui-form">
      <?= Csrf::field() ?>

      <?php foreach ([['actuel', 'Mot de passe actuel', 'current-password'], ['nouveau', 'Nouveau mot de passe', 'new-password'], ['confirmation', 'Confirmer le nouveau mot de passe', 'new-password']] as [$id, $label, $auto]): ?>
        <div class="ui-field" data-field>
          <label for="<?= $id ?>" class="ui-label"><?= $label ?></label>
          <div class="ui-iconfield">
            <input id="<?= $id ?>" name="<?= $id ?>" type="password" required autocomplete="<?= $auto ?>" maxlength="200" class="ui-input pr" style="padding-left:.9rem">
            <button type="button" class="eye" data-toggle-password="<?= $id ?>" aria-label="Afficher le mot de passe"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
          </div>
          <?php if ($id === 'nouveau'): ?>
            <div class="ui-pwmeter" aria-hidden="true"><div id="pwd-meter" style="height:100%;width:0;border-radius:999px;transition:width .3s,background .3s"></div></div>
          <?php endif; ?>
          <p class="ui-hint-caps" data-caps hidden><i class="fa-solid fa-arrow-up" aria-hidden="true"></i>Verrouillage majuscules activé</p>
          <p data-error-for="<?= $id ?>" class="ui-err hidden">Ce champ est obligatoire.</p>
        </div>
      <?php endforeach; ?>

      <div class="ui-actions" style="justify-content:flex-end;padding-top:.5rem">
        <button type="submit" class="ui-btn"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Enregistrer le mot de passe</button>
      </div>
    </form>
  </section>
</div>
