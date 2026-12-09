<?php
use App\Config\Config;
use App\Helpers\Csrf;
$inst = Config::get('app.institution');
?>
<div class="auth-wrap">

  <!-- Panneau institutionnel -->
  <section class="auth-art" aria-label="Présentation">
    <div class="auth-grid" aria-hidden="true"></div>

    <div class="flex items-center gap-4">
      <img src="<?= e(asset('images/favicon.svg')) ?>" alt="" style="width:3.4rem;height:3.4rem;filter:drop-shadow(0 0 16px rgba(250,204,21,.6))">
      <div class="leading-tight">
        <p class="text-lg font-bold"><?= e($inst['sigle']) ?></p>
        <p class="text-sm" style="color:#b3c5e3"><?= e($inst['universite']) ?></p>
      </div>
    </div>

    <div style="max-width:32rem">
      <p class="mb-3 text-sm font-semibold ui-shine-text" style="display:inline-block"><?= e($inst['pays']) ?> · <?= e($inst['devise']) ?></p>
      <h1>Les emplois du temps, <span class="ui-shine-text">sans conflit</span> de salle ni d'enseignant.</h1>
      <p class="mt-5" style="color:#b3c5e3;line-height:1.6">Planifiez, vérifiez et publiez les emplois du temps de chaque filière. Les étudiants sont prévenus dès la publication.</p>
      <ul class="auth-points">
        <li><span class="ic"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>Détection automatique des conflits</li>
        <li><span class="ic"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>Notifications dès la publication</li>
        <li><span class="ic"><i class="fa-solid fa-mobile-screen" aria-hidden="true"></i></span>Consultable partout, sur téléphone comme sur ordinateur</li>
      </ul>
    </div>

    <div class="auth-mock" aria-hidden="true">
      <div>Lundi · 07H30-09H30<small>Exemple de séance</small></div>
      <div>Mardi · 09H45-11H30<small>Aucun conflit détecté</small></div>
      <div>Jeudi · 12H00-14H00<small>Emploi du temps publié</small></div>
    </div>

    <p class="text-xs" style="color:#86a1cf"><?= e($inst['ecole']) ?></p>
  </section>

  <!-- Formulaire -->
  <section class="auth-panel">
    <div class="auth-card">
      <div class="auth-logo">
        <img src="<?= e(asset('images/favicon.svg')) ?>" alt="">
        <div class="leading-tight">
          <p class="font-bold text-navy-900"><?= e(Config::get('app.name')) ?></p>
          <p class="text-xs text-slate-500"><?= e($inst['sigle']) ?> · <?= e($inst['universite']) ?></p>
        </div>
      </div>

      <h2 style="margin:0;font-size:1.7rem;font-weight:800;color:#0f1f4d">Connexion</h2>
      <p class="ui-sub" style="margin:.35rem 0 1.5rem">Utilisez l'identifiant fourni par l'administration.</p>

      <?php require VIEW_PATH . '/layouts/partials/flash.php'; ?>

      <form method="post" action="<?= e(url('login')) ?>" data-validate data-loading novalidate class="auth-form ui-form">
        <?= Csrf::field() ?>

        <div class="ui-field" data-field>
          <label for="identifiant" class="ui-label">Identifiant ou adresse e-mail</label>
          <div class="ui-iconfield">
            <i class="fa-solid fa-user lead" aria-hidden="true"></i>
            <input id="identifiant" name="identifiant" type="text" required autocomplete="username" autofocus maxlength="150"
                   value="<?= old('identifiant') ?>" class="ui-input">
          </div>
          <p data-error-for="identifiant" class="ui-err hidden">Saisissez votre identifiant.</p>
        </div>

        <div class="ui-field" data-field>
          <label for="mot_de_passe" class="ui-label">Mot de passe</label>
          <div class="ui-iconfield">
            <i class="fa-solid fa-lock lead" aria-hidden="true"></i>
            <input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password" maxlength="200" class="ui-input pr">
            <button type="button" class="eye" data-toggle-password="mot_de_passe" aria-label="Afficher le mot de passe"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
          </div>
          <p class="ui-hint-caps" data-caps hidden><i class="fa-solid fa-arrow-up" aria-hidden="true"></i>Verrouillage majuscules activé</p>
          <p data-error-for="mot_de_passe" class="ui-err hidden">Saisissez votre mot de passe.</p>
        </div>

        <button type="submit" class="ui-btn gold" style="width:100%;padding:.9rem 1.25rem">
          <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Se connecter
        </button>
      </form>

      <p class="ui-hint" style="margin-top:1.5rem;text-align:center">Mot de passe oublié ? Demandez une réinitialisation à l'administrateur.</p>
    </div>
  </section>
</div>
