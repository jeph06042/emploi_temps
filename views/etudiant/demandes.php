<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
    <p class="text-sm font-semibold text-gold-300">Enseignant</p>
    <h2 class="mt-1 text-2xl font-bold">Demandes de disponibilité</h2>
    <p class="mt-2 max-w-3xl text-sm text-navy-100">Le responsable pédagogique vous demande de déclarer vos créneaux. Ouvrez une demande pour répondre.</p>
</section>

<section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-3">Objet</th>
                    <th class="p-3">Période</th>
                    <th class="p-3">Limite</th>
                    <th class="p-3">État</th>
                    <th class="p-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="p-3 font-medium"><?= e($r['titre']) ?></td>
                        <td class="p-3"><?= e(date('d/m/Y', strtotime($r['periode_debut']))) ?> – <?= e(date('d/m/Y', strtotime($r['periode_fin']))) ?></td>
                        <td class="p-3"><?= e(date('d/m/Y', strtotime($r['date_limite']))) ?></td>
                        <td class="p-3">
                            <?php if ($r['date_reponse']): ?>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Répondu</span>
                            <?php else: ?>
                                <span class="rounded-full bg-gold-100 px-2.5 py-1 text-xs font-semibold text-gold-700">À traiter</span>
                            <?php endif; ?>
                        </td>
                        <td class="p-3 text-right">
                            <a href="<?= e(url('enseignant/demandes/' . (int) $r['id_demande'])) ?>" class="font-semibold text-navy-700 hover:underline">Ouvrir</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?>
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">Aucune demande reçue pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
