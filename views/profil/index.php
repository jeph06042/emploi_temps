<?php
use App\Helpers\Auth;
use App\Helpers\Csrf;

$infos = ['Nom' => $p['nom'], 'Prénom' => $p['prenom'], 'Matricule' => $p['matricule'] ?? '', 'Identifiant' => Auth::user()['login'] ?? '',
          'E-mail' => $p['email'], 'Téléphone' => $p['phone'] ?? ''] + ($aAdresse ? ['Adresse' => $p['adresse'] ?? ''] : []);
?>
<div class="ui-formwrap" style="max-width:48rem;margin:0 auto">
  <section class="relative mb-6 overflow-hidden rounded-2xl bg-navy-800 p-6 text-white shadow-xl">
    <div class="pointer-events-none absolute -right-12 -top-16 h-48 w-48 rounded-full bg-gold-300 opacity-20 blur-3xl" aria-hidden="true"></div>
    <h2 class="text-xl font-bold"><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2>
    <p class="text-sm text-gold-300"><?= e(Auth::libelleEspace(Auth::espaceParDefaut() ?? 'etudiant')) ?></p>
  </section>

  <section class="ui-card">
  <?php if ($mode === 'lecture'): ?>
    <dl class="grid gap-4 sm:grid-cols-2">
      <?php foreach ($infos as $lib => $val): ?>
        <div class="min-w-0"><dt class="text-xs"><?= e($lib) ?></dt><dd class="break-all font-bold"><?= e($val ?: 'Non renseigné') ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <div class="mt-6 flex flex-wrap gap-3">
      <a class="ui-btn" href="<?= e(url('compte/profil?modifier=1')) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i>Modifier mon profil</a>
      <a class="ui-btn ghost" href="<?= e(url('compte/mot-de-passe')) ?>"><i class="fa-solid fa-key" aria-hidden="true"></i>Changer le mot de passe</a>
    </div>
  <?php elseif ($mode === 'mdp'): ?>
    <form method="post" action="<?= e(url('compte/profil/deverrouiller')) ?>" class="space-y-4">
      <?= Csrf::field() ?>
      <label class="block">Entrez votre mot de passe pour modifier votre profil
        <input class="mt-1 block" type="password" name="mot_de_passe" autocomplete="current-password" required autofocus></label>
      <button class="ui-btn">Continuer</button>
      <a class="ui-btn ghost" href="<?= e(url('compte/profil')) ?>">Annuler</a>
    </form>
  <?php else: ?>
    <form method="post" action="<?= e(url('compte/profil')) ?>" class="space-y-4">
      <?= Csrf::field() ?>
      <label class="block">E-mail<input class="mt-1 block" type="email" name="email" maxlength="150" value="<?= e($p['email']) ?>" required></label>
      <label class="block">Téléphone<input class="mt-1 block" type="tel" name="phone" maxlength="20" value="<?= e($p['phone'] ?? '') ?>"></label>
      <?php if ($aAdresse): ?>
      <label class="block">Adresse<input class="mt-1 block" type="text" name="adresse" maxlength="200" value="<?= e($p['adresse'] ?? '') ?>"></label>
      <?php endif; ?>
      <button class="ui-btn">Enregistrer</button>
      <a class="ui-btn ghost" href="<?= e(url('compte/profil')) ?>">Annuler</a>
    </form>
  <?php endif; ?>
  </section>
</div>
