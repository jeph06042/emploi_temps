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

    $seances ??= \App\Config\Database::all(
        "SELECT s.id_seance, c.code_cours, s.date_seance FROM seance s
         JOIN cours c ON c.id_cours = s.id_cours JOIN emploi_temps e ON e.id_emploi = s.id_emploi
         WHERE e.id_emploi = ?",
        [$emploi['id_emploi'] ?? 0]
    );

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
?>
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

<section class="ui-card" data-reveal style="--i:2">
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
