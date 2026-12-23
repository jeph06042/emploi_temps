<?php
/* Adaptez à votre helper Session : lecture des messages flash. */
foreach ((array) ($_SESSION['flash'] ?? []) as $type => $m): ?>
    <p class="info" role="status"><?= e(is_array($m) ? implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : (string) $x, $m)) : (string) $m) ?></p>
<?php endforeach; unset($_SESSION['flash']); ?>
