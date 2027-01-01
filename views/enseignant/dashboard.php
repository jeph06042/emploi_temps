<?php
/** @var array $stats */
$h     = (int) date('G');
$salut = ($h < 5 || $h >= 18) ? 'Bonsoir' : 'Bonjour';
$n     = static fn (string $k): int => (int) ($stats[$k] ?? 0);

// Données des blocs « Ma semaine », « Prochaine séance » et « Notifications »
$pers     = (int) \App\Helpers\Auth::persId();
$seances  = \App\Config\Database::all(
    "SELECT s.date_seance, s.heure_debut, s.heure_fin, c.code_cours, c.libelle_cours, sa.libelle_salle,
            fi.libelle_filiere, e.date_debut, e.date_fin
     FROM seance_enseignant se
     JOIN seance s ON s.id_seance = se.id_seance
     JOIN emploi_temps e ON e.id_emploi = s.id_emploi AND e.statut = 'PUBLIE' AND e.date_fin >= CURDATE()
     JOIN cours c ON c.id_cours = s.id_cours
     JOIN salle sa ON sa.id_salle = s.id_salle
     JOIN filiere fi ON fi.id_filiere = e.id_filiere
     WHERE se.id_pers = ?
     ORDER BY s.heure_debut",
    [$pers]
);
$dispos = \App\Models\EspaceEnseignant::disponibilites($pers);
$notifs = \App\Config\Database::all(
    'SELECT titre, est_lue, date_creation FROM notification WHERE id_utilisateur = ? AND supprimee_le IS NULL ORDER BY date_creation DESC LIMIT 3',
    [(int) \App\Helpers\Auth::id()]
);

// Nom court et lisible d'un cours : « Théorie des champs » => « Théor. Champs »
$abrege = static function (string $nom): string {
    $vides = ['de','des','du','d','la','le','les','l','et','à','a','au','aux','en','un','une','pour','sur','dans','général','généraux','générale','générales','introduction'];
    $mots  = [];
    foreach (preg_split("/[\s'’\-,():]+/u", $nom, -1, PREG_SPLIT_NO_EMPTY) as $m) {
        if (!in_array(mb_strtolower($m), $vides, true)) {
            $m = mb_strtoupper(mb_substr($m, 0, 1)) . mb_substr($m, 1);
            $mots[] = $m;
        }
    }
    if (count($mots) > 1) {
        $mots = array_map(static fn (string $m): string => mb_strlen($m) > 7 ? mb_substr($m, 0, 5) . '.' : $m, array_slice($mots, 0, 3));
    }
    return $mots ? implode(' ', $mots) : $nom;
};

$jours    = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam'];
$creneaux = [['07:30', '11:30'], ['12:00', '16:00']];
$semaine  = [];   // [jour][créneau] => séances
$prochaine = null;
$maintenant = new DateTimeImmutable();

foreach ($seances as $s) {
    // La séance se répète chaque semaine : seul le JOUR de date_seance compte.
    $jour = (int) date('N', strtotime($s['date_seance']));
    foreach ($creneaux as $i => [$d, $f]) {
        if (substr($s['heure_debut'], 0, 5) < $f && substr($s['heure_fin'], 0, 5) > $d) {
            // La clé évite les doublons d'un cours commun à plusieurs filières
            $semaine[$jour][$i][$s['code_cours'] . '|' . $s['libelle_salle']] = $s;
        }
    }
    $depart = max($maintenant->setTime(0, 0), new DateTimeImmutable($s['date_debut']));
    $date   = $depart->modify('+' . (($jour - (int) $depart->format('N') + 7) % 7) . ' days');
    if (new DateTimeImmutable($date->format('Y-m-d') . ' ' . $s['heure_fin']) <= $maintenant) {
        $date = $date->modify('+7 days');
    }
    $quand = $date->format('Y-m-d') . ' ' . $s['heure_debut'];
    if ($date->format('Y-m-d') <= $s['date_fin'] && (!$prochaine || $quand < $prochaine['quand'])) {
        $prochaine = $s + ['quand' => $quand];
    }
}
// Le compteur affiche les séances hebdomadaires publiées
$stats['seances'] = count($seances);
?>
<style>
  .ed-grid { display: grid; gap: 1.25rem; margin-top: 1.75rem; grid-template-columns: minmax(0, 1fr); }
  .ed-grid .ui-card { margin: 0; }
  .ed-side { display: grid; gap: 1.25rem; align-content: start; min-width: 0; }
  .ed-week { display: grid; gap: .5rem; grid-template-columns: minmax(0, 1fr); }
  .ed-day { display: grid; gap: .5rem; grid-template-columns: 2.5rem repeat(2, minmax(0, 1fr)); align-items: stretch; }
  .ed-day > b { align-self: center; color: var(--ui-ink); font-size: .85rem; }
  .ed-slot { min-height: 4.2rem; min-width: 0; padding: .45rem .55rem; border: 1px dashed var(--ui-line); border-radius: .7rem; font-size: .75rem; color: var(--ui-muted); overflow-wrap: anywhere; }
  .ed-slot small { display: block; font-size: .68rem; }
  .ed-slot strong { display: block; font-size: .82rem; }
  .ed-slot.cours { border: 0; background: #16285a; color: #fff; }
  .ed-slot.cours strong { color: #facc15; }
  .ed-slot.dispo { border: 1px solid #10b981; background: rgba(16, 185, 129, .12); }
  .ed-slot.indispo { border: 1px solid #f43f5e; background: rgba(244, 63, 94, .1); }
  .ed-next strong { display: block; color: var(--ui-ink); font-size: 1.05rem; }
  .ed-next p, .ed-list p { margin: .25rem 0 0; color: var(--ui-muted); font-size: .88rem; }
  .ed-list { list-style: none; margin: 0; padding: 0; }
  .ed-list li { padding: .6rem 0; border-top: 1px solid var(--ui-line); color: var(--ui-ink); font-size: .9rem; overflow-wrap: anywhere; }
  .ed-list li.new { font-weight: 800; }
  @media (max-width: 1199px) { .ed-side { order: -1; } }
  @media (min-width: 700px) {
    .ed-week { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .ed-day { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto 1fr 1fr; }
    .ed-day > b { text-align: center; }
  }
  @media (min-width: 700px) and (max-width: 1199px) { .ed-side { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (min-width: 1200px) { .ed-grid { grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr); } }
</style>
<section class="ui-hero" data-reveal>
  <div class="ui-hero-row">
    <div>
      <p class="ui-hero-kicker"><?= e($salut) ?> <?= e(App\Helpers\Auth::user()['nom'] ?? '') ?></p>
      <h2>Votre espace <span class="em">enseignant</span></h2>
    </div>
    <div class="ui-hero-clock"><strong data-clock><?= e(date('H:i')) ?></strong><span><?= e(date_fr()) ?></span></div>
  </div>
</section>

<div class="ui-grid-stats c3" data-reveal style="--i:1">
  <a href="<?= e(url('enseignant/cours')) ?>" class="ui-stat">
    <span class="ui-stat-body"><span class="ui-stat-label">Cours qui vous sont attribués</span><span class="ui-stat-value" data-count="<?= $n('cours') ?>"><?= $n('cours') ?></span></span>
  </a>
  <a href="<?= e(url('enseignant/emploi')) ?>" class="ui-stat green">
    <span class="ui-stat-body"><span class="ui-stat-label">Séances par semaine (publiées)</span><span class="ui-stat-value" data-count="<?= $n('seances') ?>"><?= $n('seances') ?></span></span>
  </a>
  <a href="<?= e(url('enseignant/disponibilites')) ?>" class="ui-stat gold">
    <span class="ui-stat-body"><span class="ui-stat-label">Créneaux de disponibilité déclarés</span><span class="ui-stat-value" data-count="<?= $n('dispos') ?>"><?= $n('dispos') ?></span></span>
  </a>
</div>

<h3 class="ui-section-title" data-reveal style="--i:2">Accès rapide</h3>
<div class="ui-actions-grid" style="grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));margin-top:0;--i:3" data-reveal>
  <a href="<?= e(url('enseignant/emploi')) ?>" class="ui-action primary">
    <span class="ui-badge"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
    <span><strong>Mon emploi du temps</strong><span class="t">Vos séances par filière</span></span>
  </a>
  <a href="<?= e(url('enseignant/cours')) ?>" class="ui-action">
    <span class="ui-badge"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i></span>
    <span><strong>Mes cours</strong><span class="t">Enseignements dont vous êtes titulaire</span></span>
  </a>
  <a href="<?= e(url('enseignant/disponibilites')) ?>" class="ui-action">
    <span class="ui-badge green"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
    <span><strong>Mes disponibilités</strong><span class="t">Matin, après-midi, journée</span></span>
  </a>
  <a href="<?= e(url('enseignant/signalements')) ?>" class="ui-action">
    <span class="ui-badge rose"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
    <span><strong>Signaler un conflit</strong><span class="t">Prévenir le responsable</span></span>
  </a>
</div>

<div class="ed-grid" data-reveal style="--i:4">
  <section class="ui-card">
    <div class="ui-head"><div><h3 class="ui-title">Ma semaine</h3></div><a class="ui-link" href="<?= e(url('enseignant/emploi')) ?>">Détails</a></div>
    <div class="ed-week">
      <?php foreach ($jours as $num => $nom): ?>
        <div class="ed-day">
          <b><?= e($nom) ?></b>
          <?php foreach ($creneaux as $i => [$d, $f]):
              $cours = $semaine[$num][$i] ?? [];
              $dispo = null;
              foreach ($dispos as $x) {
                  if ($x['jour'] === strtoupper(['Lun' => 'lundi', 'Mar' => 'mardi', 'Mer' => 'mercredi', 'Jeu' => 'jeudi', 'Ven' => 'vendredi', 'Sam' => 'samedi'][$nom])
                      && substr($x['heure_debut'], 0, 5) < $f && substr($x['heure_fin'], 0, 5) > $d) {
                      $dispo = $x['type_dispo'];
                  }
              }
              $classe = $cours ? 'cours' : ($dispo === 'DISPONIBLE' ? 'dispo' : ($dispo === 'INDISPONIBLE' ? 'indispo' : ''));
          ?>
            <div class="ed-slot <?= $classe ?>">
              <small><?= e(str_replace(':', 'H', $d)) ?></small>
              <?php if ($cours): ?>
                <?php foreach ($cours as $c): ?><strong title="<?= e($c['libelle_cours']) ?>"><?= e($abrege($c['libelle_cours'])) ?></strong><?= e($c['libelle_salle']) ?><?php endforeach; ?>
              <?php elseif ($dispo): ?>
                <?= $dispo === 'DISPONIBLE' ? 'Disponible' : 'Indisponible' ?>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <div class="ed-side">
    <section class="ui-card ed-next">
      <div class="ui-head"><div><h3 class="ui-title">Prochaine séance</h3></div></div>
      <?php if ($prochaine): ?>
        <strong><?= e($prochaine['libelle_cours']) ?></strong>
        <p><?= e(date('d/m/Y', strtotime($prochaine['quand']))) ?> à <?= e(date('H\Hi', strtotime($prochaine['quand']))) ?></p>
        <p><?= e($prochaine['libelle_salle']) ?> · <?= e($prochaine['libelle_filiere']) ?></p>
      <?php else: ?>
        <p>Aucune séance publiée.</p>
        <p><a class="ui-link" href="<?= e(url('enseignant/disponibilites')) ?>">Déclarer mes disponibilités</a></p>
      <?php endif; ?>
    </section>

    <section class="ui-card">
      <div class="ui-head"><div><h3 class="ui-title">Notifications</h3></div><a class="ui-link" href="<?= e(url('enseignant/notifications')) ?>">Tout voir</a></div>
      <?php if (!$notifs): ?>
        <div class="ed-list"><p>Aucune notification.</p></div>
      <?php else: ?>
        <ul class="ed-list">
          <?php foreach ($notifs as $x): ?>
            <li class="<?= $x['est_lue'] ? '' : 'new' ?>"><?= e($x['titre']) ?><p><?= e(date('d/m/Y H:i', strtotime($x['date_creation']))) ?></p></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
</div>