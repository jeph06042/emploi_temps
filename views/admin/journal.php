<?php
/** Journal d'activité présenté comme un vrai journal de log : jour par jour, ligne par ligne. */
use App\Controllers\JournalController;
use App\Helpers\Form;
use App\Helpers\Pagination;

$jours = [];
foreach ($rows as $r) {
    $jours[substr((string) $r['date_action'], 0, 10)][] = $r;
}
$niveau = static function (string $a): array {
    if (preg_match('/ECHEC|REFUS|REJET|BLOQU|VERROU|ERREUR|SUPPR/i', $a)) { return ['alerte', 'ALERTE']; }
    if (preg_match('/MODIF|RESET|REINIT|STATUT|ARCHIV|ROLE/i', $a))       { return ['modif', 'MODIF']; }
    if (preg_match('/CREATION|AJOUT|SUCCES|SIGN|PUBLI/i', $a))            { return ['ok', 'OK']; }
    return ['info', 'INFO'];
};
$pages = (int) ceil($total / max(1, $perPage));
?>
<style>
  .lg { background:#fff; border:1px solid #dbe2f0; border-radius:1rem; overflow:hidden; }
  .lg-jour { margin:0; padding:.6rem 1rem; background:#16285a; color:#fff; font-size:.85rem; font-weight:700; }
  .lg-l { display:grid; grid-template-columns:5.2rem 4.6rem 1fr; gap:.7rem; padding:.5rem 1rem; border-bottom:1px solid #edf0f7; align-items:start; font-size:.82rem; color:#1e293b; }
  .lg-l:hover { background:#f8fafc; }
  .lg-h, .lg-m { font-family:ui-monospace, Consolas, "Ubuntu Mono", monospace; }
  .lg-n { font-size:.68rem; font-weight:800; text-align:center; border-radius:.3rem; padding:.15rem 0; }
  .lg-n.info { background:#e0f2fe; color:#075985; }   .lg-n.ok { background:#dcfce7; color:#166534; }
  .lg-n.modif { background:#fef9c3; color:#854d0e; }  .lg-n.alerte { background:#ffe4e6; color:#9f1239; }
  .lg-m { min-width:0; overflow-wrap:anywhere; }
  .lg-m small { color:#64748b; }
  .lg-m details pre { margin:.3rem 0 0; white-space:pre-wrap; }
  @media (max-width:640px) { .lg-l { grid-template-columns:4.8rem 4.2rem; } .lg-m { grid-column:1 / -1; } }
</style>

<section class="ui-bar" style="justify-content:flex-end" data-reveal>
  <a href="<?= e($exportUrl) ?>" class="ui-btn gold" download><i class="fa-solid fa-file-csv" aria-hidden="true"></i>Exporter en CSV (<?= (int) $total ?>)</a>
</section>

<form method="get" action="<?= e(url('admin/journal')) ?>" class="ui-card ui-formwrap" data-reveal>
  <div class="ui-grid" style="grid-template-columns:repeat(auto-fit,minmax(13rem,1fr));align-items:end">
    <?php foreach ($filters as $nom => $def): ?><?= Form::filtre($nom, $def, $filterValues) ?><?php endforeach; ?>
    <div class="ui-actions">
      <button type="submit" class="ui-btn"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>Filtrer</button>
      <a href="<?= e(url('admin/journal')) ?>" class="ui-btn ghost">Effacer</a>
    </div>
  </div>
</form>

<?php if (!$rows): ?>
  <section class="ui-card flush"><div class="ui-void"><strong>Rien à afficher</strong><?= e($empty) ?></div></section>
<?php else: ?>
  <div class="lg">
    <?php foreach ($jours as $jour => $entrees): ?>
      <h3 class="lg-jour"><?= e(ucfirst(date_fr(new DateTimeImmutable($jour)))) ?></h3>
      <?php foreach ($entrees as $r): [$cls, $lib] = $niveau((string) $r['action']); ?>
        <div class="lg-l">
          <time class="lg-h" datetime="<?= e($r['date_action']) ?>"><?= e(date('H:i:s', strtotime((string) $r['date_action']))) ?></time>
          <span class="lg-n <?= $cls ?>"><?= $lib ?></span>
          <div class="lg-m">
            <strong><?= e($r['login']) ?></strong> · <?= e($r['action']) ?><?= $r['cible'] !== '' ? ' · ' . e($r['cible']) : '' ?>
            <small> · IP <?= e($r['adresse_ip'] ?: '—') ?></small>
            <?php if (!empty($r['details'])): ?>
              <details><summary class="ui-link" style="cursor:pointer">Détails</summary><pre><?= e(JournalController::detailsLisibles($r['details'], "\n")) ?></pre></details>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="ui-pager" aria-label="Pagination">
      <p style="margin:0">Page <?= $page ?> sur <?= $pages ?> — <?= $total ?> entrées</p>
      <ul>
        <?php if ($page > 1): ?><li><a href="<?= e(Pagination::lien($page - 1)) ?>" aria-label="Page précédente"><i class="fa-solid fa-chevron-left"></i></a></li><?php endif; ?>
        <?php for ($n = max(1, $page - 2); $n <= min($pages, $page + 2); $n++): ?>
          <li><a href="<?= e(Pagination::lien($n)) ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= $n ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><li><a href="<?= e(Pagination::lien($page + 1)) ?>" aria-label="Page suivante"><i class="fa-solid fa-chevron-right"></i></a></li><?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
<?php endif; ?>
