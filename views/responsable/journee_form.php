<?php
/**
 * Programmer une journée : on choisit le jour, puis le cours du matin et celui de l'après-midi.
 * Chaque créneau déjà occupé ce jour-là est grisé ; un jour entièrement pris est grisé dans la liste.
 *
 * @var array $jours $creneaux $cours $salles $types $enseignants $values $errors $occupation $pleins
 */
use App\Helpers\Csrf;
use App\Helpers\Duree;

$lab = 'mb-1 block text-sm font-semibold text-navy-900';
$inp = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-gold-400 focus:outline-none focus:ring-2 focus:ring-gold-300';
$jourChoisi = (string) ($values['jour'] ?? '');
$msg = fn ($k) => isset($errors[$k]) ? (is_array($errors[$k]) ? implode(' ', $errors[$k]) : $errors[$k]) : null;
?>
<section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h2 class="text-xl font-bold text-navy-900"><?= e($title) ?></h2>
    <p class="mt-1 text-sm text-slate-500"><?= e($intro) ?></p>

    <form method="post" action="<?= e($action) ?>" class="mt-6 space-y-6" id="form-journee" novalidate>
        <?= Csrf::field() ?>

        <div>
            <label for="jour" class="<?= $lab ?>">Jour *</label>
            <select id="jour" name="jour" class="<?= $inp ?>">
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
            <?php if ($m = $msg('jour')): ?><p class="mt-1 text-xs text-rose-600"><?= e($m) ?></p><?php endif; ?>
            <?php if ($m = $msg('blocs')): ?><p class="mt-1 text-xs text-rose-600"><?= e($m) ?></p><?php endif; ?>
        </div>

        <?php foreach ($creneaux as $c): ?>
            <?php
                $id = (string) $c['id_creneau'];
                $cle = substr($c['heure_debut'], 0, 5) . '|' . substr($c['heure_fin'], 0, 5);
                $b = (array) ($values['blocs'][$id] ?? []);
                $cochees = array_map('strval', (array) ($b['enseignants'] ?? []));
            ?>
            <fieldset class="rounded-xl border border-slate-200 p-5" data-cle="<?= e($cle) ?>">
                <legend class="px-2 text-sm font-bold text-navy-900">
                    <?= e($c['libelle']) ?> · <?= e(Duree::heure($c['heure_debut']) . '-' . Duree::heure($c['heure_fin'])) ?>
                </legend>
                <p data-note class="mb-3 hidden text-xs font-semibold text-slate-500">Ce créneau est déjà occupé ce jour-là.</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="<?= $lab ?>">Cours</label>
                        <select name="blocs[<?= e($id) ?>][id_cours]" class="<?= $inp ?>">
                            <option value="">— Aucun cours sur ce créneau —</option>
                            <?php foreach ($cours as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= (string) ($b['id_cours'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="<?= $lab ?>">Salle</label>
                        <select name="blocs[<?= e($id) ?>][id_salle]" class="<?= $inp ?>">
                            <option value="">— Choisir —</option>
                            <?php foreach ($salles as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= (string) ($b['id_salle'] ?? '') === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="<?= $lab ?>">Type de séance</label>
                        <select name="blocs[<?= e($id) ?>][type_seance]" class="<?= $inp ?>">
                            <?php foreach ($types as $k => $l): ?>
                                <option value="<?= e((string) $k) ?>" <?= ((string) ($b['type_seance'] ?? 'CM')) === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="<?= $lab ?>">Intervenant(s)</span>
                        <div class="grid gap-2 rounded-lg border border-slate-300 p-3 sm:grid-cols-2">
                            <?php foreach ($enseignants as $k => $l): ?>
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="blocs[<?= e($id) ?>][enseignants][]" value="<?= e((string) $k) ?>"
                                           <?= in_array((string) $k, $cochees, true) ? 'checked' : '' ?>>
                                    <?= e($l) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="<?= $lab ?>">Libellé libre (facultatif)</label>
                        <input type="text" maxlength="150" name="blocs[<?= e($id) ?>][libelle_seance]" value="<?= e((string) ($b['libelle_seance'] ?? '')) ?>" class="<?= $inp ?>">
                    </div>
                </div>

                <?php if ($m = $msg('bloc_' . $id)): ?><p class="mt-3 text-xs text-rose-600"><?= e($m) ?></p><?php endif; ?>
            </fieldset>
        <?php endforeach; ?>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">
                Vérifier et enregistrer la journée
            </button>
            <a href="<?= e($cancel) ?>" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Annuler</a>
            <a href="<?= e($urlSeance) ?>" class="ml-auto text-sm font-semibold text-navy-700 hover:underline">Programmer une séance isolée</a>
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
            fs.style.opacity = occupe ? '0.5' : '';
            fs.querySelector('[data-note]').classList.toggle('hidden', !occupe);
        });
    }
    jour.addEventListener('change', maj);
    maj();
})();
</script>
