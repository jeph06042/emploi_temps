<?php
$styles = [
    'success' => 'fa-circle-check',
    'error'   => 'fa-circle-exclamation',
    'warning' => 'fa-triangle-exclamation',
    'info'    => 'fa-circle-info',
];
foreach (App\Helpers\Session::pullFlash() as $f):
    $icon = $styles[$f['type']] ?? $styles['info']; ?>
    <div data-flash="<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>" class="ui-flash">
        <i class="fa-solid <?= $icon ?> ic" aria-hidden="true"></i>
        <p><?= e($f['message']) ?></p>
        <button type="button" data-flash-close aria-label="Fermer le message"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
<?php endforeach; ?>
