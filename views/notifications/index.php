<?php
/** Historique des notifications de l'utilisateur connecté. */
use App\Helpers\Csrf;
use App\Helpers\Pagination;
use App\Models\Notification;

$styles = [
    'PUBLICATION'   => ['fa-calendar-check', 'green'],
    'MODIFICATION'  => ['fa-pen-to-square', 'gold'],
    'INFO'          => ['fa-circle-info', 'navy'],
    'DEMANDE_DISPO' => ['fa-user-clock', 'gold'],
    'REPONSE_DISPO' => ['fa-envelope-open-text', 'green'],
    'JOURNAL'       => ['fa-clipboard-list', 'navy'],
];
$pages = (int) ceil($total / max(1, $perPage));
$onglet = static function (string $etat, string $libelle, bool $actif) use ($base): string {
    return '<a href="' . e(url($base) . ($etat !== '' ? '?etat=' . $etat : '')) . '"'
        . ($actif ? ' aria-current="page"' : '') . '>' . e($libelle) . '</a>';
};
$aujourdhui = date('Y-m-d');
$hier = date('Y-m-d', strtotime('-1 day'));
$jourCourant = '';
?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker"><?= e(\App\Helpers\Auth::libelleEspace($espace)) ?></p>
  <h2>Mes notifications</h2>
  <div class="ui-chips">
    <span class="ui-chip"><i class="fa-solid fa-bell" aria-hidden="true"></i><?= (int) $nonLues ?> non lue<?= $nonLues > 1 ? 's' : '' ?></span>
    <span class="ui-chip"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><?= (int) $total ?> affichée<?= $total > 1 ? 's' : '' ?></span>
  </div>
</section>

<section class="ui-bar" style="justify-content:space-between" data-reveal>
  <nav class="ui-tabs" aria-label="Filtrer les notifications">
    <?= $onglet('', 'Toutes', $f['etat'] === '') ?>
    <?= $onglet('non_lues', 'Non lues' . ($nonLues ? " ($nonLues)" : ''), $f['etat'] === 'non_lues') ?>
    <?= $onglet('lues', 'Lues', $f['etat'] === 'lues') ?>
  </nav>
  <?php if ($nonLues > 0): ?>
    <form method="post" action="<?= e(url("$base/toutes-lues")) ?>">
      <?= Csrf::field() ?>
      <input type="hidden" name="etat" value="<?= e($f['etat']) ?>">
      <button type="submit" class="ui-btn ghost"><i class="fa-solid fa-check-double" aria-hidden="true"></i>Tout marquer comme lu</button>
    </form>
  <?php endif; ?>
</section>

<?php if ($rows): ?>
  <div class="ui-actions" style="justify-content:flex-end;margin-bottom:1rem">
    <form method="post" action="<?= e(url("$base/tout-supprimer")) ?>" data-confirm="Supprimer toutes vos notifications ?" data-confirm-label="Tout supprimer">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn ghost"><i class="fa-solid fa-trash" aria-hidden="true"></i> Tout supprimer</button>
              </form>
  </div>
<?php endif; ?>

<?php if (!$rows): ?>
  <div class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i></span><strong>Rien ici</strong><?= $f['etat'] === 'non_lues' ? 'Vous êtes à jour : aucune notification non lue.' : 'Aucune notification pour le moment.' ?></div></div>
<?php else: ?>
  <ul class="ui-feed">
    <?php foreach ($rows as $i => $n):
        [$icone, $ton] = $styles[$n['type_notif']] ?? $styles['INFO'];
        $jour = substr((string) $n['date_creation'], 0, 10);
        if ($jour !== $jourCourant):
            $jourCourant = $jour; ?>
        <li class="ui-jour"><?= e($jour === $aujourdhui ? 'Aujourd’hui' : ($jour === $hier ? 'Hier' : ucfirst(date_fr(new DateTimeImmutable($jour))))) ?></li>
      <?php endif; ?>
      <li class="ui-notif <?= $n['est_lue'] ? '' : 'unread' ?>" data-reveal style="--i:<?= min($i, 8) ?>">
        <span class="ic <?= $ton ?>"><i class="fa-solid <?= $icone ?>" aria-hidden="true"></i></span>
        <div class="ui-notif-body">
          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.4rem .6rem">
            <?php if (!empty($n['lien'])): ?>
              <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/ouvrir')) ?>" style="display:inline;margin:0">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-linkbtn"><?= e($n['titre']) ?></button>
              </form>
            <?php else: ?>
              <span class="ttl"><?= e($n['titre']) ?></span>
            <?php endif; ?>
            <?php if (!$n['est_lue']): ?><span class="ui-pill gold">Nouveau</span><?php endif; ?>
            <span class="ui-pill slate"><?= e(Notification::TYPES[$n['type_notif']] ?? '') ?></span>
          </div>
          <p><?= e($n['message']) ?></p>
          <time>
            Reçue le <?= e(date('d/m/Y à H:i', strtotime($n['date_creation']))) ?>
            <?php if ($n['est_lue'] && $n['date_lecture']): ?><span class="ui-sep">·</span>lue le <?= e(date('d/m/Y à H:i', strtotime($n['date_lecture']))) ?><?php endif; ?>
          </time>
        </div>
        <div class="ui-notif-act">
            <?php if (!empty($n['lien'])): ?>
              <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/ouvrir')) ?>">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn sm">Consulter <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
              </form>
            <?php endif; ?>
            <?php if (!$n['est_lue']): ?>
              <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/lue')) ?>">
                <?= Csrf::field() ?>
                <input type="hidden" name="etat" value="<?= e($f['etat']) ?>"><input type="hidden" name="page" value="<?= (int) $page ?>">
                <button type="submit" class="ui-icobtn green"><i class="fa-regular fa-circle-check" aria-hidden="true"></i>Marquer comme lue</button>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/supprimer')) ?>">
              <?= Csrf::field() ?>
              <input type="hidden" name="etat" value="<?= e($f['etat']) ?>"><input type="hidden" name="page" value="<?= (int) $page ?>">
              <button type="submit" class="ui-icobtn"><i class="fa-solid fa-trash" aria-hidden="true"></i>Supprimer</button>
            </form>
          </div>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($pages > 1): ?>
    <nav class="ui-pager" style="margin-top:1rem;border:1px solid var(--ui-line);border-radius:1rem;background:var(--ui-surface)" aria-label="Pagination">
      <p style="margin:0"><?= $total ?> notification<?= $total > 1 ? 's' : '' ?></p>
      <ul>
        <?php if ($page > 1): ?><li><a href="<?= e(Pagination::lien($page - 1)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a></li><?php endif; ?>
        <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
          <li><a href="<?= e(Pagination::lien($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><li><a href="<?= e(Pagination::lien($page + 1)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a></li><?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
<?php endif; ?>
