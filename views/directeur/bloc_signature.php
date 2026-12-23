<?php /* À inclure sous la grille officielle. Variable attendue : $v = $workflow->publiee($emploiId) */ ?>
<?php if (!empty($v)): $img = fn($b) => 'data:image/png;base64,' . base64_encode(Securite::dechiffrer($b)); ?>
<div style="text-align:right;margin-top:12px">
  <p>Le Directeur, le <?= date('d/m/Y', strtotime($v['signe_le'])) ?></p>
  <img src="<?= $img($v['image_cachet']) ?>" alt="Cachet" height="90">
  <img src="<?= $img($v['image_signature']) ?>" alt="Signature" height="70">
  <p style="font-size:10px">Vérification : index.php?action=verifier&amp;code=<?= htmlspecialchars($v['code_verif']) ?></p>
</div>
<?php endif ?>
