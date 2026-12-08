<!DOCTYPE html>
<html lang="fr">
<head><?php require VIEW_PATH . '/layouts/partials/head.php'; ?></head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
<?= $content ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
