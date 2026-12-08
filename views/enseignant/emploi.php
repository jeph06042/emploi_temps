<?php
/**
 * Mon emploi du temps (enseignant) : séances regroupées par filière et par niveau (semestre),
 * chaque groupe étant présenté en grille jour × créneau, comme l'emploi du temps officiel.
 *
 * @var array $seances séances publiées affectées à l'enseignant
 */
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$heure = fn (string $h): string => str_replace(':', 'H', substr($h, 0, 5));

// ---- Regroupement par filière puis par niveau (semestre) ----
$groupes = [];
foreach ($seances as $s) {
    $cle = ($s['libelle_filiere'] ?? '') . '|' . str_pad((string) ($s['semestre'] ?? 0), 2, '0', STR_PAD_LEFT);
    $groupes[$cle]['filiere'] = $s['libelle_filiere'] ?? '';
    $groupes[$cle]['niveau'] = (int) ($s['semestre'] ?? 0);
    $groupes[$cle]['seances'][] = $s;
}
ksort($groupes);

// ---- Filtre « filière / niveau » (sans rechargement de la base : simple tri d'affichage) ----
$choisi = (string) ($_GET['groupe'] ?? '');
$visibles = $choisi !== '' && isset($groupes[$choisi]) ? [$choisi => $groupes[$choisi]] : $groupes;

$volume = function (array $liste): string {
    $sec = 0;
    foreach ($liste as $s) {
        $sec += max(0, strtotime('2000-01-01 ' . $s['heure_fin']) - strtotime('2000-01-01 ' . $s['heure_debut']));
    }
    return rtrim(rtrim(number_format($sec / 3600, 1, ',', ''), '0'), ',') . ' h';
};
?>
<section class="no-print mb-5 rounded-2xl bg-navy-800 p-5 text-white sm:p-7">
    <p class="text-xs font-bold uppercase tracking-wider text-gold-300">Espace enseignant · Planning personnel</p>
    <h2 class="mt-1 text-2xl font-bold">Mon emploi du temps</h2>
    <p class="mt-2 max-w-3xl text-sm text-navy-100">
        Vos séances telles qu'elles figurent dans les emplois du temps publiés, classées par filière et par niveau.
        Les brouillons ne sont pas visibles.
    </p>
</section>

<section class="no-print mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
    <form method="get" class="flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1">
            <label for="groupe" class="block text-sm font-semibold text-navy-900">Filière et niveau</label>
            <select id="groupe" name="groupe" class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm shadow-sm">
                <option value="">Toutes mes filières</option>
                <?php foreach ($groupes as $cle => $g): ?>
                    <option value="<?= e($cle) ?>" <?= $choisi === $cle ? 'selected' : '' ?>>
                        <?= e($g['filiere']) ?> · Semestre <?= (int) $g['niveau'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="rounded-xl bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">Afficher</button>
        <a href="<?= e(url('enseignant/emploi')) ?>" class="px-3 py-2.5 text-sm text-slate-600 hover:underline">Réinitialiser</a>
        <button type="button" onclick="window.print()" class="ml-auto inline-flex items-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <i class="fa-solid fa-print" style="margin-right:.5rem" aria-hidden="true"></i>Imprimer
        </button>
    </form>
</section>

<?php if (!$groupes): ?>
    <p class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
        Aucune séance publiée ne vous est affectée pour le moment.
    </p>
<?php endif; ?>

<?php foreach ($visibles as $g): ?>
    <?php
        // Colonnes : lundi → samedi (dimanche seulement s'il est utilisé)
        $nbJours = array_filter($g['seances'], fn ($s) => (int) date('N', strtotime($s['date_seance'])) === 7) ? 7 : 6;
        // Lignes : un créneau par plage horaire distincte, dans l'ordre
        $lignes = [];
        foreach ($g['seances'] as $s) {
            $lignes[substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5)] = [$s['heure_debut'], $s['heure_fin']];
        }
        ksort($lignes);
        $grille = [];
        foreach ($g['seances'] as $s) {
            $k = substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5);
            $grille[$k][(int) date('N', strtotime($s['date_seance'])) - 1][] = $s;
        }
    ?>
    <section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" style="break-inside:avoid;">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <h3 class="text-lg font-bold text-navy-900"><?= e($g['filiere']) ?></h3>
                <p class="mt-0.5 text-xs text-slate-500">
                    <?= count($g['seances']) ?> séance(s) · <?= e($volume($g['seances'])) ?> par semaine
                </p>
            </div>
            <span class="rounded-full bg-gold-100 px-3 py-1 text-xs font-bold text-gold-700">Niveau · Semestre <?= (int) $g['niveau'] ?></span>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-center text-sm" style="min-width:760px; table-layout:fixed;">
                <thead>
                    <tr class="bg-slate-50 text-xs uppercase text-slate-600">
                        <th class="border-b border-r border-slate-200 p-3" style="width:11%">Horaires</th>
                        <?php for ($i = 0; $i < $nbJours; $i++): ?>
                            <th class="border-b border-r border-slate-200 p-3"><?= e($jours[$i]) ?></th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lignes as $k => [$debut, $fin]): ?>
                        <tr>
                            <td class="border-b border-r border-slate-200 bg-slate-50 p-3 text-xs font-bold text-navy-800" style="white-space:nowrap">
                                <?= e($heure($debut) . '-' . $heure($fin)) ?>
                            </td>
                            <?php for ($i = 0; $i < $nbJours; $i++): ?>
                                <td class="border-b border-r border-slate-200 p-2 align-top">
                                    <?php foreach ($grille[$k][$i] ?? [] as $s): ?>
                                        <div class="mb-2 rounded-lg bg-navy-50 p-2.5 text-xs leading-snug last:mb-0" style="background:#eef3fb">
                                            <p class="font-bold text-navy-900"><?= e($s['code_cours']) ?></p>
                                            <p class="font-semibold uppercase text-slate-700"><?= e($s['libelle_cours']) ?></p>
                                            <p class="mt-1 text-slate-600"><i class="fa-solid fa-door-open" style="margin-right:.25rem" aria-hidden="true"></i><?= e($s['libelle_salle']) ?></p>
                                            <?php if (($s['type_seance'] ?? 'CM') !== 'CM'): ?>
                                                <p class="mt-0.5 italic text-slate-500"><?= e($s['type_seance']) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($s['intervenants']) && strpos((string) $s['intervenants'], ',') !== false): ?>
                                                <p class="mt-1 text-slate-500"><?= e($s['intervenants']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>