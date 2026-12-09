<?php
use App\Helpers\Csrf;
/** @var array $demande @var array $jours @var array $dispos  (affichée côté enseignant) */
$base = 'enseignant/demandes/' . (int) $demande['id_demande'];
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Demande de disponibilité</p>
  <h2><?= e($demande['titre']) ?></h2>
  <p class="ui-hero-text"><?= e($demande['message']) ?></p>
  <div class="ui-chips">
    <span class="ui-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i>Du <?= e(date('d/m/Y', strtotime($demande['periode_debut']))) ?> au <?= e(date('d/m/Y', strtotime($demande['periode_fin']))) ?></span>
    <span class="ui-chip"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>Réponse avant le <?= e(date('d/m/Y', strtotime($demande['date_limite']))) ?></span>
  </div>
</section>

<section class="ui-card ui-formwrap" data-reveal>
  <div class="ui-head">
    <span class="ui-badge green"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
    <div><h3 class="ui-title">Ajouter un créneau</h3><p class="ui-sub">Indiquez quand vous êtes disponible ou non.</p></div>
  </div>
  <form method="post" action="<?= e(url("$base/disponibilites")) ?>" data-loading class="ui-form">
    <?= Csrf::field() ?>
    <div class="ui-grid two">
      <div class="ui-field">
        <label class="ui-label" for="jour">Jour</label>
        <select id="jour" name="jour" required>
          <?php foreach ($jours as $code => $libelle): ?><option value="<?= e($code) ?>"><?= e($libelle) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="ui-field">
        <label class="ui-label" for="type_dispo">Type</label>
        <select id="type_dispo" name="type_dispo" required>
          <option value="DISPONIBLE">Disponible</option>
          <option value="INDISPONIBLE">Indisponible</option>
        </select>
      </div>
      <div class="ui-field">
        <label class="ui-label" for="heure_debut">Début</label>
        <input id="heure_debut" type="time" name="heure_debut" required value="07:30">
      </div>
      <div class="ui-field">
        <label class="ui-label" for="heure_fin">Fin</label>
        <input id="heure_fin" type="time" name="heure_fin" required value="11:30">
      </div>
      <div class="ui-field ui-span2">
        <label class="ui-label" for="commentaire">Commentaire <span class="ui-hint" style="display:inline">(facultatif)</span></label>
        <input id="commentaire" type="text" name="commentaire" maxlength="255">
      </div>
    </div>
    <div class="ui-actions"><button class="ui-btn" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Enregistrer le créneau</button></div>
  </form>
</section>

<section class="ui-card flush" data-reveal>
  <div class="ui-card-head"><h3 class="ui-title">Mes créneaux déclarés</h3><span class="ui-count"><?= count($dispos) ?> créneau<?= count($dispos) > 1 ? 'x' : '' ?></span></div>
  <?php if (!$dispos): ?>
    <div class="ui-void"><span class="ic"><i class="fa-regular fa-clock" aria-hidden="true"></i></span><strong>Aucun créneau</strong>Aucun créneau déclaré.</div>
  <?php else: ?>
    <div class="ui-scroll">
      <table class="ui-table">
        <thead><tr><th>Jour</th><th>Horaire</th><th>État</th><th>Commentaire</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($dispos as $d): ?>
            <tr>
              <td class="main" data-label="Jour"><?= e($jours[$d['jour']] ?? $d['jour']) ?></td>
              <td data-label="Horaire"><?= e(substr($d['heure_debut'], 0, 5)) ?> – <?= e(substr($d['heure_fin'], 0, 5)) ?></td>
              <td data-label="État"><span class="ui-pill <?= $d['type_dispo'] === 'DISPONIBLE' ? 'ok' : 'off' ?>"><?= e($d['type_dispo']) ?></span></td>
              <td data-label="Commentaire"><?= e($d['commentaire'] ?? '—') ?></td>
              <td class="actions">
                <form method="post" action="<?= e(url("$base/disponibilites/" . (int) $d['id_dispo'] . '/supprimer')) ?>" data-confirm="Supprimer ce créneau ?" data-confirm-label="Supprimer">
                  <?= Csrf::field() ?>
                  <button class="ui-icobtn rose" type="submit"><i class="fa-solid fa-trash" aria-hidden="true"></i>Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($demande['date_reponse']): ?>
  <div class="ui-alert ok" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>Réponse envoyée le <?= e(date('d/m/Y à H:i', strtotime($demande['date_reponse']))) ?>.</span></div>
<?php else: ?>
  <form method="post" action="<?= e(url("$base/repondre")) ?>" data-loading>
    <?= Csrf::field() ?>
    <button class="ui-btn gold" type="submit" style="padding:.9rem 1.6rem"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i>Envoyer ma réponse au responsable</button>
    <p class="ui-hint">Le responsable sera prévenu par la cloche, par e-mail et par WhatsApp.</p>
  </form>
<?php endif; ?>
