<?php
/** Historique des notifications de l'utilisateur connecté. */
use App\Helpers\Csrf;
use App\Helpers\Pagination;
use App\Models\Notification;

$styles = [
    'PUBLICATION'  => ['fa-calendar-check', 'bg-emerald-50 text-emerald-700'],
    'MODIFICATION' => ['fa-pen-to-square', 'bg-gold-100 text-gold-700'],
    'INFO'         => ['fa-circle-info', 'bg-navy-50 text-navy-700'],
    'DEMANDE_DISPO' => ['fa-user-clock', 'bg-gold-100 text-gold-700'],
    'REPONSE_DISPO' => ['fa-envelope-open-text', 'bg-emerald-50 text-emerald-700'],
    'JOURNAL'       => ['fa-clipboard-list', 'bg-slate-100 text-slate-700'],
];
$pages = (int) ceil($total / max(1, $perPage));
$onglet = static function (string $etat, string $libelle, bool $actif) use ($base): string {
    return
    '<a href="' . e(url($base) . ($etat !== '' ? '?etat=' . $etat : '')) . '" class="rounded-lg px-4 py-2 text-sm font-semibold '
    . ($actif ? 'bg-navy-800 text-white' : 'text-navy-700 hover:bg-navy-50') . '"' . ($actif ? ' aria-current="page"' : '') . '>' . e($libelle) . '</a>';
};
?>
<section class="mb-5 flex flex-wrap items-center justify-between gap-4">
  <nav class="flex flex-wrap gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm" aria-label="Filtrer les notifications">
    <?= $onglet('', 'Toutes', $f['etat'] === '') ?>
    <?= $onglet('non_lues', 'Non lues' . ($nonLues ? " ($nonLues)" : ''), $f['etat'] === 'non_lues') ?>
    <?= $onglet('lues', 'Lues', $f['etat'] === 'lues') ?>
  </nav>
  <?php if ($nonLues > 0): ?>
    <form method="post" action="<?= e(url("$base/toutes-lues")) ?>">
      <?= Csrf::field() ?>
      <input type="hidden" name="etat" value="<?= e($f['etat']) ?>">
      <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-navy-800 hover:bg-slate-50">
        <i class="fa-solid fa-check-double" aria-hidden="true"></i>Tout marquer comme lu
      </button>
    </form>
  <?php endif; ?>
</section>

<?php if (!$rows): ?>
  <div class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm">
    <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-navy-50 text-navy-500"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i></span>
    <p class="text-sm text-slate-600"><?= $f['etat'] === 'non_lues' ? 'Vous êtes à jour : aucune notification non lue.' : 'Aucune notification pour le moment.' ?></p>
  </div>
<?php else: ?>
  <ul class="space-y-3">
    <?php foreach ($rows as $n):
        [$icone, $ton] = $styles[$n['type_notif']] ?? $styles['INFO']; ?>
      <li class="flex items-start gap-4 rounded-xl border bg-white p-4 shadow-sm <?= $n['est_lue'] ? 'border-slate-200' : 'border-gold-300 ring-1 ring-gold-200' ?>">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg <?= $ton ?>"><i class="fa-solid <?= $icone ?>" aria-hidden="true"></i></span>
        <div class="min-w-0 flex-1">
          <p class="flex flex-wrap items-center gap-2">
            <?php if (!empty($n['lien'])): ?>
              <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/ouvrir')) ?>" class="inline">
                <?= Csrf::field() ?>
                <button type="submit" class="text-left font-bold text-navy-900 underline-offset-2 hover:underline"><?= e($n['titre']) ?></button>
              </form>
            <?php else: ?>
              <span class="font-bold text-navy-900"><?= e($n['titre']) ?></span>
            <?php endif; ?>
            <?php if (!$n['est_lue']): ?><span class="rounded-full bg-gold-400 px-2 py-0.5 text-[11px] font-bold text-navy-900">Nouveau</span><?php endif; ?>
            <span class="text-xs text-slate-400"><?= e(Notification::TYPES[$n['type_notif']] ?? '') ?></span>
          </p>
          <p class="mt-1 text-sm text-slate-700"><?= e($n['message']) ?></p>
          <p class="mt-1 text-xs text-slate-500">
            Reçue le <?= e(date('d/m/Y à H:i', strtotime($n['date_creation']))) ?>
            <?php if ($n['est_lue'] && $n['date_lecture']): ?> · lue le <?= e(date('d/m/Y à H:i', strtotime($n['date_lecture']))) ?><?php endif; ?>
          </p>
        </div>
        <?php if (!empty($n['lien'])): ?>
          <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/ouvrir')) ?>" class="shrink-0">
            <?= Csrf::field() ?>
            <button type="submit" class="rounded-lg bg-navy-800 px-3 py-2 text-xs font-semibold text-white hover:bg-navy-700">Consulter <i class="fa-solid fa-arrow-right ml-1" aria-hidden="true"></i></button>
          </form>
        <?php endif; ?>
        <?php if (!$n['est_lue']): ?>
          <form method="post" action="<?= e(url("$base/" . (int) $n['id'] . '/lue')) ?>" class="shrink-0">
            <?= Csrf::field() ?>
            <input type="hidden" name="etat" value="<?= e($f['etat']) ?>"><input type="hidden" name="page" value="<?= (int) $page ?>">
            <button type="submit" class="rounded-lg px-3 py-2 text-xs font-semibold text-navy-700 hover:bg-navy-50"><i class="fa-regular fa-circle-check mr-1" aria-hidden="true"></i>Marquer comme lue</button>
          </form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ul>

  <?php if ($pages > 1): ?>
    <nav class="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Pagination">
      <p class="text-slate-500"><?= $total ?> notification<?= $total > 1 ? 's' : '' ?></p>
      <ul class="flex items-center gap-1">
        <?php if ($page > 1): ?><li><a class="rounded-md px-3 py-1.5 text-navy-700 hover:bg-navy-50" href="<?= e(Pagination::lien($page - 1)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left"></i></a></li><?php endif; ?>
        <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
          <li><a href="<?= e(Pagination::lien($i)) ?>" <?= $i === $page ? 'aria-current="page"' : '' ?> class="rounded-md px-3 py-1.5 font-semibold <?= $i === $page ? 'bg-navy-800 text-white' : 'text-navy-700 hover:bg-navy-50' ?>"><?= $i ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><li><a class="rounded-md px-3 py-1.5 text-navy-700 hover:bg-navy-50" href="<?= e(Pagination::lien($page + 1)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right"></i></a></li><?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
<?php endif; ?>
