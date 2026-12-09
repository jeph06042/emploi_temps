<div class="ui-center-page">
  <div class="ui-err-card">
    <span class="ui-err-ico"><i class="fa-solid fa-compass" aria-hidden="true"></i></span>
    <p class="ui-err-code" style="color:#16285a">404</p>
    <h1>Page introuvable</h1>
    <p class="d">Cette adresse n'existe pas ou a été déplacée.</p>
    <a href="<?= e(url(App\Helpers\Auth::check() ? App\Helpers\Auth::dashboardUrl() : 'login')) ?>" class="ui-btn"><i class="fa-solid fa-house" aria-hidden="true"></i>Retour à l'accueil</a>
  </div>
</div>
