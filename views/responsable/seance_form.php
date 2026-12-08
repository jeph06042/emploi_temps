<?php
/**
 * Formulaire « Programmer / Modifier une séance » : on choisit un jour de la semaine (pas une date).
 * Les jours dont tous les créneaux sont pris sont grisés ; les créneaux déjà pris le sont aussi.
 *
 * @var array $fields $values $errors $occupation $pleins
 */
use App\Helpers\Csrf;

$lab = 'mb-1 block text-sm font-semibold text-navy-900';
$inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-gold-400 focus:outline-none focus:ring-2 focus:ring-gold-300';
?>
<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h2 class="text-xl font-bold text-navy-900"><?= e($title) ?></h2>
    <?php if (!empty($intro)): ?>
        <p class="mt-1 text-sm text-slate-500"><?= e($intro) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e($action) ?>" class="mt-6 space-y-5" id="form-seance" novalidate>
        <?= Csrf::field() ?>

        <?php foreach ($fields as $nom => $f): ?>
            <?php
                $val = $values[$nom] ?? '';
                $msg = $errors[$nom] ?? null;
                $msg = is_array($msg) ? implode(' ', $msg) : $msg;
            ?>
            <div>
                <label for="<?= e($nom) ?>" class="<?= $lab ?>">
                    <?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?>
                </label>

                <?php if ($f['type'] === 'multi'): ?>
                    <?php $cochees = array_map('strval', (array) $val); ?>
                    <div class="grid gap-2 rounded-lg border border-slate-300 p-3 sm:grid-cols-2">
                        <?php foreach ($f['options'] as $k => $l): ?>
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="<?= e($nom) ?>[]" value="<?= e((string) $k) ?>"
                                       <?= in_array((string) $k, $cochees, true) ? 'checked' : '' ?>>
                                <?= e($l) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($f['type'] === 'select'): ?>
                    <select id="<?= e($nom) ?>" name="<?= e($nom) ?>" class="<?= $inp ?>">
                        <?php if ($nom === 'jour' || $nom === 'id_cours'): ?>
                            <option value="">— Choisir —</option>
                        <?php endif; ?>
                        <?php foreach ($f['options'] as $k => $l): ?>
                            <?php $plein = $nom === 'jour' && in_array((int) $k, $pleins, true); ?>
                            <option value="<?= e((string) $k) ?>"
                                    <?= (string) $val === (string) $k ? 'selected' : '' ?>
                                    <?= $plein ? 'disabled style="color:#94a3b8"' : '' ?>>
                                <?= e($l) ?><?= $plein ? ' — complet' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($f['type'] === 'time'): ?>
                    <input type="time" id="<?= e($nom) ?>" name="<?= e($nom) ?>" value="<?= e(substr((string) $val, 0, 5)) ?>" class="<?= $inp ?>">

                <?php else: ?>
                    <input type="text" id="<?= e($nom) ?>" name="<?= e($nom) ?>" value="<?= e((string) $val) ?>"
                           maxlength="<?= (int) ($f['max'] ?? 255) ?>" class="<?= $inp ?>">
                <?php endif; ?>

                <?php if ($msg): ?>
                    <p class="mt-1 text-xs text-rose-600"><?= e($msg) ?></p>
                <?php elseif (!empty($f['hint'])): ?>
                    <p class="mt-1 text-xs text-slate-500"><?= e($f['hint']) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">
                <?= e($submit) ?>
            </button>
            <a href="<?= e($cancel) ?>" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Annuler
            </a>
        </div>
    </form>
</section>

<script>
(function () {
    var occ = <?= json_encode((object) $occupation) ?>;   // {"1":["07:30|11:30"], …} créneaux déjà pris par jour
    var jour = document.getElementById('jour');
    var cr = document.getElementById('id_creneau');
    var deb = document.getElementById('heure_debut');
    var fin = document.getElementById('heure_fin');
    if (!jour || !cr || !deb || !fin) return;

    function appliquer() {
        if (!cr.value) return;
        var p = cr.value.split('|');
        deb.value = p[0];
        fin.value = p[1];
    }

    function maj(forcer) {
        var pris = occ[jour.value] || [];
        Array.prototype.forEach.call(cr.options, function (o) {
            o.textContent = o.textContent.replace(/ — déjà pris$/, '');
            o.disabled = pris.indexOf(o.value) !== -1;
            if (o.disabled) { o.textContent += ' — déjà pris'; }
        });
        var courante = cr.options[cr.selectedIndex];
        if (!courante || courante.disabled) {
            for (var i = 0; i < cr.options.length; i++) {
                if (!cr.options[i].disabled) { cr.selectedIndex = i; forcer = true; break; }
            }
        }
        if (forcer || !deb.value) { appliquer(); }
    }

    jour.addEventListener('change', function () { maj(true); });
    cr.addEventListener('change', appliquer);
    maj(false);
})();
</script>
