<?php use App\Helpers\Csrf; ?>
<section class="mb-5 rounded-2xl bg-navy-800 p-5 text-white sm:p-7">
  <p class="text-xs font-bold uppercase tracking-wider text-gold-300">Espace enseignant</p><h2 class="mt-1 text-2xl font-bold">Signaler un conflit</h2>
  <p class="mt-2 text-sm text-navy-100">Décrivez une anomalie concernant une séance publiée. Le signalement est transmis au responsable pédagogique pour examen.</p>
</section>
<section class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
  <h3 class="mb-4 font-bold text-navy-900">Nouveau signalement</h3>
  <form method="post" action="<?= e(url('enseignant/signalements')) ?>" class="space-y-4">
    <?= Csrf::field() ?>
    <label class="block text-sm font-medium">Séance concernée (facultatif)<select name="id_seance" class="mt-1 block w-full rounded-lg border-slate-300"><option value="">Aucune séance précise</option><?php foreach($seances as $s): ?><option value="<?= (int)$s['id_seance'] ?>"><?= e(date('d/m/Y',strtotime($s['date_seance'])).' · '.substr($s['heure_debut'],0,5).'–'.substr($s['heure_fin'],0,5).' · '.$s['code_cours'].' · '.$s['libelle_filiere']) ?></option><?php endforeach; ?></select></label>
    <label class="block text-sm font-medium">Objet<input name="objet" maxlength="120" required value="<?= old('objet') ?>" placeholder="Ex. : chevauchement de deux séances" class="mt-1 block w-full rounded-lg border-slate-300"></label>
    <label class="block text-sm font-medium">Description<textarea name="description" rows="4" maxlength="3000" required placeholder="Précisez les faits constatés et les conséquences…" class="mt-1 block w-full rounded-lg border-slate-300"><?= old('description') ?></textarea></label>
    <button class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white"><i class="fa-solid fa-paper-plane mr-2"></i>Transmettre le signalement</button>
  </form>
</section>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
  <div class="border-b px-5 py-4"><h3 class="font-bold text-navy-900">Historique de mes signalements</h3></div>
  <?php if(!$signalements): ?><p class="p-8 text-center text-sm text-slate-500">Aucun signalement transmis.</p><?php else: ?>
  <div class="divide-y divide-slate-100"><?php foreach($signalements as $sg): ?>
    <article class="p-5"><div class="flex flex-wrap items-center justify-between gap-2"><h4 class="font-semibold text-navy-900"><?= e($sg['objet']) ?></h4><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600"><?= e(str_replace('_',' ',$sg['statut'])) ?></span></div>
      <p class="mt-2 whitespace-pre-line text-sm text-slate-600"><?= e($sg['description']) ?></p>
      <p class="mt-2 text-xs text-slate-400"><?= e(date('d/m/Y à H:i',strtotime($sg['date_creation']))) ?><?= $sg['code_cours']?' · '.$sg['code_cours'].' · '.date('d/m/Y',strtotime($sg['date_seance'])):'' ?></p>
    </article>
  <?php endforeach; ?></div><?php endif; ?>
</section>
