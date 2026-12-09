<!DOCTYPE html>
<html lang="fr">
<head><?php require VIEW_PATH . '/layouts/partials/head.php'; ?></head>
<body class="app-body font-sans text-slate-800 antialiased">
<?= $content ?>
<?php require VIEW_PATH . '/layouts/partials/scripts.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
