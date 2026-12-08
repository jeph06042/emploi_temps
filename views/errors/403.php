<div class="flex min-h-screen items-center justify-center px-6">
  <div class="max-w-md text-center">
    <span class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-navy-800 text-gold-300"><i class="fa-solid fa-ban text-2xl" aria-hidden="true"></i></span>
    <p class="text-sm font-semibold text-gold-600">Erreur 403</p>
    <h1 class="mt-1 text-2xl font-bold text-navy-900">Accès refusé</h1>
    <p class="mt-2 text-slate-600">Votre compte n'a pas les droits nécessaires pour consulter cette page.</p>
    <a href="<?= e(url(App\Helpers\Auth::check() ? App\Helpers\Auth::dashboardUrl() : 'login')) ?>" class="mt-6 inline-flex items-center gap-2 rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-700"><i class="fa-solid fa-house" aria-hidden="true"></i>Retour à l'accueil</a>
  </div>
</div>
