<?php use App\Helpers\Csrf; /** @var array $seances @var array $signalements */ ?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace enseignant</p>
  <h2>Signaler un conflit</h2>
  <p class="ui-hero-text">Décrivez une anomalie concernant une séance publiée. Le signalement est transmis au responsable pédagogique pour examen.</p>
</section>

<section class="ui-card ui-formwrap" data-reveal>
  <div class="ui-head">
    <span class="ui-badge rose"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
    <div><h3 class="ui-title">Nouveau signalement</h3><p class="ui-sub">Plus la description est précise, plus le traitement sera rapide.</p></div>
  </div>
  <form method="post" action="<?= e(url('enseignant/signalements')) ?>" data-loading class="ui-form">
    <?= Csrf::field() ?>
    <div class="ui-field">
      <label class="ui-label" for="id_seance">Séance concernée <span class="ui-hint" style="display:inline">(facultatif)</span></label>
      <select id="id_seance" name="id_seance"><option value="">Aucune séance précise</option><?php foreach ($seances as $s): ?><option value="<?= (int) $s['id_seance'] ?>"><?= e(date('d/m/Y', strtotime($s['date_seance'])) . ' · ' . substr($s['heure_debut'], 0, 5) . '–' . substr($s['heure_fin'], 0, 5) . ' · ' . $s['code_cours'] . ' · ' . $s['libelle_filiere']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="ui-field">
      <label class="ui-label" for="objet">Objet</label>
      <input id="objet" name="objet" maxlength="120" required value="<?= old('objet') ?>" placeholder="Ex. : chevauchement de deux séances">
    </div>
    <div class="ui-field">
      <label class="ui-label" for="description">Description</label>
      <textarea id="description" name="description" rows="4" maxlength="3000" required placeholder="Précisez les faits constatés et les conséquences…"><?= old('description') ?></textarea>
      <p class="ui-hint"><span id="desc-count">0</span> / 3000 caractères</p>
    </div>
    <div class="ui-actions"><button class="ui-btn" type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Transmettre le signalement</button></div>
  </form>
</section>
<script>
(function () {
  var t = document.getElementById('description'), c = document.getElementById('desc-count');
  if (!t || !c) { return; }
  var m = function () { c.textContent = t.value.length.toLocaleString('fr-FR'); };
  t.addEventListener('input', m); m();
})();
</script>

<section class="ui-card flush" data-reveal>
  <div class="ui-card-head"><h3 class="ui-title">Historique de mes signalements</h3><span class="ui-count"><?= count($signalements) ?> au total</span></div>
  <?php if (!$signalements): ?>
    <div class="ui-void"><span class="ic"><i class="fa-regular fa-flag" aria-hidden="true"></i></span><strong>Aucun signalement</strong>Vous n'avez encore rien transmis.</div>
  <?php else: ?>
    <ul class="ui-rows">
      <?php foreach ($signalements as $sg):
          $st = strtoupper((string) $sg['statut']);
          $ton = (str_contains($st, 'RESOL') || str_contains($st, 'TRAIT') || str_contains($st, 'CLOS')) ? 'ok' : ((str_contains($st, 'COURS') || str_contains($st, 'NOUV') || str_contains($st, 'OUVERT') || str_contains($st, 'ATTENTE')) ? 'wait' : 'mute'); ?>
        <li style="align-items:flex-start">
          <div style="min-width:0;flex:1">
            <p class="t" style="margin:0"><?= e($sg['objet']) ?></p>
            <p class="s" style="margin:.35rem 0 0;white-space:pre-line;color:#475569"><?= e($sg['description']) ?></p>
            <p class="s" style="margin:.4rem 0 0;color:#94a3b8;font-size:.75rem"><?= e(date('d/m/Y à H:i', strtotime($sg['date_creation']))) ?><?= $sg['code_cours'] ? ' · ' . e($sg['code_cours']) . ' · ' . e(date('d/m/Y', strtotime($sg['date_seance']))) : '' ?></p>
          </div>
          <span class="ui-pill <?= $ton ?>"><?= e(str_replace('_', ' ', $sg['statut'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
