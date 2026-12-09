<?php
/**
 * Formulaire « Programmer / Modifier une séance » : on choisit un jour de la semaine (pas une date).
 * Les jours dont tous les créneaux sont pris sont grisés ; les créneaux déjà pris le sont aussi.
 *
 * @var array $fields $values $errors $occupation $pleins
 */
use App\Helpers\Csrf;

require_once __DIR__ . '/partials/ui.php';
?>
<section class="ui-card ui-reveal" style="--i:0">
    <div class="ui-head">
        <span class="ui-badge gold"><i class="fa-solid fa-chalkboard" aria-hidden="true"></i></span>
        <div>
            <h2 class="ui-title" style="font-size:1.25rem"><?= e($title) ?></h2>
            <?php if (!empty($intro)): ?>
                <p class="ui-sub"><?= e($intro) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <form method="post" action="<?= e($action) ?>" class="ui-form" id="form-seance" novalidate>
        <?= Csrf::field() ?>

        <?php foreach ($fields as $nom => $f): ?>
            <?php
                $val = $values[$nom] ?? '';
                $msg = $errors[$nom] ?? null;
                $msg = is_array($msg) ? implode(' ', $msg) : $msg;
                $cls = 'ui-input' . ($msg ? ' has-error' : '');
            ?>
            <div>
                <label for="<?= e($nom) ?>" class="ui-label">
                    <?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?>
                </label>

                <?php if ($f['type'] === 'multi'): ?>
                    <?php $cochees = array_map('strval', (array) $val); ?>
                    <div class="ui-checks">
                        <?php foreach ($f['options'] as $k => $l): ?>
                            <label class="ui-check">
                                <input type="checkbox" class="ui-sr" name="<?= e($nom) ?>[]" value="<?= e((string) $k) ?>"
                                       <?= in_array((string) $k, $cochees, true) ? 'checked' : '' ?>>
                                <span class="ui-check-body">
                                    <span class="ui-check-txt"><?= e($l) ?></span>
                                    <span class="ui-tick"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($f['type'] === 'select'): ?>
                    <select id="<?= e($nom) ?>" name="<?= e($nom) ?>" class="<?= $cls ?>">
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
                    <input type="time" id="<?= e($nom) ?>" name="<?= e($nom) ?>" value="<?= e(substr((string) $val, 0, 5)) ?>" class="<?= $cls ?>">

                <?php else: ?>
                    <input type="text" id="<?= e($nom) ?>" name="<?= e($nom) ?>" value="<?= e((string) $val) ?>"
                           maxlength="<?= (int) ($f['max'] ?? 255) ?>" class="<?= $cls ?>">
                <?php endif; ?>

                <?php if ($msg): ?>
                    <p class="ui-err"><?= e($msg) ?></p>
                <?php elseif (!empty($f['hint'])): ?>
                    <p class="ui-hint"><?= e($f['hint']) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="ui-actions">
            <button type="submit" class="ui-btn"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><?= e($submit) ?></button>
            <a href="<?= e($cancel) ?>" class="ui-btn ghost">Annuler</a>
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
