<div class="ui-center-page">
  <div class="ui-err-card">
    <span class="ui-err-ico"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
    <p class="ui-err-code" style="color:#16285a"><?= (int) ($code ?? 400) ?></p>
    <h1><?= e($title ?? 'Erreur') ?></h1>
    <p class="d"><?= ($code ?? 0) === 419 ? 'Le formulaire a expiré ou n\'est pas valide. Rechargez la page et recommencez.' : 'La requête n\'a pas pu aboutir.' ?></p>
    <a href="<?= e(url('login')) ?>" class="ui-btn"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Retour à la connexion</a>
  </div>
</div>
