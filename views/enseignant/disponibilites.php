<?php
/**
 * Disponibilités de l'enseignant : le jour, le type et une plage parmi trois choix (matin, après-midi, toute la journée).
 * Les heures sont envoyées dans les champs heure_debut / heure_fin, comme avant : le contrôleur n'a pas à changer.
 *
 * @var array $jours  jours proposés
 * @var array $dispos plages déjà déclarées
 */
use App\Helpers\Csrf;

// Les trois plages proposées (modifiez les heures ici si besoin)
$plages = [
    'MATIN'      => ['label' => 'Matin',            'debut' => '07:30', 'fin' => '11:30'],
    'APRES_MIDI' => ['label' => 'Après-midi',       'debut' => '12:00', 'fin' => '16:00'],
    'JOURNEE'    => ['label' => 'Toute la journée', 'debut' => '07:30', 'fin' => '16:00'],
];
$heure = fn (string $h): string => str_replace(':', 'H', $h);
$plageChoisie = (string) old('plage');

/** Nom lisible d'une plage enregistrée (null si les heures ne correspondent à aucune des trois). */
$nomPlage = function (array $d) use ($plages): ?string {
    foreach ($plages as $p) {
        if ($p['debut'] === substr($d['heure_debut'], 0, 5) && $p['fin'] === substr($d['heure_fin'], 0, 5)) {
            return $p['label'];
        }
    }
    return null;
};

$champ = 'mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm focus:border-gold-400 focus:outline-none focus:ring-2 focus:ring-gold-300';
$libelle = 'block text-sm font-semibold text-navy-900';
?>
<section class="mb-5 rounded-2xl bg-navy-800 p-5 text-white sm:p-7">
    <p class="text-xs font-bold uppercase tracking-wider text-gold-300">Espace enseignant</p>
    <h2 class="mt-1 text-2xl font-bold">Mes disponibilités</h2>
    <p class="mt-2 max-w-3xl text-sm text-navy-100">
        Indiquez, jour par jour, si vous êtes disponible ou indisponible le matin, l'après-midi ou toute la journée.
        Le responsable pédagogique en tient compte lors de la programmation des séances.
    </p>
</section>

<section class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <h3 class="mb-4 font-bold text-navy-900">Ajouter une plage</h3>

    <form method="post" action="<?= e(url('enseignant/disponibilites')) ?>" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" id="form-dispo">
        <?= Csrf::field() ?>

        <div>
            <label for="jour" class="<?= $libelle ?>">Jour</label>
            <select id="jour" name="jour" required class="<?= $champ ?>">
                <option value="">Choisir…</option>
                <?php foreach ($jours as $j): ?>
                    <option value="<?= e($j) ?>" <?= old('jour') === $j ? 'selected' : '' ?>><?= e(ucfirst(mb_strtolower($j))) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="type_dispo" class="<?= $libelle ?>">Type</label>
            <select id="type_dispo" name="type_dispo" required class="<?= $champ ?>">
                <option value="DISPONIBLE" <?= old('type_dispo') !== 'INDISPONIBLE' ? 'selected' : '' ?>>Disponible</option>
                <option value="INDISPONIBLE" <?= old('type_dispo') === 'INDISPONIBLE' ? 'selected' : '' ?>>Indisponible</option>
            </select>
        </div>

        <div class="sm:col-span-2 lg:col-span-1">
            <label for="plage" class="<?= $libelle ?>">Plage horaire</label>
            <select id="plage" name="plage" required class="<?= $champ ?>">
                <option value="">Choisir…</option>
                <?php foreach ($plages as $cle => $p): ?>
                    <option value="<?= e($cle) ?>" <?= $plageChoisie === $cle ? 'selected' : '' ?>>
                        <?= e($p['label']) ?> (<?= e($heure($p['debut'])) ?> – <?= e($heure($p['fin'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <p id="note-journee" hidden class="mt-1.5 text-xs text-slate-500">
                Sur toute la journée, le responsable choisira lui-même l'heure de la séance.
            </p>
        </div>

        <!-- Heures réellement envoyées : remplies automatiquement d'après la plage choisie -->
        <input type="hidden" name="heure_debut" id="heure_debut" value="<?= e((string) old('heure_debut')) ?>">
        <input type="hidden" name="heure_fin" id="heure_fin" value="<?= e((string) old('heure_fin')) ?>">

        <div class="sm:col-span-2">
            <label for="commentaire" class="<?= $libelle ?>">Commentaire <span class="font-normal text-slate-400">(facultatif)</span></label>
            <input id="commentaire" name="commentaire" maxlength="255" value="<?= e((string) old('commentaire')) ?>"
                   placeholder="Ex. : contrainte professionnelle" class="<?= $champ ?>">
        </div>

        <div class="flex items-end sm:col-span-2 lg:col-span-1">
            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-navy-700 sm:w-auto">
                <i class="fa-solid fa-plus" style="margin-right:.5rem" aria-hidden="true"></i>
                Enregistrer la plage
            </button>
        </div>
    </form>
</section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
        <h3 class="font-bold text-navy-900">Mes plages déclarées</h3>
    </div>

    <?php if (!$dispos): ?>
        <p class="p-8 text-center text-sm text-slate-500">Vous n’avez pas encore déclaré de disponibilité.</p>
    <?php else: ?>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($dispos as $d): ?>
                <?php $ok = $d['type_dispo'] === 'DISPONIBLE'; $nom = $nomPlage($d); ?>
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-navy-900"><?= e(ucfirst(mb_strtolower($d['jour']))) ?></span>
                            <span class="text-sm text-slate-600">
                                <?= $nom ? e($nom) . ' · ' : '' ?><?= e($heure(substr($d['heure_debut'], 0, 5))) ?> – <?= e($heure(substr($d['heure_fin'], 0, 5))) ?>
                            </span>
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold <?= $ok ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                                <?= $ok ? 'Disponible' : 'Indisponible' ?>
                            </span>
                        </p>
                        <?php if ($d['commentaire']): ?>
                            <p class="mt-1 text-xs text-slate-500"><?= e($d['commentaire']) ?></p>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?= e(url('enseignant/disponibilites/' . $d['id_dispo'] . '/supprimer')) ?>"
                          data-confirm="Supprimer cette plage horaire ?">
                        <?= Csrf::field() ?>
                        <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                            <i class="fa-solid fa-trash" style="margin-right:.25rem" aria-hidden="true"></i>Supprimer
                        </button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<script>
(function () {
    var plages = <?= json_encode($plages, JSON_UNESCAPED_UNICODE) ?>;
    var sel = document.getElementById('plage');
    var deb = document.getElementById('heure_debut');
    var fin = document.getElementById('heure_fin');
    var note = document.getElementById('note-journee');
    if (!sel) return;

    function maj() {
        var p = plages[sel.value];
        deb.value = p ? p.debut : '';
        fin.value = p ? p.fin : '';
        note.hidden = sel.value !== 'JOURNEE';
    }
    sel.addEventListener('change', maj);
    maj();
})();
</script>
