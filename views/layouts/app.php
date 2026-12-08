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
<body class="bg-slate-100 font-sans text-slate-800 antialiased">
<a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-gold-400 focus:px-3 focus:py-2 focus:text-navy-900">Aller au contenu</a>

<div class="min-h-screen lg:flex">
  <div id="sidebar-overlay" class="no-print fixed inset-0 z-30 hidden bg-navy-950/60 lg:hidden"></div>

  <!-- Menu latéral -->
  <aside id="sidebar" class="no-print scroll-thin fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col overflow-y-auto bg-navy-900 text-navy-100 transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0" aria-label="Navigation principale">
    <a href="<?= e(url(Auth::dashboardUrl())) ?>" class="flex items-center gap-3 border-b border-white/10 px-6 py-5">
      <img src="<?= e(asset('images/favicon.svg')) ?>" alt="" class="h-10 w-10">
      <span class="leading-tight">
        <span class="block text-base font-bold text-white"><?= e(Config::get('app.name')) ?></span>
        <span class="block text-xs text-gold-300"><?= e($inst['sigle']) ?> · <?= e($inst['universite']) ?></span>
      </span>
    </a>

    <p class="px-6 pb-2 pt-5 text-xs font-semibold text-navy-300"><?= e(Auth::libelleEspace($espace)) ?></p>
    <nav class="flex-1 px-3 pb-6">
      <ul class="space-y-1">
      <?php foreach ($menu as $item):
          if (is_string($item)): ?>
        <li class="px-3 pb-1 pt-4 text-xs font-semibold text-navy-300"><?= e($item) ?></li>
      <?php continue; endif;
          [$label, $icon, $route, $ready, $module] = $item;
          $actif = $ready && ($cheminActif === $route || (!str_ends_with($route, 'dashboard') && str_starts_with($cheminActif, $route . '/'))); ?>
        <li>
          <?php if ($ready): ?>
            <a href="<?= e(url($route)) ?>" <?= $actif ? 'aria-current="page"' : '' ?>
               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition <?= $actif ? 'bg-gold-400 text-navy-900 shadow' : 'text-navy-100 hover:bg-white/10' ?>">
              <i class="fa-solid <?= e($icon) ?> w-5 text-center" aria-hidden="true"></i><?= e($label) ?>
            </a>
          <?php else: ?>
            <span class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-navy-400" aria-disabled="true" title="Disponible au module <?= (int) $module ?>">
              <i class="fa-solid <?= e($icon) ?> w-5 text-center" aria-hidden="true"></i>
              <span class="flex-1"><?= e($label) ?></span>
              <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-semibold text-navy-300">Module <?= (int) $module ?></span>
            </span>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </nav>
  </aside>

  <div class="flex min-w-0 flex-1 flex-col">
    <!-- Barre de navigation -->
    <header class="no-print sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
      <button id="sidebar-toggle" type="button" class="rounded-lg p-2 text-navy-800 hover:bg-slate-100 lg:hidden" aria-label="Ouvrir le menu" aria-controls="sidebar" aria-expanded="false">
        <i class="fa-solid fa-bars text-lg"></i>
      </button>
      <div class="min-w-0 flex-1">
        <h1 class="truncate text-lg font-bold text-navy-900"><?= e($title ?? '') ?></h1>
        <p class="hidden text-xs text-slate-500 sm:block"><?= e(date_fr()) ?></p>
      </div>

      <?php if (count($espaces) > 1): ?>
      <div class="relative">
        <button type="button" data-menu="espaces" aria-expanded="false" class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-navy-800 hover:bg-slate-50">
          <i class="fa-solid fa-repeat text-gold-500" aria-hidden="true"></i><span class="hidden sm:inline">Changer d'espace</span>
        </button>
        <div data-menu-panel="espaces" class="absolute right-0 mt-2 hidden w-64 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
          <?php foreach ($espaces as $esp): ?>
            <a href="<?= e(url("$esp/dashboard")) ?>" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-navy-50 <?= $esp === $espace ? 'font-semibold text-navy-900' : 'text-slate-600' ?>">
              <i class="fa-solid <?= e(Config::get("menu.espaces.$esp.1")) ?> w-5 text-center text-navy-500" aria-hidden="true"></i>
              <?= e(Auth::libelleEspace($esp)) ?>
              <?php if ($esp === $espace): ?><i class="fa-solid fa-check ml-auto text-gold-500"></i><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php $nbNotif = \App\Models\Notification::nonLues((int) Auth::id()); ?>
      <a href="<?= e(url($espace . '/notifications')) ?>" data-notif-url="<?= e(url('notifications/compteur')) ?>" id="notif-bell"
         class="relative rounded-lg p-2.5 text-navy-800 hover:bg-slate-100" aria-label="Notifications (<?= $nbNotif ?> non lue(s))">
        <i class="fa-regular fa-bell text-lg" aria-hidden="true"></i>
        <span id="notif-badge" class="absolute -right-0.5 -top-0.5 min-w-[1.15rem] rounded-full bg-gold-400 px-1 text-center text-[11px] font-bold leading-[1.15rem] text-navy-900 <?= $nbNotif ? '' : 'hidden' ?>"><?= $nbNotif > 99 ? '99+' : $nbNotif ?></span>
      </a>

      <div class="relative">
        <button type="button" data-menu="utilisateur" aria-expanded="false" class="flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-slate-50">
          <span class="flex h-9 w-9 items-center justify-center rounded-full bg-navy-800 text-sm font-bold text-gold-300"><?= e($initiales) ?></span>
          <span class="hidden text-left leading-tight md:block">
            <span class="block text-sm font-semibold text-navy-900"><?= e($user['nom'] ?? '') ?></span>
            <span class="block text-xs text-slate-500"><?= e(implode(' · ', array_map(fn($r) => ucfirst(strtolower($r)), Auth::roles()))) ?></span>
          </span>
          <i class="fa-solid fa-chevron-down text-xs text-slate-400" aria-hidden="true"></i>
        </button>
        <div data-menu-panel="utilisateur" class="absolute right-0 mt-2 hidden w-60 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
          <a href="<?= e(url('compte/mot-de-passe')) ?>" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-navy-50">
            <i class="fa-solid fa-key w-5 text-center text-navy-500" aria-hidden="true"></i>Changer le mot de passe
          </a>
          <form method="post" action="<?= e(url('logout')) ?>" data-confirm="Voulez-vous vraiment fermer votre session ?" data-confirm-label="Se déconnecter">
            <?= Csrf::field() ?>
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50">
              <i class="fa-solid fa-right-from-bracket w-5 text-center" aria-hidden="true"></i>Se déconnecter
            </button>
          </form>
        </div>
      </div>
    </header>

    <main id="contenu" class="flex-1 p-4 sm:p-6 lg:p-8">
      <?php require VIEW_PATH . '/layouts/partials/flash.php'; ?>
      <?php require VIEW_PATH . '/layouts/partials/credentials.php'; ?>
      <?= $content ?>
    </main>

    <footer class="no-print border-t border-slate-200 bg-white px-6 py-4 text-xs text-slate-500">
      <?= e($inst['ecole']) ?> — <?= e($inst['universite']) ?> · <?= e(Config::get('app.name')) ?>
    </footer>
  </div>
</div>

<!-- Fenêtre de confirmation (opérations sensibles) -->
<dialog id="confirm-dialog" class="w-[min(92vw,26rem)] rounded-2xl p-0 shadow-2xl" aria-labelledby="confirm-title">
  <div class="p-6">
    <div class="flex items-start gap-4">
      <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gold-100 text-gold-600"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
      <div>
        <h2 id="confirm-title" class="text-base font-bold text-navy-900">Confirmation requise</h2>
        <p id="confirm-message" class="mt-1 text-sm text-slate-600"></p>
      </div>
    </div>
    <div class="mt-6 flex justify-end gap-3">
      <button id="confirm-cancel" type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler</button>
      <button id="confirm-ok" type="button" class="rounded-lg bg-navy-800 px-4 py-2 text-sm font-semibold text-white hover:bg-navy-700">Confirmer</button>
    </div>
  </div>
</dialog>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
