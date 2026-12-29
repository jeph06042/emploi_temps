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
$icones       = !empty($iconesSeules); // actions en icônes, nom sur une ligne

$pastille = static fn (string $texte, string $ton): string =>
    '<span class="ui-pill ' . (in_array($ton, ['navy', 'green', 'rose', 'gold', 'slate'], true) ? $ton : 'navy') . '">' . e($texte) . '</span>';

$cellule = static function (array $col, array $ligne) use ($pastille): string {
    [$cle, , $type] = $col;
    $v = $ligne[$cle] ?? null;
    $vide = '<span style="color:#94a3b8">—</span>';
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
            return '<div class="ui-pills">' . implode('', array_map(
                fn ($b) => $pastille(Compte::ROLES[$b] ?? $b, $b === 'RESPONSABLE' ? 'gold' : 'navy'),
                explode(',', (string) $v)
            )) . '</div>';
        case 'json':
            if ($v === null || $v === '') {
                return $vide;
            }
            $joli = json_encode(json_decode((string) $v, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return '<details style="max-width:20rem"><summary class="ui-link" style="cursor:pointer;font-size:.8rem">Voir</summary>'
                 . '<pre class="ui-codebox">' . e($joli ?: $v) . '</pre></details>';
        default:
            return $v === null || $v === '' ? $vide : e((string) $v);
    }
};

$tons = ['navy' => '', 'rose' => 'rose', 'green' => 'green', 'gold' => 'gold'];
$debut = $total > 0 ? ($page - 1) * $perPage + 1 : 0;
$fin   = min($total, $page * $perPage);
$pages = (int) ceil($total / max(1, $perPage));
?>
<style>.ui-table td[style*="nowrap"] .ui-pills{flex-wrap:nowrap}</style>
<section class="ui-bar" style="align-items:flex-start;justify-content:flex-end" data-reveal>
  <?php if (!empty($exportUrl)): ?>
    <a href="<?= e($exportUrl) ?>" class="ui-btn" download><i class="fa-solid fa-file-pdf" aria-hidden="true"></i>Exporter en PDF</a>
  <?php endif; ?>
  <?php if (!empty($createUrl)): ?>
    <a href="<?= e($createUrl) ?>" class="ui-btn gold"><i class="fa-solid fa-plus" aria-hidden="true"></i><?= e($createLabel) ?></a>
  <?php endif; ?>
</section>

<?php if ($filters): ?>
  <form method="get" action="<?= e(url(ltrim(request_path(), '/'))) ?>" class="ui-card ui-formwrap" data-reveal>
    <div class="ui-grid" style="grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));align-items:end">
      <?php foreach ($filters as $nom => $def): ?><?= Form::filtre($nom, $def, $filterValues) ?><?php endforeach; ?>
      <div class="ui-actions">
        <button type="submit" class="ui-btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Filtrer</button>
        <a href="<?= e(url(ltrim(request_path(), '/'))) ?>" class="ui-btn ghost">Effacer</a>
      </div>
    </div>
  </form>
<?php endif; ?>

<div data-filter-scope>
  <?php if ($rows): ?>
    <div class="ui-bar">
      <label class="ui-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="search" data-filter-input placeholder="Filtrer les lignes affichées…" aria-label="Filtrer les lignes affichées sur cette page">
        <button type="button" data-filter-clear hidden aria-label="Effacer la recherche"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
      </label>
      <span class="ui-count" data-filter-count aria-live="polite"></span>
    </div>
  <?php endif; ?>

  <section class="ui-card flush" data-reveal>
    <?php if (!$rows): ?>
      <div class="ui-void"><span class="ic"><i class="fa-solid fa-inbox" aria-hidden="true"></i></span><strong>Rien à afficher</strong><?= e($empty ?? 'Aucun résultat.') ?></div>
    <?php else: ?>
      <div class="ui-scroll">
        <table class="ui-table">
          <thead>
            <tr>
              <?php foreach ($columns as $col): ?><th scope="col" style="white-space:nowrap"><?= e($col[1]) ?></th><?php endforeach; ?>
              <th scope="col" style="text-align:right"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($rows as $ligne): ?>
            <tr data-filter-row>
              <?php foreach ($columns as $i => $col): ?>
                <td <?= $i === 0 ? 'class="main"' : '' ?><?= ($i === 0 && $icones) || in_array($col[0], $sansRetour ?? [], true) ? ' style="white-space:nowrap"' : '' ?> data-label="<?= e($col[1]) ?>"><?= $cellule($col, $ligne) ?></td>
              <?php endforeach; ?>
              <td class="actions">
                <?php foreach ($ligne['_actions'] ?? [] as $a):
                    $cls = 'ui-icobtn ' . ($tons[$a['tone'] ?? 'navy'] ?? ''); ?>
                  <?php if (($a['method'] ?? 'get') === 'get'): ?>
                    <a href="<?= e($a['url']) ?>" class="<?= $cls ?>" title="<?= e($a['label']) ?>" aria-label="<?= e($a['label']) ?>"><i class="fa-solid <?= e($a['icon']) ?>" aria-hidden="true"></i><?= $icones ? '' : e($a['label']) ?></a>
                  <?php else: ?>
                    <form method="post" action="<?= e($a['url']) ?>"
                          <?= !empty($a['confirm']) ? 'data-confirm="' . e($a['confirm']) . '" data-confirm-label="' . e($a['confirm_label'] ?? 'Confirmer') . '"' : '' ?>>
                      <?= Csrf::field() ?>
                      <button type="submit" class="<?= $cls ?>" title="<?= e($a['label']) ?>" aria-label="<?= e($a['label']) ?>"><i class="fa-solid <?= e($a['icon']) ?>" aria-hidden="true"></i><?= $icones ? '' : e($a['label']) ?></button>
                    </form>
                  <?php endif; ?>
                <?php endforeach; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="ui-void" data-filter-empty hidden><span class="ic"><i class="fa-solid fa-filter-circle-xmark" aria-hidden="true"></i></span><strong>Aucun résultat</strong>Aucune ligne de cette page ne correspond à votre recherche.</div>

      <?php if ($total > 0 && $pages > 1): ?>
        <nav class="ui-pager" aria-label="Pagination">
          <p style="margin:0">Résultats <?= $debut ?>–<?= $fin ?> sur <?= $total ?></p>
          <ul>
            <?php if ($page > 1): ?><li><a href="<?= e(Pagination::lien($page - 1)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a></li><?php endif; ?>
            <?php for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++): ?>
              <li><a href="<?= e(Pagination::lien($n)) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a></li>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><li><a href="<?= e(Pagination::lien($page + 1)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a></li><?php endif; ?>
          </ul>
        </nav>
      <?php else: ?>
        <p class="ui-pager" style="margin:0"><span><?= $total ?> élément<?= $total > 1 ? 's' : '' ?></span></p>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
