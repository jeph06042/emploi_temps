<?php
/**
 * Mon emploi du temps (enseignant) : séances regroupées par filière et par niveau (semestre),
 * chaque groupe étant présenté en grille jour × créneau (écran large) ou en agenda par jour (mobile).
 *
 * @var array $seances séances publiées affectées à l'enseignant
 */
$jours = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
$heure = fn (string $h): string => str_replace(':', 'H', substr($h, 0, 5));
$aujourdhui = (int) date('N') - 1;

// ---- Regroupement par filière puis par niveau (semestre) ----
$groupes = [];
foreach ($seances as $s) {
    $cle = ($s['libelle_filiere'] ?? '') . '|' . str_pad((string) ($s['semestre'] ?? 0), 2, '0', STR_PAD_LEFT);
    $groupes[$cle]['filiere'] = $s['libelle_filiere'] ?? '';
    $groupes[$cle]['niveau'] = (int) ($s['semestre'] ?? 0);
    $groupes[$cle]['seances'][] = $s;
}
ksort($groupes);

// ---- Filtre « filière / niveau » (simple tri d'affichage) ----
$choisi = (string) ($_GET['groupe'] ?? '');
$visibles = $choisi !== '' && isset($groupes[$choisi]) ? [$choisi => $groupes[$choisi]] : $groupes;

$volume = function (array $liste): string {
    $sec = 0;
    foreach ($liste as $s) {
        $sec += max(0, strtotime('2000-01-01 ' . $s['heure_fin']) - strtotime('2000-01-01 ' . $s['heure_debut']));
    }
    return rtrim(rtrim(number_format($sec / 3600, 1, ',', ''), '0'), ',') . ' h';
};

/** Bloc d'une séance : une couleur stable par code de cours. */
$slot = function (array $s, bool $avecHoraire = false) use ($heure): string {
    $c = abs(crc32((string) $s['code_cours'])) % 6;
    $h = '<div class="ui-slot c' . $c . '">';
    if ($avecHoraire) {
        $h .= '<span class="time">' . e($heure($s['heure_debut']) . '-' . $heure($s['heure_fin'])) . '</span>';
    }
    $h .= '<b>' . e($s['code_cours']) . '</b>';
    $h .= '<span style="font-weight:700;text-transform:uppercase">' . e($s['libelle_cours']) . '</span>';
    $h .= '<span style="display:block;margin-top:.25rem"><i class="fa-solid fa-door-open" style="margin-right:.3rem" aria-hidden="true"></i>' . e($s['libelle_salle']) . '</span>';
    if (($s['type_seance'] ?? 'CM') !== 'CM') {
        $h .= '<em style="display:block">' . e($s['type_seance']) . '</em>';
    }
    if (!empty($s['intervenants']) && strpos((string) $s['intervenants'], ',') !== false) {
        $h .= '<span style="display:block;margin-top:.2rem;color:#64748b">' . e($s['intervenants']) . '</span>';
    }
    return $h . '</div>';
};
?>
<section class="ui-hero no-print" data-reveal>
  <p class="ui-hero-kicker">Espace enseignant · Planning personnel</p>
  <h2>Mon emploi du temps</h2>
  <p class="ui-hero-text">
    Vos séances telles qu'elles figurent dans les emplois du temps publiés, classées par filière et par niveau.
    Les brouillons ne sont pas visibles.
  </p>
  <?php if ($groupes): ?>
    <div class="ui-chips">
      <span class="ui-chip"><i class="fa-solid fa-sitemap" aria-hidden="true"></i><?= count($groupes) ?> filière<?= count($groupes) > 1 ? 's' : '' ?> / niveau<?= count($groupes) > 1 ? 'x' : '' ?></span>
      <span class="ui-chip"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i><?= count($seances) ?> séance<?= count($seances) > 1 ? 's' : '' ?></span>
    </div>
  <?php endif; ?>
</section>

<section class="ui-card ui-formwrap no-print" data-reveal>
  <form method="get" class="ui-toolbar" style="align-items:flex-end">
    <div class="ui-field" style="flex:1 1 16rem">
      <label for="groupe" class="ui-label">Filière et niveau</label>
      <select id="groupe" name="groupe" onchange="this.form.submit()">
        <option value="">Toutes mes filières</option>
        <?php foreach ($groupes as $cle => $g): ?>
          <option value="<?= e($cle) ?>" <?= $choisi === $cle ? 'selected' : '' ?>><?= e($g['filiere']) ?> · Semestre <?= (int) $g['niveau'] ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="ui-btn"><i class="fa-solid fa-filter" aria-hidden="true"></i>Afficher</button>
    <a href="<?= e(url('enseignant/emploi')) ?>" class="ui-btn ghost">Réinitialiser</a>
    <button type="button" onclick="window.print()" class="ui-btn ghost"><i class="fa-solid fa-print" aria-hidden="true"></i>Imprimer</button>
  </form>
</section>

<?php if (!$groupes): ?>
  <section class="ui-card"><div class="ui-void"><span class="ic"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span><strong>Aucune séance</strong>Aucune séance publiée ne vous est affectée pour le moment.</div></section>
<?php endif; ?>

<?php foreach ($visibles as $g): ?>
  <?php
    // Colonnes : lundi → samedi (dimanche seulement s'il est utilisé)
    $nbJours = array_filter($g['seances'], fn ($s) => (int) date('N', strtotime($s['date_seance'])) === 7) ? 7 : 6;
    // Lignes : un créneau par plage horaire distincte, dans l'ordre
    $lignes = [];
    foreach ($g['seances'] as $s) {
        $lignes[substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5)] = [$s['heure_debut'], $s['heure_fin']];
    }
    ksort($lignes);
    $grille = [];
    foreach ($g['seances'] as $s) {
        $k = substr($s['heure_debut'], 0, 5) . '-' . substr($s['heure_fin'], 0, 5);
        $grille[$k][(int) date('N', strtotime($s['date_seance'])) - 1][] = $s;
    }
  ?>
  <section class="ui-card flush" data-reveal style="break-inside:avoid">
    <header class="ui-gridhead">
      <div>
        <h3><?= e($g['filiere']) ?></h3>
        <p><?= count($g['seances']) ?> séance(s) · <?= e($volume($g['seances'])) ?> par semaine</p>
      </div>
      <span class="ui-pill gold">Niveau · Semestre <?= (int) $g['niveau'] ?></span>
    </header>

    <!-- Grille (écran large et impression) -->
    <div class="ui-gridwrap ui-scroll">
      <table class="ui-gridtable">
        <thead>
          <tr>
            <th style="width:11%">Horaires</th>
            <?php for ($i = 0; $i < $nbJours; $i++): ?>
              <th class="<?= $i === $aujourdhui ? 'is-today' : '' ?>"><?= e($jours[$i]) ?></th>
            <?php endfor; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lignes as $k => [$debut, $fin]): ?>
            <tr>
              <td class="h"><?= e($heure($debut) . '-' . $heure($fin)) ?></td>
              <?php for ($i = 0; $i < $nbJours; $i++): ?>
                <td class="<?= $i === $aujourdhui ? 'is-today' : '' ?>">
                  <?php foreach ($grille[$k][$i] ?? [] as $s): ?><?= $slot($s) ?><?php endforeach; ?>
                </td>
              <?php endfor; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Agenda par jour (mobile) -->
    <div class="ui-agenda">
      <?php for ($i = 0; $i < $nbJours; $i++):
          $duJour = [];
          foreach ($lignes as $k => $_) { foreach ($grille[$k][$i] ?? [] as $s) { $duJour[] = $s; } }
          if (!$duJour) { continue; } ?>
        <h4 class="<?= $i === $aujourdhui ? 'is-today' : '' ?>"><?= e($jours[$i]) ?></h4>
        <?php foreach ($duJour as $s): ?><?= $slot($s, true) ?><?php endforeach; ?>
      <?php endfor; ?>
    </div>
  </section>
<?php endforeach; ?>
