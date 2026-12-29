<?php
use App\Helpers\Csrf;
/** @var array $notifications @var int $nonLues */
$ico = ['PUBLICATION' => ['fa-calendar-check', 'green'], 'MODIFICATION' => ['fa-pen-to-square', 'navy']];
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Espace étudiant</p>
  <h2>Mes notifications</h2>
  <div class="ui-chips"><span class="ui-chip"><i class="fa-solid fa-bell" aria-hidden="true"></i><?= (int) $nonLues ?> non lue<?= (int) $nonLues > 1 ? 's' : '' ?></span></div>
</section>

<?php if ($nonLues > 0): ?>
  <form method="post" action="<?= e(url('etudiant/notifications/lire-tout')) ?>" class="ui-actions" style="justify-content:flex-end;margin-bottom:1rem">
    <?= Csrf::field() ?>
    <button class="ui-btn" type="submit"><i class="fa-solid fa-check-double" aria-hidden="true"></i>Tout marquer comme lu</button>
  </form>
<?php endif; ?>

<?php if ($notifications): ?>
  <div class="ui-actions" style="justify-content:flex-end;margin-bottom:1rem">
    <form method="post" action="<?= e(url('etudiant/notifications/tout-supprimer')) ?>" data-confirm="Supprimer toutes vos notifications ?" data-confirm-label="Tout supprimer">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn"><i class="fa-solid fa-trash" aria-hidden="true"></i> Tout supprimer</button>
              </form>
  </div>
<?php endif; ?>

<?php if (!$notifications): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i></span><strong>Aucune notification</strong>Vous n'avez rien reçu pour le moment.</div></section>
<?php else: ?>
  <ul class="ui-feed">
    <?php foreach ($notifications as $i => $n): [$ic, $ton] = $ico[$n['type_notif']] ?? ['fa-circle-info', 'slate']; ?>
      <li class="ui-notif <?= !$n['est_lue'] ? 'unread' : '' ?>" data-reveal style="--i:<?= min($i, 8) ?>">
        <span class="ic <?= $ton ?>"><i class="fa-solid <?= $ic ?>" aria-hidden="true"></i></span>
        <div class="ui-notif-body">
          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.4rem">
            <h3><?= e($n['titre']) ?></h3>
            <span class="ui-pill <?= $ton ?>"><?= e($n['type_notif']) ?></span>
            <?php if (!$n['est_lue']): ?><span class="ui-pill wait">Non lue</span><?php endif; ?>
          </div>
          <p><?= e($n['message']) ?></p>
          <time><?= e(date('d/m/Y à H:i', strtotime($n['date_creation']))) ?></time>
        </div>
        <?php if (!$n['est_lue']): ?>
          <div class="ui-notif-act">
            <form method="post" action="<?= e(url('etudiant/notifications/' . $n['id_notification'] . '/lire')) ?>">
              <?= Csrf::field() ?>
              <button type="submit" class="ui-icobtn green"><i class="fa-regular fa-circle-check" aria-hidden="true"></i>Marquer comme lue</button>
            </form>
          </div>
        <?php endif; ?>
        <div class="ui-notif-act">
          <form method="post" action="<?= e(url('etudiant/notifications/' . (int) $n['id_notification'] . '/supprimer')) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-icobtn"><i class="fa-solid fa-trash" aria-hidden="true"></i> Supprimer</button>
              </form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
