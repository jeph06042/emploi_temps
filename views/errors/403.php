<div class="ui-center-page">
  <div class="ui-err-card">
    <span class="ui-err-ico"><i class="fa-solid fa-ban" aria-hidden="true"></i></span>
    <p class="ui-err-code" style="color:#16285a">403</p>
    <h1>Accès refusé</h1>
    <p class="d">Votre compte n'a pas les droits nécessaires pour consulter cette page.</p>
    <a href="<?= e(url(App\Helpers\Auth::check() ? App\Helpers\Auth::dashboardUrl() : 'login')) ?>" class="ui-btn"><i class="fa-solid fa-house" aria-hidden="true"></i>Retour à l'accueil</a>
  </div>
</div>
