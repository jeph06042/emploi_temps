<?php
use App\Config\Config;
use App\Helpers\Auth;
use App\Helpers\Csrf;

$user        = Auth::user();
$espace      = $espace ?: (Auth::espaceParDefaut() ?? 'etudiant');
$menu        = Config::get("menu.$espace", []);
$cheminActif = ltrim(request_path(), '/');
$espaces     = Auth::espaces();
$initiales   = mb_strtoupper(mb_substr($user['nom'] ?? '?', 0, 1));
$inst        = Config::get('app.institution');
?>
<!DOCTYPE html>
<html lang="fr">
<head><?php require VIEW_PATH . '/layouts/partials/head.php'; ?></head>
<body class="app-body font-sans text-slate-800 antialiased">
<a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-gold-400 focus:px-3 focus:py-2 focus:text-navy-900">Aller au contenu</a>

<div class="min-h-screen lg:flex">
  <div id="sidebar-overlay" class="no-print fixed inset-0 z-30 hidden bg-navy-950/60 lg:hidden"></div>

  <!-- Menu latéral -->
  <aside id="sidebar" class="app-side no-print scroll-thin fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col overflow-y-auto bg-navy-900 text-navy-100 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" aria-label="Navigation principale">
    <a href="<?= e(url(Auth::dashboardUrl())) ?>" class="app-brand">
      <img src="<?= e(asset('images/favicon.svg')) ?>" alt="">
      <span class="app-brand-text">
        <strong><?= e(Config::get('app.name')) ?></strong>
        <span><?= e($inst['sigle']) ?> · <?= e($inst['universite']) ?></span>
      </span>
    </a>

    <p class="app-sec"><?= e(Auth::libelleEspace($espace)) ?></p>
    <nav class="flex-1 px-3 pb-4">
      <ul class="space-y-1">
      <?php foreach ($menu as $item):
          if (is_string($item)): ?>
        <li class="app-sub"><?= e($item) ?></li>
      <?php continue; endif;
          [$label, $icon, $route, $ready, $module] = $item;
          $actif = $ready && ($cheminActif === $route || (!str_ends_with($route, 'dashboard') && str_starts_with($cheminActif, $route . '/'))); ?>
        <li>
          <?php if ($ready): ?>
            <a href="<?= e(url($route)) ?>" <?= $actif ? 'aria-current="page"' : '' ?> class="app-link" title="<?= e($label) ?>">
              <span class="app-ico"><i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i></span>
              <span class="app-label"><?= e($label) ?></span>
            </a>
          <?php else: ?>
            <span class="app-link is-off" aria-disabled="true" title="<?= e($label) ?> — disponible au module <?= (int) $module ?>">
              <span class="app-ico"><i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i></span>
              <span class="app-label"><?= e($label) ?></span>
              <span class="app-pill">Module <?= (int) $module ?></span>
            </span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </nav>

    <button type="button" class="app-collapse" data-side-collapse aria-pressed="false" title="Réduire le menu">
      <i class="fa-solid fa-angles-left" aria-hidden="true"></i><span>Réduire le menu</span>
    </button>
  </aside>

  <div class="flex min-w-0 flex-1 flex-col">
    <!-- Barre de navigation -->
    <header class="app-bar no-print sticky top-0 z-20 flex h-16 items-center gap-2 px-3 sm:gap-3 sm:px-6">
      <button id="sidebar-toggle" type="button" class="app-iconbtn" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <div class="min-w-0 flex-1">
        <h1 class="app-title truncate"><?= e($title ?? '') ?></h1>
        <p class="hidden text-xs text-slate-500 sm:block"><?= e(date_fr()) ?></p>
      </div>

      <button type="button" class="app-iconbtn app-search" data-cmdk-open aria-label="Rechercher une page (Ctrl + K)">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span>Rechercher une page…</span><kbd>Ctrl K</kbd>
      </button>

      <?php if (count($espaces) > 1): ?>
      <div class="relative">
        <button type="button" data-menu="espaces" aria-expanded="false" class="app-iconbtn" aria-label="Changer d'espace">
          <i class="fa-solid fa-repeat text-gold-500" aria-hidden="true"></i><span class="hidden lg:inline">Changer d'espace</span>
        </button>
        <div data-menu-panel="espaces" class="app-pop absolute right-0 mt-2 hidden w-64 p-2">
          <?php foreach ($espaces as $esp): ?>
            <a href="<?= e(url("$esp/dashboard")) ?>" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm hover:bg-navy-50 <?= $esp === $espace ? 'font-semibold text-navy-900' : 'text-slate-600' ?>">
              <i class="fa-solid <?= e(Config::get("menu.espaces.$esp.1")) ?> w-5 text-center text-navy-500" aria-hidden="true"></i>
              <?= e(Auth::libelleEspace($esp)) ?>
              <?php if ($esp === $espace): ?><i class="fa-solid fa-check ml-auto text-gold-500"></i><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <button type="button" class="app-iconbtn" data-theme-toggle aria-pressed="false" aria-label="Changer de thème" title="Changer de thème">
        <i class="fa-solid fa-moon ico-moon" aria-hidden="true"></i><i class="fa-solid fa-sun ico-sun" aria-hidden="true"></i>
      </button>

      <?php $nbNotif = \App\Models\Notification::nonLues((int) Auth::id()); ?>
      <a href="<?= e(url($espace . '/notifications')) ?>" data-notif-url="<?= e(url('notifications/compteur')) ?>" id="notif-bell"
         class="app-iconbtn" aria-label="Notifications (<?= $nbNotif ?> non lue(s))">
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        <span id="notif-badge" class="app-badge <?= $nbNotif ? '' : 'hidden' ?>"><?= $nbNotif > 99 ? '99+' : $nbNotif ?></span>
      </a>

      <div class="relative">
        <button type="button" data-menu="utilisateur" aria-expanded="false" class="app-iconbtn" style="padding:0 .35rem" aria-label="Menu du compte">
          <span class="app-avatar"><?= e($initiales) ?></span>
          <span class="hidden text-left leading-tight md:block">
            <span class="block text-sm font-semibold text-navy-900"><?= e($user['nom'] ?? '') ?></span>
            <span class="block text-xs font-medium text-slate-500"><?= e(implode(' · ', array_map(fn($r) => ucfirst(strtolower($r)), Auth::roles()))) ?></span>
          </span>
          <i class="fa-solid fa-chevron-down hidden text-xs text-slate-400 md:inline" aria-hidden="true"></i>
        </button>
        <div data-menu-panel="utilisateur" class="app-pop absolute right-0 mt-2 hidden w-64 p-2">
          <div class="px-3 pb-2 pt-1 md:hidden">
            <p class="text-sm font-bold text-navy-900"><?= e($user['nom'] ?? '') ?></p>
            <p class="text-xs text-slate-500"><?= e(implode(' · ', array_map(fn($r) => ucfirst(strtolower($r)), Auth::roles()))) ?></p>
          </div>
          <a href="<?= e(url('compte/mot-de-passe')) ?>" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-slate-700 hover:bg-navy-50">
            <i class="fa-solid fa-key w-5 text-center text-navy-500" aria-hidden="true"></i>Changer le mot de passe
          </a>
          <form method="post" action="<?= e(url('logout')) ?>" data-confirm="Voulez-vous vraiment fermer votre session ?" data-confirm-label="Se déconnecter">
            <?= Csrf::field() ?>
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-rose-700 hover:bg-rose-50">
              <i class="fa-solid fa-right-from-bracket w-5 text-center" aria-hidden="true"></i>Se déconnecter
            </button>
          </form>
        </div>
      </div>
      <div class="app-progress" id="scroll-progress" aria-hidden="true"></div>
    </header>

    <main id="contenu" class="app-main flex-1 p-4 sm:p-6 lg:p-8">
      <div class="app-wrap">
        <?php require VIEW_PATH . '/layouts/partials/flash.php'; ?>
        <?php require VIEW_PATH . '/layouts/partials/credentials.php'; ?>
        <?= $content ?>
      </div>
    </main>

    <footer class="app-foot no-print px-6 py-4 text-xs text-slate-500">
      <?= e($inst['ecole']) ?> — <?= e($inst['universite']) ?> · <?= e(Config::get('app.name')) ?>
    </footer>
  </div>
</div>

<!-- Fenêtre de confirmation (opérations sensibles) -->
<dialog id="confirm-dialog" class="app-dialog w-[min(92vw,26rem)] rounded-2xl p-0 shadow-2xl" aria-labelledby="confirm-title">
  <div class="p-6">
    <div class="flex items-start gap-4">
      <span class="ui-badge gold" style="width:2.9rem;height:2.9rem;border-radius:50%"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
      <div>
        <h2 id="confirm-title" class="text-base font-bold text-navy-900">Confirmation requise</h2>
        <p id="confirm-message" class="mt-1 text-sm text-slate-600"></p>
      </div>
    </div>
    <div class="mt-6 flex flex-wrap justify-end gap-3">
      <button id="confirm-cancel" type="button" class="ui-btn ghost">Annuler</button>
      <button id="confirm-ok" type="button" class="ui-btn">Confirmer</button>
    </div>
  </div>
</dialog>

<!-- Recherche rapide : Ctrl/Cmd + K ou « / » -->
<dialog id="cmdk" class="app-dialog cmdk" aria-label="Recherche rapide">
  <div class="cmdk-field">
    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
    <input type="text" placeholder="Aller à une page…" autocomplete="off" aria-label="Rechercher une page">
    <kbd class="ui-kbd">Échap</kbd>
  </div>
  <ul class="cmdk-list" role="listbox"></ul>
  <p class="cmdk-none" hidden>Aucune page ne correspond.</p>
  <div class="cmdk-foot">
    <span><kbd class="ui-kbd">↑</kbd> <kbd class="ui-kbd">↓</kbd> naviguer</span>
    <span><kbd class="ui-kbd">Entrée</kbd> ouvrir</span>
  </div>
</dialog>

<?php require VIEW_PATH . '/layouts/partials/scripts.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
