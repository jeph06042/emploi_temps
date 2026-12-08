<section class="mb-6 rounded-2xl bg-navy-800 p-5 text-white sm:p-7">
  <p class="text-xs font-bold uppercase tracking-wider text-gold-300">Espace étudiant · ENSPD</p>
  <h2 class="mt-1 text-2xl font-bold">Bienvenue, <?= e($profil['prenom']) ?> <?= e($profil['nom']) ?></h2>
  <p class="mt-2 text-sm text-navy-100"><?= e($profil['libelle_formation']) ?> · <?= e($profil['libelle_filiere']) ?> · Semestre <?= (int)$profil['numero_semestre'] ?></p>
</section>
<div class="mb-6 grid gap-4 sm:grid-cols-3">
  <a href="<?= e(url('etudiant/emploi')) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-gold-400"><p class="text-sm text-slate-500">Emploi du temps</p><p class="mt-2 text-lg font-bold text-navy-900"><?= $emploi ? 'Consulter les séances' : 'Aucune publication' ?></p></a>
  <a href="<?= e(url('etudiant/cours')) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-gold-400"><p class="text-sm text-slate-500">Cours programmés</p><p class="mt-2 text-2xl font-bold text-navy-900"><?= count($seances ? array_unique(array_column($seances, 'code_cours')) : []) ?></p></a>
  <a href="<?= e(url('etudiant/notifications')) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-gold-400"><p class="text-sm text-slate-500">Notifications non lues</p><p class="mt-2 text-2xl font-bold text-navy-900"><?= (int)$nonLues ?></p></a>
</div>
<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
  <div class="mb-4 flex items-center justify-between"><h3 class="font-bold text-navy-900">Dernières notifications</h3><a class="text-sm font-semibold text-navy-700 hover:underline" href="<?= e(url('etudiant/notifications')) ?>">Tout voir</a></div>
  <?php if (!$notifications): ?><p class="text-sm text-slate-500">Vous n'avez aucune notification pour le moment.</p><?php else: ?>
    <div class="divide-y divide-slate-100"><?php foreach ($notifications as $n): ?><article class="py-3"><div class="flex items-start justify-between gap-3"><div><p class="font-semibold <?= $n['est_lue'] ? 'text-slate-600' : 'text-navy-900' ?>"><?= e($n['titre']) ?></p><p class="mt-1 text-sm text-slate-600"><?= e($n['message']) ?></p></div><?php if (!$n['est_lue']): ?><span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800">Nouveau</span><?php endif; ?></div><p class="mt-1 text-xs text-slate-400"><?= e(date('d/m/Y H:i', strtotime($n['date_creation']))) ?></p></article><?php endforeach; ?></div>
  <?php endif; ?>
</section>
