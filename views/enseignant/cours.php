<section class="mb-5 rounded-2xl bg-navy-800 p-5 text-white sm:p-7">
  <p class="text-xs font-bold uppercase tracking-wider text-gold-300">Espace enseignant</p>
  <h2 class="mt-1 text-2xl font-bold">Mes cours</h2>
  <p class="mt-2 text-sm text-navy-100">Catalogue des enseignements dont vous êtes titulaire, selon les affectations enregistrées.</p>
</section>
<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
  <?php if (!$cours): ?><p class="p-8 text-center text-sm text-slate-500">Aucun cours ne vous est actuellement attribué comme titulaire.</p>
  <?php else: ?>
  <div class="overflow-x-auto"><table class="w-full min-w-[700px] text-left text-sm">
    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-4">Code</th><th class="p-4">Intitulé</th><th class="p-4">Formation</th><th class="p-4">Filières</th><th class="p-4">Semestre</th><th class="p-4">Volume horaire</th></tr></thead>
    <tbody><?php foreach($cours as $c): ?><tr class="border-t border-slate-100 hover:bg-slate-50">
      <td class="p-4 font-bold text-navy-800"><?= e($c['code_cours']) ?></td><td class="p-4"><?= e($c['libelle_cours']) ?></td><td class="p-4"><?= e($c['libelle_formation']) ?></td><td class="p-4"><?= e($c['filieres'] ?? '—') ?></td><td class="p-4">S<?= (int)$c['numero_semestre'] ?></td><td class="p-4 font-semibold"><?= (int)$c['volume_hre'] ?> h</td>
    </tr><?php endforeach; ?></tbody>
  </table></div><?php endif; ?>
</section>
