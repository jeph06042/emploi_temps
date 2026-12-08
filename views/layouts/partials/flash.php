<?php
$styles = [
    'success' => ['border-emerald-300 bg-emerald-50 text-emerald-800', 'fa-circle-check'],
    'error'   => ['border-rose-300 bg-rose-50 text-rose-800',          'fa-circle-exclamation'],
    'warning' => ['border-gold-300 bg-gold-50 text-gold-700',           'fa-triangle-exclamation'],
    'info'    => ['border-navy-200 bg-navy-50 text-navy-800',           'fa-circle-info'],
];
foreach (App\Helpers\Session::pullFlash() as $f):
    [$cls, $icon] = $styles[$f['type']] ?? $styles['info']; ?>
    <div data-flash="<?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"
         class="mb-4 flex items-start gap-3 rounded-lg border px-4 py-3 text-sm <?= $cls ?>">
        <i class="fa-solid <?= $icon ?> mt-0.5" aria-hidden="true"></i>
        <p class="flex-1"><?= e($f['message']) ?></p>
        <button type="button" data-flash-close class="opacity-60 hover:opacity-100" aria-label="Fermer le message"><i class="fa-solid fa-xmark"></i></button>
    </div>
<?php endforeach; ?>
