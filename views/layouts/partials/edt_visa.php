<?php
/**
 * Bloc de signature : « Le Directeur », cachet + signature, puis son nom sous le cachet.
 * @var array $sceaux  ['cachet' => …, 'signature' => …, 'nom' => …] pour une version signée, sinon []
 */
?>
<div class="edt-signature">
    <div class="edt-visa">
        <div>Le Directeur</div>
        <div class="edt-sceau">
            <?php if (!empty($sceaux['cachet'])): ?><img class="edt-cachet" src="<?= e($sceaux['cachet']) ?>" alt="Cachet"><?php endif; ?>
            <?php if (!empty($sceaux['signature'])): ?><img class="edt-sign" src="<?= e($sceaux['signature']) ?>" alt="Signature"><?php endif; ?>
        </div>
        <?php if (!empty($sceaux['nom'])): ?><div class="edt-nom-directeur"><?= e($sceaux['nom']) ?></div><?php endif; ?>
        <?= $mentionVisa ?? '' ?>
    </div>
</div>
