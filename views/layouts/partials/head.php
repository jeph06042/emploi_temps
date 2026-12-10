<?php /** @var string $title */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#16294f">
<meta name="color-scheme" content="light dark">
<title><?= e($title ?? 'Accueil') ?> · <?= e(App\Config\Config::get('app.name')) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('images/favicon.svg')) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('vendor/fontawesome/css/all.min.css')) ?>" crossorigin="anonymous" referrerpolicy="no-referrer">

<!-- Tailwind compilé (voir README). Si le CDN de développement est chargé plus bas, cette configuration lui sert. -->
<link rel="stylesheet" href="<?= e(asset('css/tailwind.css')) ?>">
<script>
  window.tailwind = window.tailwind || {};
  tailwind.config = {
    theme: { extend: {
      fontFamily: { sans: ['Montserrat', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      colors: {
        navy: { 50:'#eef2f9',100:'#d9e2f1',200:'#b3c5e3',300:'#86a1cf',400:'#5a7bb8',500:'#3a5c9c',600:'#2b4880',700:'#1f3666',800:'#16294f',900:'#0f1d3a',950:'#0a1428' },
        gold: { 50:'#fdf9ec',100:'#faf0c9',200:'#f5e08f',300:'#eecb54',400:'#e5b52b',500:'#c9971c',600:'#a77616',700:'#845815' }
      }
    } }
  };
</script>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">

<!-- Design system V2 : composants .ui-*, layout .app-*, connexion .auth-* (chargé après app.css pour le compléter) -->
<?php require __DIR__ . '/theme.php'; ?>
