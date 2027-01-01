<?php
use App\Helpers\Csrf;
/** @var array $signalements @var bool $unique */
$jours    = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$statuts  = ['NOUVEAU' => ['Nouveau', 'wait'], 'EN_COURS' => ['En cours', 'wait'], 'TRAITE' => ['Traité', 'ok'], 'REJETE' => ['Rejeté', 'mute']];
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace responsable</p>
  <h2><?= $unique ? 'Détail du signalement' : 'Signalements des enseignants' ?></h2>
</section>

<?php if ($unique): ?><p><a class="ui-link" href="<?= e(url('responsable/signalements')) ?>">Tous les signalements</a></p><?php endif; ?>

<?php if (!$signalements): ?>
  <section class="ui-card"><div class="ui-void"><strong>Aucun signalement</strong>Les enseignants n'ont rien transmis.</div></section>
<?php endif; ?>

<?php foreach ($signalements as $s): [$libelle, $ton] = $statuts[$s['statut']] ?? [$s['statut'], 'mute']; ?>
  <section class="ui-card" style="margin-bottom:1rem;overflow-wrap:anywhere">
    <div class="ui-head" style="flex-wrap:wrap">
      <div><h3 class="ui-title"><?= e($s['objet']) ?></h3></div>
      <span class="ui-pill <?= $ton ?>" style="margin-left:auto"><?= e($libelle) ?></span>
    </div>
    <p><strong><?= e($s['prenom'] . ' ' . $s['nom']) ?></strong> · <?= e(date('d/m/Y à H:i', strtotime($s['date_creation']))) ?></p>

    <?php if (!$unique): ?>
      <a class="ui-btn sm" href="<?= e(url('responsable/signalements/' . (int) $s['id_signalement'])) ?>">Voir le détail</a>
    <?php else: ?>
      <p style="color:var(--ui-muted)"><?= e($s['email']) ?> · <?= e($s['phone']) ?></p>
      <h4>Séance concernée</h4>
      <?php if ($s['date_seance']): ?>
        <p><?= e($s['libelle_cours']) ?><br>
           <?= e($jours[(int) date('N', strtotime($s['date_seance'])) - 1]) ?>, de <?= e(substr($s['heure_debut'], 0, 5)) ?> à <?= e(substr($s['heure_fin'], 0, 5)) ?><br>
           <?= e($s['libelle_salle']) ?> · <?= e($s['libelle_filiere']) ?></p>
        <p><a class="ui-link" href="<?= e(url('responsable/emplois/' . (int) $s['id_emploi'])) ?>">Ouvrir l'emploi du temps</a></p>
      <?php else: ?>
        <p>Aucune séance précisée.</p>
      <?php endif; ?>
      <h4>Message de l'enseignant</h4>
      <p style="white-space:pre-line"><?= e($s['description']) ?></p>

      <form method="post" action="<?= e(url('responsable/signalements/' . (int) $s['id_signalement'])) ?>" style="display:flex;flex-wrap:wrap;gap:.6rem">
        <?= Csrf::field() ?>
        <button class="ui-btn sm" name="statut" value="EN_COURS" type="submit">Prendre en charge</button>
        <button class="ui-btn sm" name="statut" value="TRAITE" type="submit">Marquer traité</button>
        <button class="ui-btn sm" name="statut" value="REJETE" type="submit">Rejeter</button>
      </form>
    <?php endif; ?>
  </section>
<?php endforeach; ?>
