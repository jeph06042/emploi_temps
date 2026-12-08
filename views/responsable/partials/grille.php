<?php
/**
 * Grille hebdomadaire au format officiel de l'établissement.
 * Les colonnes affichent uniquement les jours, sans dates.
 *
 * @var array $grille résultat de Grille::construire()
 * @var ?string $ajoutUrl URL facultative pour programmer une séance
 */
use App\Helpers\Duree;

$ajoutUrl = $ajoutUrl ?? null;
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
                                        <strong><?= e(implode(' / ', array_column($s['enseignants'], 'label'))) ?></strong><br>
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
                                </div>
                            <?php endforeach; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>
    </tbody>
</table>
