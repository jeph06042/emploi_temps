<?php use App\Helpers\Csrf; ?>
<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white">
 <p class="text-sm font-semibold text-gold-300">Module 4 · Responsable pédagogique</p>
 <h2 class="mt-1 text-2xl font-bold">Gestion des emplois du temps</h2>
 <p class="mt-2 text-sm text-navy-100">Créez un brouillon par formation, filière et semestre, programmez les séances, contrôlez les conflits puis publiez la grille.</p>
</section>
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
 <h3 class="font-bold text-navy-900">Créer un nouvel emploi du temps</h3>
 <form method="post" action="<?= e(url('responsable/programmation')) ?>" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  <?= Csrf::field() ?>
  <label class="text-sm font-medium">Formation<select required name="id_formation" class="mt-1 w-full rounded-lg border border-slate-300 p-2"><?php foreach($formations as $id=>$v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select></label>
  <label class="text-sm font-medium">Filière<select required name="id_filiere" class="mt-1 w-full rounded-lg border border-slate-300 p-2"><?php foreach($filieres as $id=>$v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select></label>
  <label class="text-sm font-medium">Semestre<select required name="id_semestre" class="mt-1 w-full rounded-lg border border-slate-300 p-2"><?php foreach($semestres as $id=>$v): ?><option value="<?= e($id) ?>"><?= e($v) ?></option><?php endforeach ?></select></label>
  <label class="text-sm font-medium">Date de début<input required type="date" name="date_debut" class="mt-1 w-full rounded-lg border border-slate-300 p-2"></label>
  <label class="text-sm font-medium">Date de fin<input required type="date" name="date_fin" class="mt-1 w-full rounded-lg border border-slate-300 p-2"></label>
  <div class="flex items-end"><button class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">Créer le brouillon</button></div>
 </form>
</div>
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
 <div class="border-b border-slate-200 p-5"><h3 class="font-bold text-navy-900">Emplois du temps existants</h3></div>
 <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Formation / Filière</th><th class="px-4 py-3">Semestre</th><th class="px-4 py-3">Période</th><th class="px-4 py-3">État</th><th class="px-4 py-3">Actions</th></tr></thead><tbody class="divide-y divide-slate-100">
 <?php foreach($emplois as $e): ?><tr><td class="px-4 py-3"><strong><?= e($e['libelle_formation']) ?></strong><span class="block text-slate-500"><?= e($e['libelle_filiere']) ?></span></td><td class="px-4 py-3">S<?= e($e['semestre']) ?></td><td class="px-4 py-3"><?= e(date_courte($e['date_debut'])) ?> – <?= e(date_courte($e['date_fin'])) ?></td><td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $e['statut']==='PUBLIE'?'bg-emerald-100 text-emerald-700':($e['statut']==='ARCHIVE'?'bg-slate-100 text-slate-600':'bg-amber-100 text-amber-700') ?>"><?= e($e['statut']) ?></span></td><td class="whitespace-nowrap px-4 py-3"><a class="font-semibold text-blue-700 hover:underline" href="<?= e(url('responsable/programmation/'.$e['id_emploi'])) ?>">Ouvrir</a>
 <?php if($e['statut']==='PUBLIE'): ?><form class="ml-3 inline" method="post" action="<?= e(url('responsable/programmation/'.$e['id_emploi'].'/archiver')) ?>" data-confirm="Archiver cet emploi du temps ?"><?= Csrf::field() ?><button class="font-semibold text-slate-600 hover:underline">Archiver</button></form><?php endif ?></td></tr><?php endforeach ?>
 <?php if(!$emplois): ?><tr><td colspan="5" class="p-8 text-center text-slate-500">Aucun emploi du temps pour le moment.</td></tr><?php endif ?>
 </tbody></table></div>
</div>
