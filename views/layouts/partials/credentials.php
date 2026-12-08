<?php
// Identifiants provisoires : affichés une seule fois puis supprimés de la session.
$creds = $_SESSION['_credentials'] ?? [];
unset($_SESSION['_credentials']);
foreach ($creds as $c): ?>
  <section class="mb-5 rounded-xl border-2 border-gold-300 bg-gold-50 p-5" aria-label="Identifiants provisoires">
    <p class="flex items-center gap-2 text-sm font-bold text-gold-700"><i class="fa-solid fa-key" aria-hidden="true"></i>Identifiants provisoires de <?= e($c['nom']) ?></p>
    <p class="mt-1 text-xs text-slate-600">Transmettez-les de façon sécurisée. Ils ne seront plus affichés ; la personne devra choisir un nouveau mot de passe à sa première connexion.</p>
    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
      <?php foreach ([['Identifiant', $c['login']], ['Mot de passe provisoire', $c['mdp']]] as [$lib, $val]): ?>
        <div class="flex items-center justify-between gap-3 rounded-lg border border-gold-200 bg-white px-3 py-2">
          <div><dt class="text-xs text-slate-500"><?= e($lib) ?></dt><dd class="font-mono text-sm font-bold text-navy-900"><?= e($val) ?></dd></div>
          <button type="button" data-copy="<?= e($val) ?>" class="rounded-md px-2.5 py-1.5 text-xs font-semibold text-navy-700 hover:bg-navy-50" aria-label="Copier <?= e(strtolower($lib)) ?>"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copier</button>
        </div>
      <?php endforeach; ?>
    </dl>
  </section>
<?php endforeach; ?>
