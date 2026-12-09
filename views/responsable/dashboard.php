<?php
/** @var array $stats */
require_once __DIR__ . '/partials/ui.php';

$n = static fn(string $k): int => (int) ($stats[$k] ?? 0);
$brouillons = $n('brouillons');
$publies    = $n('publies');
$archives   = $n('archives');
$ens        = $n('enseignants');
$salles     = $n('salles');
$cours      = $n('cours');
$total      = $brouillons + $publies + $archives;
$fmt        = static fn(int $v): string => number_format($v, 0, ',', ' ');
$pct        = static fn(int $v): int => $total > 0 ? (int) round($v * 100 / $total) : 0;

$json = json_encode([
    'emplois'    => [$brouillons, $publies, $archives],
    'ressources' => ['labels' => ['Enseignants', 'Salles', 'Cours'], 'values' => [$ens, $salles, $cours]],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

// Chart.js : copie locale si elle existe, sinon CDN
$chartLocal = is_file(dirname(VIEW_PATH, 2) . '/public/assets/vendor/chartjs/chart.umd.min.js');
$chartSrc = $chartLocal ? url('assets/vendor/chartjs/chart.umd.min.js') : 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
?>
<section class="ui-hero ui-reveal" style="--i:0">
  <p class="ui-hero-kicker">Responsable pédagogique</p>
  <h2>Planification académique</h2>
  <p class="ui-hero-text">Créez, programmez, vérifiez et publiez les emplois du temps.</p>
  <div class="ui-chips">
    <span class="ui-chip"><i class="fa-solid fa-pen-ruler"></i><?= $fmt($brouillons) ?> brouillon<?= $brouillons > 1 ? 's' : '' ?> en cours</span>
    <span class="ui-chip"><i class="fa-solid fa-calendar-check"></i><?= $fmt($publies) ?> publié<?= $publies > 1 ? 's' : '' ?></span>
  </div>
</section>

<div class="ui-stats ui-reveal grid gap-4 sm:grid-cols-2 xl:grid-cols-3" style="--i:1">
  <?= stat_card('fa-pen-ruler', 'Brouillons en cours', $stats['brouillons'], 'gold') ?>
  <?= stat_card('fa-calendar-check', 'Emplois publiés', $stats['publies'], 'green') ?>
  <?= stat_card('fa-box-archive', 'Emplois archivés', $stats['archives']) ?>
  <?= stat_card('fa-chalkboard-user', 'Enseignants', $stats['enseignants']) ?>
  <?= stat_card('fa-door-open', 'Salles', $stats['salles']) ?>
  <?= stat_card('fa-book-open', 'Cours', $stats['cours']) ?>
</div>

<div class="ui-actions-grid ui-reveal" style="--i:2">
  <a class="ui-action primary" href="<?= e(url('responsable/emplois/nouveau')) ?>">
    <span class="ui-badge"><i class="fa-solid fa-calendar-plus" aria-hidden="true"></i></span>
    <span><strong>Nouvel emploi du temps</strong><span class="t">Créer un brouillon</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a class="ui-action" href="<?= e(url('responsable/emplois')) ?>">
    <span class="ui-badge"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
    <span><strong>Voir les emplois du temps</strong><span class="t">Ouvrir, publier, archiver</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a class="ui-action" href="<?= e(url('responsable/disponibilites')) ?>">
    <span class="ui-badge green"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
    <span><strong>Disponibilités</strong><span class="t">Collecter auprès des enseignants</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
</div>

<h3 class="ui-section-title ui-reveal" style="--i:3">Analyses</h3>

<div class="ui-charts two">
  <article class="ui-card lift ui-reveal" style="--i:4">
    <div class="ui-head">
      <span class="ui-badge gold"><i class="fa-solid fa-calendar-check"></i></span>
      <div>
        <h4 class="ui-title">Emplois du temps par état</h4>
        <p class="ui-sub">Brouillons, publiés et archivés</p>
      </div>
    </div>
    <?php if ($total > 0): ?>
      <div class="ui-canvas" style="height:13rem">
        <canvas id="chartEmplois" aria-label="Répartition des emplois du temps" role="img"></canvas>
        <div class="ui-center"><strong><?= $fmt($total) ?></strong><span>emplois</span></div>
      </div>
      <ul class="ui-legend">
        <li><span><i style="background:#f59e0b"></i>Brouillons</span><b><?= $fmt($brouillons) ?> · <?= $pct($brouillons) ?>%</b></li>
        <li><span><i style="background:#10b981"></i>Publiés</span><b><?= $fmt($publies) ?> · <?= $pct($publies) ?>%</b></li>
        <li><span><i style="background:#94a3b8"></i>Archivés</span><b><?= $fmt($archives) ?> · <?= $pct($archives) ?>%</b></li>
      </ul>
    <?php else: ?>
      <div class="ui-canvas" style="height:13rem"><div class="ui-empty">Aucun emploi du temps pour le moment.</div></div>
    <?php endif; ?>
  </article>

  <article class="ui-card lift ui-reveal" style="--i:5">
    <div class="ui-head">
      <span class="ui-badge"><i class="fa-solid fa-chart-column"></i></span>
      <div>
        <h4 class="ui-title">Ressources disponibles</h4>
        <p class="ui-sub">Enseignants, salles et cours</p>
      </div>
    </div>
    <div class="ui-canvas">
      <canvas id="chartRessources" aria-label="Comparaison des ressources" role="img"></canvas>
    </div>
  </article>
</div>

<script src="<?= e($chartSrc) ?>"></script>
<script>
(function () {
  var DATA = <?= $json ?>;
  if (typeof Chart === 'undefined') {
    document.querySelectorAll('.ui-canvas').forEach(function (c) {
      if (c.querySelector('canvas')) c.innerHTML = '<div class="ui-empty">Graphiques indisponibles : Chart.js n\'a pas pu être chargé.</div>';
    });
    return;
  }
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  Chart.defaults.font.family = 'Montserrat, system-ui, sans-serif';
  Chart.defaults.font.size = window.innerWidth < 640 ? 11 : 12;
  Chart.defaults.color = '#64748b';
  Chart.defaults.responsive = true;
  Chart.defaults.maintainAspectRatio = false;
  Chart.defaults.animation = reduce ? false : { duration: 1000, easing: 'easeOutQuart' };
  var tooltip = { backgroundColor: 'rgba(15,23,42,.94)', padding: 10, cornerRadius: 10, boxPadding: 4, titleFont: { weight: '700' } };

  var el = document.getElementById('chartEmplois');
  if (el) {
    new Chart(el, {
      type: 'doughnut',
      data: { labels: ['Brouillons', 'Publiés', 'Archivés'], datasets: [{ data: DATA.emplois, backgroundColor: ['#f59e0b', '#10b981', '#94a3b8'], borderColor: '#fff', borderWidth: 3, hoverOffset: 8, borderRadius: 6 }] },
      options: { cutout: '72%', plugins: { legend: { display: false }, tooltip: tooltip } }
    });
  }

  new Chart(document.getElementById('chartRessources'), {
    type: 'bar',
    data: { labels: DATA.ressources.labels, datasets: [{ label: 'Total', data: DATA.ressources.values, backgroundColor: ['#16285a', '#facc15', '#10b981'], borderRadius: 10, borderSkipped: false, maxBarThickness: 56 }] },
    options: {
      plugins: { legend: { display: false }, tooltip: tooltip },
      scales: {
        x: { grid: { display: false }, border: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: 'rgba(148,163,184,.18)' }, border: { display: false } }
      }
    }
  });
})();
</script>
