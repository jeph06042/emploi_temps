<?php use App\Helpers\Csrf; $base = 'enseignant/demandes/' . (int) $demande['id_demande']; ?>

<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
    <p class="text-sm font-semibold text-gold-300">Demande de disponibilité</p>
    <h2 class="mt-1 text-2xl font-bold"><?= e($demande['titre']) ?></h2>
    <p class="mt-2 max-w-3xl text-sm text-navy-100"><?= e($demande['message']) ?></p>
    <p class="mt-3 text-sm text-navy-100">
        Période : du <?= e(date('d/m/Y', strtotime($demande['periode_debut']))) ?> au <?= e(date('d/m/Y', strtotime($demande['periode_fin']))) ?>
        · Réponse avant le <?= e(date('d/m/Y', strtotime($demande['date_limite']))) ?>
    </p>
</section>

<section class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h3 class="text-lg font-bold text-navy-900">Ajouter un créneau</h3>
    <form method="post" action="<?= e(url("$base/disponibilites")) ?>" class="mt-4 grid gap-4 md:grid-cols-5">
        <?= Csrf::field() ?>
        <label class="text-sm font-medium">Jour
            <select name="jour" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
                <?php foreach ($jours as $code => $libelle): ?><option value="<?= e($code) ?>"><?= e($libelle) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm font-medium">Début
            <input type="time" name="heure_debut" required value="07:30" class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
        </label>
        <label class="text-sm font-medium">Fin
            <input type="time" name="heure_fin" required value="11:30" class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
        </label>
        <label class="text-sm font-medium">Type
            <select name="type_dispo" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
                <option value="DISPONIBLE">Disponible</option>
                <option value="INDISPONIBLE">Indisponible</option>
            </select>
        </label>
        <label class="text-sm font-medium">Commentaire
            <input type="text" name="commentaire" maxlength="255" class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
        </label>
        <div class="md:col-span-5">
            <button class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700">Enregistrer le créneau</button>
        </div>
    </form>
</section>

<section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b p-5"><h3 class="font-bold text-navy-900">Mes créneaux déclarés</h3></div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th class="p-3">Jour</th><th class="p-3">Horaire</th><th class="p-3">État</th><th class="p-3">Commentaire</th><th class="p-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($dispos as $d): ?>
                    <tr>
                        <td class="p-3"><?= e($jours[$d['jour']] ?? $d['jour']) ?></td>
                        <td class="p-3"><?= e(substr($d['heure_debut'], 0, 5)) ?> – <?= e(substr($d['heure_fin'], 0, 5)) ?></td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $d['type_dispo'] === 'DISPONIBLE' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= e($d['type_dispo']) ?></span>
                        </td>
                        <td class="p-3"><?= e($d['commentaire'] ?? '—') ?></td>
                        <td class="p-3 text-right">
                            <form method="post" action="<?= e(url("$base/disponibilites/" . (int) $d['id_dispo'] . '/supprimer')) ?>">
                                <?= Csrf::field() ?>
                                <button class="text-sm font-semibold text-rose-700 hover:underline">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$dispos): ?>
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">Aucun créneau déclaré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($demande['date_reponse']): ?>
    <p class="rounded-xl bg-emerald-50 p-4 text-sm font-semibold text-emerald-800">
        <i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>
        Réponse envoyée le <?= e(date('d/m/Y à H:i', strtotime($demande['date_reponse']))) ?>.
    </p>
<?php else: ?>
    <form method="post" action="<?= e(url("$base/repondre")) ?>">
        <?= Csrf::field() ?>
        <button class="rounded-lg bg-gold-400 px-6 py-3 text-sm font-bold text-navy-900 hover:bg-gold-300">
            <i class="fa-solid fa-paper-plane mr-1" aria-hidden="true"></i>Envoyer ma réponse au responsable
        </button>
        <p class="mt-2 text-xs text-slate-500">Le responsable sera prévenu par la cloche, par e-mail et par WhatsApp.</p>
    </form>
<?php endif; ?>
