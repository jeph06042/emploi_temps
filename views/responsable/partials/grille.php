<?php
/**
 * Grille hebdomadaire au format officiel de l'établissement.
 * Les colonnes affichent uniquement les jours, sans dates.
 *
 * @var array $grille résultat de Grille::construire()
 * @var ?string $ajoutUrl URL facultative pour programmer une séance
 * @var bool $abregerGrades true (aperçu / PDF) : grades abrégés (Docteur → DR, Professeur → PR, …)
 * @var bool $editable true (brouillon) : icônes Modifier / Supprimer sur chaque séance
 */
use App\Helpers\Csrf;
use App\Helpers\Duree;

$ajoutUrl = $ajoutUrl ?? null;
$editable = $editable ?? false;
$abregerGrades = $abregerGrades ?? false;

// Dictionnaire des grades : « libellé complet » => abréviation. Pour ajouter un grade, ajoutez simplement une ligne.
$dictionnaireGrades = [
    'Maître de conférences' => 'MC',
    'Maitre de conferences' => 'MC',
    'Chargé de cours'       => 'CC',
    'Charge de cours'       => 'M.',
    'Professeur'            => 'Pr.',
    'Docteur'               => 'Dr.',
    'Assistant'             => 'ASS',
    'Monsieur'              => 'M.',
    'Madame'                => 'Mme',
];
$abregerLabel = static function (string $label) use ($abregerGrades, $dictionnaireGrades): string {
    if (!$abregerGrades) {
        return $label;
    }
    $motif = '/^(' . implode('|', array_map(static fn ($g) => preg_quote($g, '/'), array_keys($dictionnaireGrades))) . ')(?=\s)/iu';
    return (string) preg_replace_callback($motif, static function (array $m) use ($dictionnaireGrades): string {
        foreach ($dictionnaireGrades as $complet => $abrege) {
            if (mb_strtolower($complet) === mb_strtolower($m[1])) {
                return $abrege;
            }
        }
        return $m[1];
    }, $label);
};
$nbCols = count($grille['jours']) + 1;
?>
<table class="edt-table">
    <thead>
        <tr>
            <th class="edt-heure">HORAIRES</th>

            <?php foreach ($grille['jours'] as $j): ?>
                <th>
                    <?= e(mb_strtoupper($j['nom'])) ?>

                    <?php if ($ajoutUrl): ?>
                        <a
                            href="<?= e($ajoutUrl . '?date=' . $j['date']->format('Y-m-d')) ?>"
                            class="no-print ml-1 text-navy-600 hover:text-gold-600"
                            title="Programmer une séance ce jour-là"
                            aria-label="Programmer une séance le <?= e($j['nom']) ?>"
                        >
                            <i class="fa-solid fa-circle-plus" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </th>
            <?php endforeach; ?>
        </tr>
    </thead>

    <tbody>
        <?php foreach ($grille['lignes'] as $ligne): ?>
            <?php if ($ligne['pause']): ?>
                <tr>
                    <td colspan="<?= $nbCols ?>" class="edt-pause">PAUSE</td>
                </tr>
            <?php else: ?>
                <tr>
                    <td class="edt-heure">
                        <?= e(Duree::heure($ligne['debut']) . '-' . Duree::heure($ligne['fin'])) ?>
                    </td>

                    <?php foreach ($ligne['cellules'] as $seances): ?>
                        <td>
                            <?php foreach ($seances as $s): ?>
                                <div class="mb-2 leading-snug last:mb-0">
                                    <strong><?= e($s['code_cours']) ?></strong><br>
                                    <strong><?= e(mb_strtoupper($s['libelle_cours'])) ?></strong><br>

                                    <?php if (!empty($s['enseignants'])): ?>
                                        <strong><?= e(implode(' / ', array_map($abregerLabel, array_column($s['enseignants'], 'label')))) ?></strong><br>
                                    <?php endif; ?>

                                    <strong>
                                        (<?= e(Duree::format((int) $s['cumul'])) ?>/<?= e(Duree::format((int) $s['volume_hre'] * 3600)) ?>)
                                    </strong><br>

                                    <strong><?= e($s['libelle_salle']) ?></strong>

                                    <?php if ($s['type_seance'] !== 'CM'): ?>
                                        <br>
                                        <em>
                                            <?= e(\App\Models\Planning::TYPES[$s['type_seance']] ?? $s['type_seance']) ?>
                                        </em>
                                    <?php endif; ?>

                                    <?php if ($editable && !empty($s['id_seance'])): ?>
                                        <div class="no-print" style="margin-top:4px;display:flex;justify-content:center;gap:12px;font-size:13px">
                                            <a href="<?= e(url('responsable/seances/' . (int) $s['id_seance'] . '/modifier')) ?>"
                                               title="Modifier cette séance" aria-label="Modifier cette séance" class="text-navy-600 hover:text-gold-600">
                                                <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                            </a>
                                            <form method="post" action="<?= e(url('responsable/seances/' . (int) $s['id_seance'] . '/supprimer')) ?>"
                                                  data-confirm="Supprimer cette séance ?" data-confirm-label="Supprimer" style="display:inline;margin:0">
                                                <?= Csrf::field() ?>
                                                <button type="submit" title="Supprimer cette séance" aria-label="Supprimer cette séance"
                                                        style="background:none;border:0;padding:0;cursor:pointer;color:#be123c">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </tbody>
</table>
