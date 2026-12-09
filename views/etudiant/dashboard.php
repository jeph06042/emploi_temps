<?php
/** @var array $profil @var ?array $emploi @var array $seances @var array $notifications @var int $nonLues */
$h          = (int) date('G');
$salut      = ($h < 5 || $h >= 18) ? 'Bonsoir' : 'Bonjour';
$nbCours    = count($seances ? array_unique(array_column($seances, 'code_cours')) : []);
?>
<section class="ui-hero" data-reveal>
  <div class="ui-hero-row">
    <div>
      <p class="ui-hero-kicker">Espace étudiant · ENSPD</p>
      <h2><?= e($salut) ?>, <span class="em"><?= e($profil['prenom']) ?> <?= e($profil['nom']) ?></span></h2>
      <p class="ui-hero-text">Retrouvez votre emploi du temps publié, vos cours et vos notifications au même endroit.</p>
      <div class="ui-chips">
        <span class="ui-chip"><i class="fa-solid fa-graduation-cap" aria-hidden="true"></i><?= e($profil['libelle_formation']) ?></span>
        <span class="ui-chip"><i class="fa-solid fa-sitemap" aria-hidden="true"></i><?= e($profil['libelle_filiere']) ?></span>
        <span class="ui-chip"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Semestre <?= (int) $profil['numero_semestre'] ?></span>
      </div>
    </div>
    <div class="ui-hero-clock"><strong data-clock><?= e(date('H:i')) ?></strong><span><?= e(date_fr()) ?></span></div>
  </div>
</section>

<div class="ui-grid-stats c3" data-reveal style="--i:1">
  <a href="<?= e(url('etudiant/emploi')) ?>" class="ui-stat">
    <span class="ui-badge"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Emploi du temps</span><span class="ui-stat-text"><?= $emploi ? 'Consulter les séances' : 'Aucune publication' ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('etudiant/cours')) ?>" class="ui-stat green">
    <span class="ui-badge green"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Cours programmés</span><span class="ui-stat-value" data-count="<?= (int) $nbCours ?>"><?= (int) $nbCours ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('etudiant/notifications')) ?>" class="ui-stat gold">
    <span class="ui-badge gold"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Notifications non lues</span><span class="ui-stat-value" data-count="<?= (int) $nonLues ?>"><?= (int) $nonLues ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
</div>

<section class="ui-card" data-reveal style="--i:2">
  <div class="ui-head">
    <span class="ui-badge gold"><i class="fa-regular fa-bell" aria-hidden="true"></i></span>
    <div><h3 class="ui-title">Dernières notifications</h3><p class="ui-sub">Les informations les plus récentes concernant votre parcours.</p></div>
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
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
