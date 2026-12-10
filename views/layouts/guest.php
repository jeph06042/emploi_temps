<!DOCTYPE html>
<html lang="fr">
<head><?php require VIEW_PATH . '/layouts/partials/head.php'; ?></head>
<body class="app-body font-sans text-slate-800 antialiased">
<button type="button" class="app-iconbtn theme-fab no-print" data-theme-toggle aria-pressed="false" aria-label="Changer de thème" title="Changer de thème">
  <i class="fa-solid fa-moon ico-moon" aria-hidden="true"></i><i class="fa-solid fa-sun ico-sun" aria-hidden="true"></i>
</button>
<?= $content ?>
<?php require VIEW_PATH . '/layouts/partials/scripts.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
