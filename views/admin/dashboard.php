<?php
/** @var array $stats */

// --- Valeurs de base (sécurisées) -------------------------------------------------------------
$n = static fn(string $k): int => (int) ($stats[$k] ?? 0);

$comptes  = $n('comptes');
$actifs   = $n('actifs');
$ens      = $n('enseignants');
$etu      = $n('etudiants');
$salles   = $n('salles');
$cours    = $n('cours');
$publies  = $n('publies');
$autres   = max(0, $comptes - $ens - $etu);
$inactifs = max(0, $comptes - $actifs);
$taux     = $comptes > 0 ? (int) round($actifs * 100 / $comptes) : 0;
$fmt      = static fn(int $v): string => number_format($v, 0, ',', ' ');
$pct      = static fn(int $v): int => $comptes > 0 ? (int) round($v * 100 / $comptes) : 0;

// --- Activité des 7 derniers jours (optionnelle : $stats['activite_7j']) ----------------------
$activite = null;
if (isset($stats['activite_7j']) && is_array($stats['activite_7j'])) {
    $map = [];
    foreach ($stats['activite_7j'] as $l) {
        $map[(string) $l['jour']] = (int) $l['n'];
    }
    $activite = ['labels' => [], 'values' => []];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $activite['labels'][] = $d;
        $activite['values'][] = $map[$d] ?? 0;
    }
}

$donnees = [
    'activite' => $activite,
    'comptes'  => [$ens, $etu, $autres],
    'actifs'   => [$actifs, $inactifs],
    'ressources' => [
        'labels' => ['Enseignants', 'Étudiants', 'Salles', 'Cours', 'Emplois publiés'],
        'values' => [$ens, $etu, $salles, $cours, $publies],
    ],
];
$json = json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<style>
  /* ===== Tableau de bord : styles propres (aucune recompilation Tailwind nécessaire) ===== */
  .dx-hero { position: relative; overflow: hidden; isolation: isolate; }
  .dx-hero::before, .dx-hero::after { content: ""; position: absolute; z-index: -1; border-radius: 50%; pointer-events: none; }
  .dx-hero::before { width: 380px; height: 380px; right: -110px; top: -170px;
    background: radial-gradient(circle, rgba(250, 204, 21, .2), transparent 65%); animation: dxFloat 9s ease-in-out infinite; }
  .dx-hero::after { width: 320px; height: 320px; left: -120px; bottom: -190px;
    background: radial-gradient(circle, rgba(99, 102, 241, .22), transparent 65%); animation: dxFloat 11s ease-in-out infinite reverse; }
  .dx-hero-grid { position: absolute; inset: 0; z-index: -1; opacity: .05; pointer-events: none;
    background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px);
    background-size: 28px 28px; mask-image: linear-gradient(180deg, #000, transparent 85%); -webkit-mask-image: linear-gradient(180deg, #000, transparent 85%); }
  .dx-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border-radius: 999px; font-size: .75rem; font-weight: 600;
    background: rgba(255, 255, 255, .10); border: 1px solid rgba(255, 255, 255, .20); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }
  .dx-dot { width: .5rem; height: .5rem; border-radius: 50%; background: #34d399; box-shadow: 0 0 0 0 rgba(52, 211, 153, .7); animation: dxPulse 1.8s infinite; }

  .dx-stats > * { transition: transform .25s ease, box-shadow .25s ease; }
  .dx-stats > *:hover { transform: translateY(-4px); box-shadow: 0 18px 36px -16px rgba(15, 23, 42, .35); }

  .dx-section-title { display: flex; align-items: center; gap: .6rem; margin: 2rem 0 1rem; font-size: 1.05rem; font-weight: 800; color: #0f1f4d; }
  .dx-section-title::after { content: ""; flex: 1; height: 1px; background: linear-gradient(90deg, rgba(148, 163, 184, .5), transparent); }
  .dx-section-title .dx-bar { width: .3rem; height: 1.2rem; border-radius: 4px; background: linear-gradient(180deg, #facc15, #d97706); }

  .dx-charts { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 1024px) {
    .dx-charts { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.25rem; }
    .dx-span2 { grid-column: span 2; }
  }
  .dx-card { position: relative; min-width: 0; background: #fff; border: 1px solid rgba(148, 163, 184, .28); border-radius: 1.1rem; padding: 1rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 28px -16px rgba(15, 23, 42, .18); transition: transform .25s ease, box-shadow .25s ease; overflow: hidden; }
  .dx-card::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 3px;
    background: linear-gradient(90deg, #16285a, #facc15, #10b981); opacity: .55; }
  .dx-card:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(15, 23, 42, .05), 0 22px 40px -18px rgba(15, 23, 42, .28); }
  @media (min-width: 640px) { .dx-card { padding: 1.25rem 1.4rem; } }

  .dx-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: .75rem; margin-bottom: .75rem; }
  .dx-card-title { font-size: .95rem; font-weight: 700; color: #0f1f4d; line-height: 1.3; }
  .dx-card-sub { font-size: .75rem; color: #64748b; margin-top: .15rem; }
  .dx-badge { flex-shrink: 0; width: 2rem; height: 2rem; display: grid; place-items: center; border-radius: .7rem; font-size: .78rem; color: #fff;
    background: linear-gradient(135deg, #16285a, #3b4fa0); box-shadow: 0 6px 12px -8px rgba(22, 40, 90, .4); }
  .dx-badge i { opacity: .82; }
  .dx-badge.gold { background: linear-gradient(135deg, #f59e0b, #facc15); color: #16285a; box-shadow: 0 6px 12px -8px rgba(245, 158, 11, .45); }
  .dx-badge.green { background: linear-gradient(135deg, #059669, #34d399); box-shadow: 0 6px 12px -8px rgba(5, 150, 105, .45); }

  .dx-canvas { position: relative; width: 100%; height: 15rem; }
  .dx-canvas.tall { height: 16rem; }
  @media (min-width: 640px) { .dx-canvas { height: 17rem; } .dx-canvas.tall { height: 18rem; } }
  .dx-canvas canvas { max-width: 100%; }
  .dx-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; text-align: center; }
  .dx-center strong { font-size: 1.9rem; font-weight: 800; line-height: 1; color: #0f1f4d; }
  .dx-center span { font-size: .72rem; font-weight: 600; color: #64748b; margin-top: .25rem; text-transform: uppercase; letter-spacing: .06em; }

  .dx-legend { list-style: none; margin: .9rem 0 0; padding: 0; display: grid; gap: .45rem; }
  .dx-legend li { display: flex; align-items: center; justify-content: space-between; gap: .5rem; font-size: .8rem; color: #334155; }
  .dx-legend li > span:first-child { display: flex; align-items: center; gap: .5rem; min-width: 0; }
  .dx-legend i { width: .7rem; height: .7rem; border-radius: 50%; flex-shrink: 0; }
  .dx-legend b { font-weight: 700; color: #0f1f4d; white-space: nowrap; }
  .dx-empty { display: grid; place-items: center; height: 100%; text-align: center; padding: 1rem; font-size: .85rem; color: #64748b;
    border: 2px dashed rgba(148, 163, 184, .45); border-radius: .9rem; background: rgba(241, 245, 249, .6); }

  .dx-reveal { opacity: 0; transform: translateY(14px); animation: dxUp .65s cubic-bezier(.2, .7, .2, 1) forwards; animation-delay: calc(var(--i, 0) * 80ms); }
  @keyframes dxUp { to { opacity: 1; transform: none; } }
  @keyframes dxFloat { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(-18px, 14px); } }
  @keyframes dxPulse { 70% { box-shadow: 0 0 0 8px rgba(52, 211, 153, 0); } 100% { box-shadow: 0 0 0 0 rgba(52, 211, 153, 0); } }
  @media (prefers-reduced-motion: reduce) {
    .dx-reveal { opacity: 1; transform: none; animation: none; }
    .dx-hero::before, .dx-hero::after, .dx-dot { animation: none; }
    .dx-card, .dx-stats > * { transition: none; }
  }
  body { overflow-x: hidden; }
</style>

<section class="dx-hero dx-reveal mb-6 rounded-2xl bg-navy-800 p-5 text-white sm:p-8" style="--i:0">
  <div class="dx-hero-grid"></div>
  <p class="text-sm font-semibold text-gold-300">Bonjour <?= e(App\Helpers\Auth::user()['nom'] ?? '') ?></p>
  <h2 class="mt-1 text-xl font-bold sm:text-2xl">Vue d'ensemble de la plateforme</h2>
  <p class="mt-2 max-w-2xl text-sm text-navy-100">
    Comptes, structure académique et emplois du temps publiés.
  </p>
  <div class="mt-4 flex flex-wrap gap-2">
    <span class="dx-chip"><span class="dx-dot"></span><?= $fmt($actifs) ?> compte<?= $actifs > 1 ? 's' : '' ?> actif<?= $actifs > 1 ? 's' : '' ?></span>
    <span class="dx-chip"><i class="fa-solid fa-calendar-check"></i><?= $fmt($publies) ?> emploi<?= $publies > 1 ? 's' : '' ?> du temps publié<?= $publies > 1 ? 's' : '' ?></span>
    <span class="dx-chip"><i class="fa-solid fa-clipboard-list"></i><?= $fmt($n('actions_24h')) ?> action<?= $n('actions_24h') > 1 ? 's' : '' ?> / 24 h</span>
  </div>
</section>

<div class="dx-stats dx-reveal grid gap-4 sm:grid-cols-2 xl:grid-cols-4" style="--i:1">
  <?= stat_card('fa-users', 'Comptes utilisateurs', $stats['comptes']) ?>
  <?= stat_card('fa-user-check', 'Comptes actifs', $stats['actifs'], 'green') ?>
  <?= stat_card('fa-chalkboard-user', 'Enseignants', $stats['enseignants']) ?>
  <?= stat_card('fa-user-graduate', 'Étudiants', $stats['etudiants']) ?>
  <?= stat_card('fa-door-open', 'Salles', $stats['salles'], 'gold') ?>
  <?= stat_card('fa-book-open', 'Cours', $stats['cours'], 'gold') ?>
  <?= stat_card('fa-calendar-check', 'Emplois du temps publiés', $stats['publies'], 'green') ?>
  <?= stat_card('fa-clipboard-list', 'Actions journalisées (24 h)', $stats['actions_24h'], 'rose') ?>
</div>

<h3 class="dx-section-title dx-reveal" style="--i:2"><span class="dx-bar"></span>Analyses</h3>

<div class="dx-charts">

  <!-- Activité sur 7 jours -->
  <article class="dx-card dx-span2 dx-reveal" style="--i:3">
    <div class="dx-card-head">
      <div>
        <h4 class="dx-card-title">Activité des 7 derniers jours</h4>
        <p class="dx-card-sub">Nombre d'actions enregistrées dans le journal</p>
      </div>
      <span class="dx-badge gold"><i class="fa-solid fa-chart-line"></i></span>
    </div>
    <div class="dx-canvas tall">
      <?php if ($activite): ?>
        <canvas id="chartActivite" aria-label="Courbe d'activité sur 7 jours" role="img"></canvas>
      <?php else: ?>
        <div class="dx-empty">Aucune donnée d'activité disponible pour le moment.</div>
      <?php endif; ?>
    </div>
  </article>

  <!-- Répartition des comptes -->
  <article class="dx-card dx-reveal" style="--i:4">
    <div class="dx-card-head">
      <div>
        <h4 class="dx-card-title">Répartition des comptes</h4>
        <p class="dx-card-sub">Enseignants, étudiants et autres profils</p>
      </div>
      <span class="dx-badge"><i class="fa-solid fa-users"></i></span>
    </div>
    <div class="dx-canvas" style="height:13rem">
      <canvas id="chartComptes" aria-label="Répartition des comptes" role="img"></canvas>
      <div class="dx-center"><strong><?= $fmt($comptes) ?></strong><span>comptes</span></div>
    </div>
    <ul class="dx-legend">
      <li><span><i style="background:#16285a"></i>Enseignants</span><b><?= $fmt($ens) ?> · <?= $pct($ens) ?>%</b></li>
      <li><span><i style="background:#facc15"></i>Étudiants</span><b><?= $fmt($etu) ?> · <?= $pct($etu) ?>%</b></li>
      <li><span><i style="background:#38bdf8"></i>Autres (admin, responsables…)</span><b><?= $fmt($autres) ?> · <?= $pct($autres) ?>%</b></li>
    </ul>
  </article>

  <!-- Taux de comptes actifs -->
  <article class="dx-card dx-reveal" style="--i:5">
    <div class="dx-card-head">
      <div>
        <h4 class="dx-card-title">Comptes actifs</h4>
        <p class="dx-card-sub">Part des comptes utilisables</p>
      </div>
      <span class="dx-badge green"><i class="fa-solid fa-user-check"></i></span>
    </div>
    <div class="dx-canvas" style="height:13rem">
      <canvas id="chartActifs" aria-label="Taux de comptes actifs" role="img"></canvas>
      <div class="dx-center"><strong><?= $taux ?>%</strong><span>actifs</span></div>
    </div>
    <ul class="dx-legend">
      <li><span><i style="background:#10b981"></i>Actifs</span><b><?= $fmt($actifs) ?></b></li>
      <li><span><i style="background:#cbd5e1"></i>Inactifs</span><b><?= $fmt($inactifs) ?></b></li>
    </ul>
  </article>

  <!-- Ressources -->
  <article class="dx-card dx-span2 dx-reveal" style="--i:6">
    <div class="dx-card-head">
      <div>
        <h4 class="dx-card-title">Ressources de la plateforme</h4>
        <p class="dx-card-sub">Comparaison des principaux éléments gérés</p>
      </div>
      <span class="dx-badge gold"><i class="fa-solid fa-chart-column"></i></span>
    </div>
    <div class="dx-canvas tall">
      <canvas id="chartRessources" aria-label="Comparaison des ressources" role="img"></canvas>
    </div>
  </article>

</div>

<script src="/emploi_temps/public/assets/vendor/chartjs/chart.umd.min.js"></script>
<script>
(function () {
  var DATA = <?= $json ?>;

  if (typeof Chart === 'undefined') {
    document.querySelectorAll('.dx-canvas').forEach(function (c) {
      c.innerHTML = '<div class="dx-empty">Graphiques indisponibles : connexion Internet requise pour charger Chart.js.</div>';
    });
    return;
  }

  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var small = function () { return window.innerWidth < 640; };

  Chart.defaults.font.family = 'Montserrat, system-ui, sans-serif';
  Chart.defaults.font.size = small() ? 11 : 12;
  Chart.defaults.color = '#64748b';
  Chart.defaults.responsive = true;
  Chart.defaults.maintainAspectRatio = false;
  Chart.defaults.animation = reduce ? false : { duration: 1000, easing: 'easeOutQuart' };

  var tooltip = {
    backgroundColor: 'rgba(15, 23, 42, .94)', padding: 10, cornerRadius: 10, boxPadding: 4,
    titleFont: { weight: '700' }, bodyFont: { weight: '600' }
  };
  var gridColor = 'rgba(148, 163, 184, .18)';

  function jourCourt(s) {
    return new Date(s + 'T00:00:00').toLocaleDateString('fr-FR', { weekday: 'short', day: '2-digit' });
  }

  /* 1. Activité : courbe avec dégradé doré */
  var elAct = document.getElementById('chartActivite');
  if (elAct && DATA.activite) {
    var ctx = elAct.getContext('2d');
    var grad = ctx.createLinearGradient(0, 0, 0, 280);
    grad.addColorStop(0, 'rgba(250, 204, 21, .50)');
    grad.addColorStop(1, 'rgba(250, 204, 21, 0)');
    new Chart(ctx, {
      type: 'line',
      data: {
        labels: DATA.activite.labels.map(jourCourt),
        datasets: [{
          label: 'Actions', data: DATA.activite.values, fill: true, backgroundColor: grad,
          borderColor: '#d99a00', borderWidth: 3, tension: .4,
          pointRadius: small() ? 3 : 5, pointHoverRadius: 8,
          pointBackgroundColor: '#fff', pointBorderColor: '#d99a00', pointBorderWidth: 2
        }]
      },
      options: {
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: false }, tooltip: tooltip },
        scales: {
          x: { grid: { display: false }, border: { display: false } },
          y: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: gridColor }, border: { display: false } }
        }
      }
    });
  }

  /* 2. Répartition des comptes : anneau */
  new Chart(document.getElementById('chartComptes'), {
    type: 'doughnut',
    data: {
      labels: ['Enseignants', 'Étudiants', 'Autres'],
      datasets: [{
        data: DATA.comptes, backgroundColor: ['#16285a', '#facc15', '#38bdf8'],
        borderColor: '#fff', borderWidth: 3, hoverOffset: 8, borderRadius: 6
      }]
    },
    options: { cutout: '72%', plugins: { legend: { display: false }, tooltip: tooltip } }
  });

  /* 3. Comptes actifs : anneau de progression */
  new Chart(document.getElementById('chartActifs'), {
    type: 'doughnut',
    data: {
      labels: ['Actifs', 'Inactifs'],
      datasets: [{
        data: DATA.actifs, backgroundColor: ['#10b981', '#e2e8f0'],
        borderWidth: 0, borderRadius: 10, hoverOffset: 6
      }]
    },
    options: { cutout: '78%', plugins: { legend: { display: false }, tooltip: tooltip } }
  });

  /* 4. Ressources : barres horizontales */
  new Chart(document.getElementById('chartRessources'), {
    type: 'bar',
    data: {
      labels: DATA.ressources.labels,
      datasets: [{
        label: 'Total', data: DATA.ressources.values,
        backgroundColor: ['#16285a', '#3b4fa0', '#facc15', '#f59e0b', '#10b981'],
        borderRadius: 10, borderSkipped: false, maxBarThickness: 28
      }]
    },
    options: {
      indexAxis: 'y',
      plugins: { legend: { display: false }, tooltip: tooltip },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0, maxTicksLimit: 5 }, grid: { color: gridColor }, border: { display: false } },
        y: { grid: { display: false }, border: { display: false } }
      }
    }
  });
})();
</script>