<?php
/** @var array $stats */
$h     = (int) date('G');
$salut = ($h < 5 || $h >= 18) ? 'Bonsoir' : 'Bonjour';
$n     = static fn (string $k): int => (int) ($stats[$k] ?? 0);
?>
<section class="ui-hero" data-reveal>
  <div class="ui-hero-row">
    <div>
      <p class="ui-hero-kicker"><?= e($salut) ?> <?= e(App\Helpers\Auth::user()['nom'] ?? '') ?></p>
      <h2>Votre espace <span class="em">enseignant</span></h2>
      <p class="ui-hero-text">Accédez à votre planning publié, à vos cours attribués et à la gestion de vos disponibilités.</p>
    </div>
    <div class="ui-hero-clock"><strong data-clock><?= e(date('H:i')) ?></strong><span><?= e(date_fr()) ?></span></div>
  </div>
</section>

<div class="ui-grid-stats c3" data-reveal style="--i:1">
  <a href="<?= e(url('enseignant/cours')) ?>" class="ui-stat">
    <span class="ui-badge"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Cours qui vous sont attribués</span><span class="ui-stat-value" data-count="<?= $n('cours') ?>"><?= $n('cours') ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('enseignant/emploi')) ?>" class="ui-stat green">
    <span class="ui-badge green"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Séances à venir (publiées)</span><span class="ui-stat-value" data-count="<?= $n('seances') ?>"><?= $n('seances') ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('enseignant/disponibilites')) ?>" class="ui-stat gold">
    <span class="ui-badge gold"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
    <span class="ui-stat-body"><span class="ui-stat-label">Créneaux de disponibilité déclarés</span><span class="ui-stat-value" data-count="<?= $n('dispos') ?>"><?= $n('dispos') ?></span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
</div>

<h3 class="ui-section-title" data-reveal style="--i:2">Accès rapide</h3>
<div class="ui-actions-grid" style="grid-template-columns:repeat(auto-fit,minmax(15rem,1fr));margin-top:0;--i:3" data-reveal>
  <a href="<?= e(url('enseignant/emploi')) ?>" class="ui-action primary">
    <span class="ui-badge"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i></span>
    <span><strong>Mon emploi du temps</strong><span class="t">Vos séances par filière</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('enseignant/cours')) ?>" class="ui-action">
    <span class="ui-badge"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i></span>
    <span><strong>Mes cours</strong><span class="t">Enseignements dont vous êtes titulaire</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('enseignant/disponibilites')) ?>" class="ui-action">
    <span class="ui-badge green"><i class="fa-solid fa-user-clock" aria-hidden="true"></i></span>
    <span><strong>Mes disponibilités</strong><span class="t">Matin, après-midi, journée</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
  <a href="<?= e(url('enseignant/signalements')) ?>" class="ui-action">
    <span class="ui-badge rose"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i></span>
    <span><strong>Signaler un conflit</strong><span class="t">Prévenir le responsable</span></span>
    <i class="fa-solid fa-arrow-right go" aria-hidden="true"></i>
  </a>
</div>
