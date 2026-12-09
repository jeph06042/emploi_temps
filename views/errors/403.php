<div class="ui-center-page">
  <div class="ui-err-card">
    <span class="ui-err-ico"><i class="fa-solid fa-ban" aria-hidden="true"></i></span>
    <p class="ui-err-code ui-shine-text" style="background-image:linear-gradient(90deg,#16285a,#3a5c9c,#16285a);background-size:220% 100%">403</p>
    <h1>Accès refusé</h1>
    <p class="d">Votre compte n'a pas les droits nécessaires pour consulter cette page.</p>
    <a href="<?= e(url(App\Helpers\Auth::check() ? App\Helpers\Auth::dashboardUrl() : 'login')) ?>" class="ui-btn"><i class="fa-solid fa-house" aria-hidden="true"></i>Retour à l'accueil</a>
  </div>
</div>
