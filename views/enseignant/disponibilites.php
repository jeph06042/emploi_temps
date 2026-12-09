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
    'MATIN'      => ['label' => 'Matin',            'debut' => '07:30', 'fin' => '11:30', 'icon' => 'fa-sun'],
    'APRES_MIDI' => ['label' => 'Après-midi',       'debut' => '12:00', 'fin' => '16:00', 'icon' => 'fa-cloud-sun'],
    'JOURNEE'    => ['label' => 'Toute la journée', 'debut' => '07:30', 'fin' => '16:00', 'icon' => 'fa-calendar-day'],
];
$heure = fn (string $h): string => str_replace(':', 'H', $h);
$plageChoisie = (string) old('plage');
$typeChoisi   = old('type_dispo') === 'INDISPONIBLE' ? 'INDISPONIBLE' : 'DISPONIBLE';

/** Nom lisible d'une plage enregistrée (null si les heures ne correspondent à aucune des trois). */
$nomPlage = function (array $d) use ($plages): ?string {
    foreach ($plages as $p) {
        if ($p['debut'] === substr($d['heure_debut'], 0, 5) && $p['fin'] === substr($d['heure_fin'], 0, 5)) {
            return $p['label'];
        }
    }
    return null;
};
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace enseignant</p>
  <h2>Mes disponibilités</h2>
  <p class="ui-hero-text">
    Indiquez, jour par jour, si vous êtes disponible ou indisponible le matin, l'après-midi ou toute la journée.
    Le responsable pédagogique en tient compte lors de la programmation des séances.
  </p>
</section>

<section class="ui-card ui-formwrap" data-reveal>
  <div class="ui-head">
    <span class="ui-badge green"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
    <div><h3 class="ui-title">Ajouter une plage</h3><p class="ui-sub">Trois choix suffisent : matin, après-midi ou toute la journée.</p></div>
  </div>

  <form method="post" action="<?= e(url('enseignant/disponibilites')) ?>" id="form-dispo" data-loading class="ui-form">
    <?= Csrf::field() ?>

    <div class="ui-grid two">
      <div class="ui-field">
        <label for="jour" class="ui-label">Jour</label>
        <select id="jour" name="jour" required>
          <option value="">Choisir…</option>
          <?php foreach ($jours as $j): ?>
            <option value="<?= e($j) ?>" <?= old('jour') === $j ? 'selected' : '' ?>><?= e(ucfirst(mb_strtolower($j))) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="ui-field">
        <span class="ui-label" id="lbl-type">Type</span>
        <div class="ui-toggle" role="radiogroup" aria-labelledby="lbl-type">
          <label><input type="radio" name="type_dispo" value="DISPONIBLE" <?= $typeChoisi === 'DISPONIBLE' ? 'checked' : '' ?> required><span class="ok"><i class="fa-solid fa-check" aria-hidden="true"></i> Disponible</span></label>
          <label><input type="radio" name="type_dispo" value="INDISPONIBLE" <?= $typeChoisi === 'INDISPONIBLE' ? 'checked' : '' ?>><span class="no"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Indisponible</span></label>
        </div>
      </div>
    </div>

    <div class="ui-field">
      <span class="ui-label" id="lbl-plage">Plage horaire</span>
      <div class="ui-seg" role="radiogroup" aria-labelledby="lbl-plage">
        <?php foreach ($plages as $cle => $p): ?>
          <label>
            <input type="radio" name="plage" value="<?= e($cle) ?>" <?= $plageChoisie === $cle ? 'checked' : '' ?> required>
            <span class="b"><strong><i class="fa-solid <?= e($p['icon']) ?>" aria-hidden="true" style="margin-right:.4rem;color:#c9971c"></i><?= e($p['label']) ?></strong><span><?= e($heure($p['debut'])) ?> – <?= e($heure($p['fin'])) ?></span></span>
          </label>
        <?php endforeach; ?>
      </div>
      <p id="note-journee" hidden class="ui-hint">Sur toute la journée, le responsable choisira lui-même l'heure de la séance.</p>
    </div>

    <!-- Heures réellement envoyées : remplies automatiquement d'après la plage choisie -->
    <input type="hidden" name="heure_debut" id="heure_debut" value="<?= e((string) old('heure_debut')) ?>">
    <input type="hidden" name="heure_fin" id="heure_fin" value="<?= e((string) old('heure_fin')) ?>">

    <div class="ui-field">
      <label for="commentaire" class="ui-label">Commentaire <span class="ui-hint" style="display:inline">(facultatif)</span></label>
      <input id="commentaire" name="commentaire" maxlength="255" value="<?= e((string) old('commentaire')) ?>" placeholder="Ex. : contrainte professionnelle">
    </div>

    <div class="ui-actions"><button type="submit" class="ui-btn"><i class="fa-solid fa-plus" aria-hidden="true"></i>Enregistrer la plage</button></div>
  </form>
</section>

<section class="ui-card flush" data-reveal>
  <div class="ui-card-head"><h3 class="ui-title">Mes plages déclarées</h3><span class="ui-count"><?= count($dispos) ?> plage<?= count($dispos) > 1 ? 's' : '' ?></span></div>

  <?php if (!$dispos): ?>
    <div class="ui-void"><span class="ic"><i class="fa-regular fa-clock" aria-hidden="true"></i></span><strong>Rien de déclaré</strong>Vous n’avez pas encore déclaré de disponibilité.</div>
  <?php else: ?>
    <ul class="ui-rows">
      <?php foreach ($dispos as $d): ?>
        <?php $ok = $d['type_dispo'] === 'DISPONIBLE'; $nom = $nomPlage($d); ?>
        <li>
          <div style="min-width:0">
            <p style="margin:0;display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
              <span class="t"><?= e(ucfirst(mb_strtolower($d['jour']))) ?></span>
              <span class="s"><?= $nom ? e($nom) . ' · ' : '' ?><?= e($heure(substr($d['heure_debut'], 0, 5))) ?> – <?= e($heure(substr($d['heure_fin'], 0, 5))) ?></span>
              <span class="ui-pill <?= $ok ? 'ok' : 'off' ?>"><?= $ok ? 'Disponible' : 'Indisponible' ?></span>
            </p>
            <?php if ($d['commentaire']): ?><p class="s" style="margin:.3rem 0 0"><?= e($d['commentaire']) ?></p><?php endif; ?>
          </div>

          <form method="post" action="<?= e(url('enseignant/disponibilites/' . $d['id_dispo'] . '/supprimer')) ?>" data-confirm="Supprimer cette plage horaire ?">
            <?= Csrf::field() ?>
            <button type="submit" class="ui-icobtn rose"><i class="fa-solid fa-trash" aria-hidden="true"></i>Supprimer</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<script>
(function () {
    var plages = <?= json_encode($plages, JSON_UNESCAPED_UNICODE) ?>;
    var radios = document.querySelectorAll('#form-dispo input[name="plage"]');
    var deb = document.getElementById('heure_debut');
    var fin = document.getElementById('heure_fin');
    var note = document.getElementById('note-journee');
    if (!radios.length) return;

    function maj() {
        var cle = '';
        for (var i = 0; i < radios.length; i++) { if (radios[i].checked) { cle = radios[i].value; } }
        var p = plages[cle];
        deb.value = p ? p.debut : '';
        fin.value = p ? p.fin : '';
        note.hidden = cle !== 'JOURNEE';
    }
    for (var i = 0; i < radios.length; i++) { radios[i].addEventListener('change', maj); }
    maj();
})();
</script>
