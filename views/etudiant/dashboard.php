<?php
/** @var array $profil @var ?array $emploi @var array $seances @var array $notifications @var int $nonLues */

// Repli de sécurité : si le contrôleur ne fournit pas ces données, on les charge ici pour l'étudiant connecté.
try {
    $idUtil = (int) \App\Helpers\Auth::id();
    $profil ??= \App\Config\Database::row(
        'SELECT p.prenom, p.nom, fo.libelle_formation, fi.libelle_filiere, et.niveau, et.id_formation, et.id_filiere
         FROM utilisateur u JOIN etudiant et ON et.id_pers = u.id_pers JOIN personne p ON p.id_pers = et.id_pers
         JOIN formation fo ON fo.id_formation = et.id_formation JOIN filiere fi ON fi.id_filiere = et.id_filiere
         WHERE u.id_utilisateur = ?',
        [$idUtil]
    );
    $profil = is_array($profil) ? $profil : [];
    $profil += ['prenom' => '', 'nom' => '', 'libelle_formation' => '', 'libelle_filiere' => '', 'niveau' => 0, 'id_formation' => 0, 'id_filiere' => 0];

    $emploi ??= \App\Config\Database::row(
        "SELECT e.id_emploi, e.date_debut, e.date_fin FROM emploi_temps e JOIN semestre sm ON sm.id_semestre = e.id_semestre
         JOIN annee_acad a ON a.id_annee = sm.id_annee AND a.est_courante = 1
         WHERE e.id_formation = ? AND e.id_filiere = ? AND CEIL(sm.numero / 2) = ? AND e.statut = 'PUBLIE' ORDER BY sm.numero DESC, e.date_publication DESC LIMIT 1",
        [$profil['id_formation'], $profil['id_filiere'], $profil['niveau']]
    ) ?: null;

    $seances ??= \App\Models\EspaceEtudiant::seances((int) \App\Helpers\Auth::persId());

    $notifications ??= \App\Config\Database::all(
        'SELECT id_notification, titre, message, lien, est_lue, date_creation FROM notification WHERE id_utilisateur = ? AND supprimee_le IS NULL ORDER BY date_creation DESC LIMIT 5',
        [$idUtil]
    );
    $nonLues ??= (int) \App\Config\Database::val('SELECT COUNT(*) FROM notification WHERE id_utilisateur = ? AND est_lue = 0 AND supprimee_le IS NULL', [$idUtil]);
} catch (\Throwable $e) {
    $profil ??= ['prenom' => '', 'nom' => '', 'libelle_formation' => '', 'libelle_filiere' => '', 'niveau' => 0];
    $emploi ??= null;
    $seances ??= [];
    $notifications ??= [];
    $nonLues ??= 0;
}
$seances = is_array($seances) ? $seances : [];
$notifications = is_array($notifications) ? $notifications : [];
$h          = (int) date('G');
$salut      = ($h < 5 || $h >= 18) ? 'Bonsoir' : 'Bonjour';
$nbCours    = count($seances ? array_unique(array_column($seances, 'code_cours')) : []);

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

$jours     = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam'];
$creneaux  = [['07:30', '11:30'], ['12:00', '16:00']];
$semaine   = [];   // [jour][créneau] => séances
$prochaine = null;
$maintenant = new DateTimeImmutable();

foreach ($seances as $s) {
    if (!isset($s['heure_debut'], $s['heure_fin'], $emploi['date_debut'], $emploi['date_fin'])) {
        continue;
    }
    // La séance se répète chaque semaine : seul le JOUR de date_seance compte.
    $jour = (int) date('N', strtotime($s['date_seance']));
    foreach ($creneaux as $i => [$d, $f]) {
        if (substr($s['heure_debut'], 0, 5) < $f && substr($s['heure_fin'], 0, 5) > $d) {
            $semaine[$jour][$i][] = $s;
        }
    }
    $depart = max($maintenant->setTime(0, 0), new DateTimeImmutable($emploi['date_debut']));
    $date   = $depart->modify('+' . (($jour - (int) $depart->format('N') + 7) % 7) . ' days');
    if (new DateTimeImmutable($date->format('Y-m-d') . ' ' . $s['heure_fin']) <= $maintenant) {
        $date = $date->modify('+7 days');
    }
    $quand = $date->format('Y-m-d') . ' ' . $s['heure_debut'];
    if ($date->format('Y-m-d') <= $emploi['date_fin'] && (!$prochaine || $quand < $prochaine['quand'])) {
        $prochaine = $s + ['quand' => $quand];
    }
}
?>
<style>
  .ed-grid { display: grid; gap: 1.25rem; margin-bottom: 1.25rem; grid-template-columns: minmax(0, 1fr); }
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
  @media (min-width: 700px) and (max-width: 1199px) { .ed-side { grid-template-columns: minmax(0, 1fr); } }
  @media (min-width: 1200px) { .ed-grid { grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr); } }
</style>
<section class="ui-hero" data-reveal>
  <div class="ui-hero-row">
    <div>
      <p class="ui-hero-kicker">Espace étudiant · ENSPD</p>
      <h2><?= e($salut) ?>, <span class="em"><?= e($profil['prenom']) ?> <?= e($profil['nom']) ?></span></h2>
      <div class="ui-chips">
        <span class="ui-chip"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><?= e($profil['libelle_formation']) ?></span>
        <span class="ui-chip"><i class="fa-solid fa-sitemap" aria-hidden="true"></i><?= e($profil['libelle_filiere']) ?></span>
        <span class="ui-chip"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Niveau <?= (int) $profil['niveau'] ?></span>
      </div>
    </div>
    <div class="ui-hero-clock"><strong data-clock><?= e(date('H:i')) ?></strong><span><?= e(date_fr()) ?></span></div>
  </div>
</section>

<div class="ui-grid-stats c3" data-reveal style="--i:1">
  <a href="<?= e(url('etudiant/emploi')) ?>" class="ui-stat">
    <span class="ui-stat-body"><span class="ui-stat-label">Emploi du temps</span><span class="ui-stat-text"><?= $emploi ? 'Consulter les séances' : 'Aucune publication' ?></span></span>
  </a>
  <a href="<?= e(url('etudiant/cours')) ?>" class="ui-stat green">
    <span class="ui-stat-body"><span class="ui-stat-label">Cours programmés</span><span class="ui-stat-value" data-count="<?= (int) $nbCours ?>"><?= (int) $nbCours ?></span></span>
  </a>
  <a href="<?= e(url('etudiant/notifications')) ?>" class="ui-stat gold">
    <span class="ui-stat-body"><span class="ui-stat-label">Notifications non lues</span><span class="ui-stat-value" data-count="<?= (int) $nonLues ?>"><?= (int) $nonLues ?></span></span>
  </a>
</div>

<div class="ed-grid" data-reveal style="--i:2">
  <section class="ui-card">
    <div class="ui-head"><div><h3 class="ui-title">Ma semaine</h3></div><a class="ui-link" href="<?= e(url('etudiant/emploi')) ?>">Détails</a></div>
    <div class="ed-week">
      <?php foreach ($jours as $num => $nom): ?>
        <div class="ed-day">
          <b><?= e($nom) ?></b>
          <?php foreach ($creneaux as $i => [$d, $f]): $cours = $semaine[$num][$i] ?? []; ?>
            <div class="ed-slot <?= $cours ? 'cours' : '' ?>">
              <small><?= e(str_replace(':', 'H', $d)) ?></small>
              <?php foreach ($cours as $c): ?><strong title="<?= e($c['libelle_cours']) ?>"><?= e($abrege($c['libelle_cours'])) ?></strong><?= e($c['libelle_salle']) ?><?php endforeach; ?>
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
        <p><?= e($prochaine['libelle_salle']) ?></p>
        <p><?= e($prochaine['enseignants'] ?? '') ?></p>
      <?php else: ?>
        <p>Aucune séance à venir.</p>
      <?php endif; ?>
    </section>
  </div>
</div>

<section class="ui-card" data-reveal style="--i:3">
  <div class="ui-head">
    <span class="ui-badge gold"><i class="fa-regular fa-bell" aria-hidden="true"></i></span>
    <div><h3 class="ui-title">Dernières notifications</h3></div>
    <a class="ui-link" href="<?= e(url('etudiant/notifications')) ?>">Tout voir <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
  </div>
  <?php if (!$notifications): ?>
    <div class="ui-void"><span class="ic"><i class="fa-regular fa-bell-slash" aria-hidden="true"></i></span><strong>Rien à signaler</strong>Vous n'avez aucune notification pour le moment.</div>
  <?php else: ?>
    <ul class="ui-feed">
      <?php foreach ($notifications as $n): ?>
        <li class="ui-notif <?= !$n['est_lue'] ? 'unread' : '' ?>">
          <span class="ic <?= !$n['est_lue'] ? 'gold' : 'slate' ?>"><i class="fa-solid <?= !$n['est_lue'] ? 'fa-bell' : 'fa-envelope-open' ?>" aria-hidden="true"></i></span>
          <div class="ui-notif-body">
            <p class="ttl" style="margin:0"><?= e($n['titre']) ?> <?php if (!$n['est_lue']): ?><span class="ui-pill wait" style="margin-left:.35rem">Nouveau</span><?php endif; ?></p>
            <p><?= e($n['message']) ?></p>
            <time><?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?></time>
          </div>
          <?php if (!empty($n['lien'])): ?>
            <div class="ui-notif-act">
              <form method="post" action="<?= e(url('etudiant/notifications/' . (int) $n['id_notification'] . '/ouvrir')) ?>">
                <?= \App\Helpers\Csrf::field() ?>
                <button type="submit" class="ui-btn sm">Consulter <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
              </form>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>