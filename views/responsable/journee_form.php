<?php
/**
 * Programmer une journée : on choisit le jour, puis le cours du matin et celui de l'après-midi.
 * Chaque créneau déjà occupé ce jour-là est grisé ; un jour entièrement pris est grisé dans la liste.
 *
 * @var array $jours $creneaux $cours $salles $types $enseignants $values $errors $occupation $pleins
 */
use App\Helpers\Csrf;
use App\Helpers\Duree;

require_once __DIR__ . '/partials/ui.php';

$jourChoisi = (string) ($values['jour'] ?? '');
$msg = fn ($k) => isset($errors[$k]) ? (is_array($errors[$k]) ? implode(' ', $errors[$k]) : $errors[$k]) : null;
?>
<section class="ui-card ui-reveal" style="--i:0">
    <div class="ui-head">
        <span class="ui-badge gold"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></span>
        <div>
            <h2 class="ui-title" style="font-size:1.25rem"><?= e($title) ?></h2>
            <p class="ui-sub"><?= e($intro) ?></p>
        </div>
    </div>

    <form method="post" action="<?= e($action) ?>" class="ui-form" id="form-journee" novalidate>
        <?= Csrf::field() ?>

        <div>
            <label for="jour" class="ui-label">Jour *</label>
            <select id="jour" name="jour" class="ui-input <?= ($msg('jour') || $msg('blocs')) ? 'has-error' : '' ?>">
                <option value="">— Choisir un jour —</option>
                <?php foreach ($jours as $n => $nom): ?>
                    <?php $plein = in_array((int) $n, $pleins, true); ?>
                    <option value="<?= (int) $n ?>"
                            <?= $jourChoisi === (string) $n ? 'selected' : '' ?>
                            <?= $plein ? 'disabled style="color:#94a3b8"' : '' ?>>
                        <?= e($nom) ?><?= $plein ? ' — complet' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($m = $msg('jour')): ?><p class="ui-err"><?= e($m) ?></p><?php endif; ?>
            <?php if ($m = $msg('blocs')): ?><p class="ui-err"><?= e($m) ?></p><?php endif; ?>
        </div>

        <?php foreach ($creneaux as $c): ?>
            <?php
                $id = (string) $c['id_creneau'];
                $cle = substr($c['heure_debut'], 0, 5) . '|' . substr($c['heure_fin'], 0, 5);
                $b = (array) ($values['blocs'][$id] ?? []);
                $cochees = array_map('strval', (array) ($b['enseignants'] ?? []));
            ?>
            <fieldset class="ui-block" data-cle="<?= e($cle) ?>">
                <legend>
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <?= e($c['libelle']) ?> · <?= e(Duree::heure($c['heure_debut']) . '-' . Duree::heure($c['heure_fin'])) ?>
                </legend>
                <p data-note class="ui-note" hidden>Ce créneau est déjà occupé ce jour-là.</p>

                <div class="ui-grid two">
                    <div class="ui-span2">
                        <label class="ui-label">Cours</label>
                        <select name="blocs[<?= e($id) ?>][id_cours]" class="ui-input">
                            <option value="">— Aucun cours sur ce créneau —</option>
                            <?php foreach ($cours as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= (string) ($b['id_cours'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ui-label">Salle</label>
                        <select name="blocs[<?= e($id) ?>][id_salle]" class="ui-input">
                            <option value="">— Choisir —</option>
                            <?php foreach ($salles as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= (string) ($b['id_salle'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ui-label">Type de séance</label>
                        <select name="blocs[<?= e($id) ?>][type_seance]" class="ui-input">
                            <?php foreach ($types as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= ((string) ($b['type_seance'] ?? 'CM')) === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ui-span2">
                        <span class="ui-label">Intervenant(s)</span>
                        <div class="ui-checks">
                            <?php foreach ($enseignants as $k => $l): ?>
                                <label class="ui-check">
                                    <input type="checkbox" class="ui-sr" name="blocs[<?= e($id) ?>][enseignants][]" value="<?= e((string) $k) ?>"
                                           <?= in_array((string) $k, $cochees, true) ? 'checked' : '' ?>>
                                    <span class="ui-check-body">
                                        <span class="ui-check-txt"><?= e($l) ?></span>
                                        <span class="ui-tick"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="ui-span2">
                        <label class="ui-label">Libellé libre (facultatif)</label>
                        <input type="text" maxlength="150" name="blocs[<?= e($id) ?>][libelle_seance]" value="<?= e((string) ($b['libelle_seance'] ?? '')) ?>" class="ui-input">
                    </div>
                </div>

                <?php if ($m = $msg('bloc_' . $id)): ?><p class="ui-err" style="margin-top:.8rem"><?= e($m) ?></p><?php endif; ?>
            </fieldset>
        <?php endforeach; ?>

        <div class="ui-actions">
            <button type="submit" class="ui-btn"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Vérifier et enregistrer la journée</button>
            <a href="<?= e($cancel) ?>" class="ui-btn ghost">Annuler</a>
            <a href="<?= e($urlSeance) ?>" class="ui-link" style="margin-left:auto">Programmer une séance isolée</a>
        </div>
    </form>
</section>

<script>
(function () {
    var occ = <?= json_encode((object) $occupation) ?>;   // créneaux déjà pris, par jour
    var jour = document.getElementById('jour');
    var blocs = document.querySelectorAll('#form-journee fieldset[data-cle]');
    if (!jour) return;

    function maj() {
        var pris = occ[jour.value] || [];
        Array.prototype.forEach.call(blocs, function (fs) {
            var occupe = pris.indexOf(fs.getAttribute('data-cle')) !== -1;
            fs.disabled = occupe;                       // un bloc désactivé n'est pas envoyé
            fs.querySelector('[data-note]').hidden = !occupe;
        });
    }
    jour.addEventListener('change', maj);
    maj();
})();
</script>
