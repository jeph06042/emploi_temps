<?php
/**
 * Liste générique de l'espace administrateur.
 * Colonnes : [clé, libellé, type, options]. Types : text, date, datetime, heure, bool, statut, badges, badge, json.
 * Chaque ligne peut porter _actions : [label, icon, url, method(get|post), tone, confirm, confirm_label].
 */
use App\Helpers\Csrf;
use App\Helpers\Form;
use App\Helpers\Pagination;
use App\Models\Compte;

$note         = $note ?? null;
$filters      = $filters ?? [];
$filterValues = $filterValues ?? [];

$pastille = static fn (string $texte, string $ton): string =>
    '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ' . [
        'navy' => 'bg-navy-50 text-navy-700', 'green' => 'bg-emerald-50 text-emerald-700', 'rose' => 'bg-rose-50 text-rose-700',
        'gold' => 'bg-gold-100 text-gold-700', 'slate' => 'bg-slate-100 text-slate-600',
    ][$ton] . '">' . e($texte) . '</span>';

$cellule = static function (array $col, array $ligne) use ($pastille): string {
    [$cle, , $type] = $col;
    $v = $ligne[$cle] ?? null;
    $vide = '<span class="text-slate-400">—</span>';
    switch ($type) {
        case 'date':     return $v ? e(date_courte((string) $v)) : $vide;
        case 'datetime': return $v ? e(date('d/m/Y H:i', strtotime((string) $v))) : $vide;
        case 'heure':    return e(substr((string) $v, 0, 5));
        case 'bool':     return $v ? $pastille('Oui', 'green') : $pastille('Non', 'slate');
        case 'statut':   return $v === null ? $pastille('Sans compte', 'slate') : ((int) $v === 1 ? $pastille('Actif', 'green') : $pastille('Désactivé', 'rose'));
        case 'badge':    return $v === null || $v === '' ? $vide : $pastille((string) $v, ($col[3] ?? [])[$v] ?? 'navy');
        case 'badges':
            if ($v === null || $v === '') {
                return $vide;
            }
            return '<div class="flex flex-wrap gap-1">' . implode('', array_map(
                fn ($b) => $pastille(Compte::ROLES[$b] ?? $b, $b === 'RESPONSABLE' ? 'gold' : 'navy'),
                explode(',', (string) $v)
            )) . '</div>';
        case 'json':
            if ($v === null || $v === '') {
                return $vide;
            }
            $joli = json_encode(json_decode((string) $v, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return '<details class="max-w-xs"><summary class="cursor-pointer text-xs font-semibold text-navy-600">Voir</summary>'
                 . '<pre class="mt-1 max-h-40 overflow-auto rounded bg-slate-50 p-2 text-[11px] leading-snug text-slate-700">' . e($joli ?: $v) . '</pre></details>';
        default:
            return $v === null || $v === '' ? $vide : e((string) $v);
    }
};

$tons = [
    'navy' => 'text-navy-700 hover:bg-navy-50', 'rose' => 'text-rose-700 hover:bg-rose-50',
    'green' => 'text-emerald-700 hover:bg-emerald-50', 'gold' => 'text-gold-700 hover:bg-gold-50',
];
$debut = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
$fin   = min($total, $page * $perPage);
$pages = (int) ceil($total / max(1, $perPage));
?>
<section class="mb-5 flex flex-wrap items-start justify-between gap-4">
  <div class="max-w-2xl">
    <p class="text-sm text-slate-600"><?= e($subtitle ?? '') ?></p>
    <?php if ($note): ?><p class="mt-2 flex items-start gap-2 text-xs text-slate-500"><i class="fa-solid fa-circle-info mt-0.5 text-navy-400" aria-hidden="true"></i><?= e($note) ?></p><?php endif; ?>
  </div>
  <?php if (!empty($createUrl)): ?>
    <a href="<?= e($createUrl) ?>" class="inline-flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-navy-700">
      <i class="fa-solid fa-plus" aria-hidden="true"></i><?= e($createLabel) ?>
    </a>
  <?php endif; ?>
</section>

<?php if ($filters): ?>
  <form method="get" action="<?= e(url(ltrim(request_path(), '/'))) ?>" class="mb-5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
      <?php foreach ($filters as $nom => $def): ?><?= Form::filtre($nom, $def, $filterValues) ?><?php endforeach; ?>
      <div class="flex gap-2">
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-navy-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-navy-700"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Filtrer</button>
        <a href="<?= e(url(ltrim(request_path(), '/'))) ?>" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Effacer</a>
      </div>
    </div>
  </form>
<?php endif; ?>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
  <?php if (!$rows): ?>
    <div class="px-6 py-14 text-center">
      <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-navy-50 text-navy-500"><i class="fa-solid fa-inbox" aria-hidden="true"></i></span>
      <p class="text-sm text-slate-600"><?= e($empty ?? 'Aucun résultat.') ?></p>
    </div>
  <?php else: ?>
    <div class="scroll-thin overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-navy-50 text-left text-xs font-bold text-navy-800">
          <tr>
            <?php foreach ($columns as $col): ?><th scope="col" class="whitespace-nowrap px-4 py-3"><?= e($col[1]) ?></th><?php endforeach; ?>
            <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
        <?php foreach ($rows as $ligne): ?>
          <tr class="align-top hover:bg-slate-50/70">
            <?php foreach ($columns as $i => $col): ?>
              <td class="px-4 py-3 <?= $i === 0 ? 'font-semibold text-navy-900' : 'text-slate-700' ?>"><?= $cellule($col, $ligne) ?></td>
            <?php endforeach; ?>
            <td class="whitespace-nowrap px-4 py-3 text-right">
              <?php foreach ($ligne['_actions'] ?? [] as $a):
                  $cls = 'inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-semibold ' . ($tons[$a['tone'] ?? 'navy'] ?? $tons['navy']); ?>
                <?php if (($a['method'] ?? 'get') === 'get'): ?>
                  <a href="<?= e($a['url']) ?>" class="<?= $cls ?>"><i class="fa-solid <?= e($a['icon']) ?>" aria-hidden="true"></i><?= e($a['label']) ?></a>
                <?php else: ?>
                  <form method="post" action="<?= e($a['url']) ?>" class="inline"
                        <?= !empty($a['confirm']) ? 'data-confirm="' . e($a['confirm']) . '" data-confirm-label="' . e($a['confirm_label'] ?? 'Confirmer') . '"' : '' ?>>
                    <?= Csrf::field() ?>
                    <button type="submit" class="<?= $cls ?>"><i class="fa-solid <?= e($a['icon']) ?>" aria-hidden="true"></i><?= e($a['label']) ?></button>
                  </form>
                <?php endif; ?>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($total > 0 && $pages > 1): ?>
      <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3 text-sm" aria-label="Pagination">
        <p class="text-slate-500">Résultats <?= $debut ?>–<?= $fin ?> sur <?= $total ?></p>
        <ul class="flex items-center gap-1">
          <?php if ($page > 1): ?><li><a class="rounded-md px-3 py-1.5 text-navy-700 hover:bg-navy-50" href="<?= e(Pagination::lien($page - 1)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left"></i></a></li><?php endif; ?>
          <?php for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++): ?>
            <li><a href="<?= e(Pagination::lien($n)) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>
                   class="rounded-md px-3 py-1.5 font-semibold <?= $n === $page ? 'bg-navy-800 text-white' : 'text-navy-700 hover:bg-navy-50' ?>"><?= $n ?></a></li>
          <?php endfor; ?>
          <?php if ($page < $pages): ?><li><a class="rounded-md px-3 py-1.5 text-navy-700 hover:bg-navy-50" href="<?= e(Pagination::lien($page + 1)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right"></i></a></li><?php endif; ?>
        </ul>
      </nav>
    <?php else: ?>
      <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500"><?= $total ?> élément<?= $total > 1 ? 's' : '' ?></p>
    <?php endif; ?>
  <?php endif; ?>
</div>
