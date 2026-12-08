<?php use App\Helpers\Csrf; ?>

<section class="mb-6 rounded-2xl bg-navy-800 p-6 text-white sm:p-8">
    <p class="text-sm font-semibold text-gold-300">Responsable pédagogique</p>
    <h2 class="mt-1 text-2xl font-bold">Collecte des disponibilités</h2>
    <p class="mt-2 max-w-3xl text-sm text-navy-100">
        Envoyez une demande aux enseignants. Ils déclarent eux-mêmes leurs créneaux
        depuis leur espace personnel. Vous pouvez ensuite consulter leurs réponses.
    </p>
</section>

<section class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <h3 class="text-lg font-bold text-navy-900">Lancer une demande de disponibilité</h3>

    <form method="post" action="<?= e(url('responsable/disponibilites/demande')) ?>" class="mt-4 space-y-4">
        <?= Csrf::field() ?>

        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-sm font-medium">
                Objet de la demande
                <input
                    type="text"
                    name="titre"
                    maxlength="150"
                    required
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5"
                    placeholder="Ex. Collecte des disponibilités du semestre 2"
                >
            </label>

            <label class="text-sm font-medium">
                Date limite de réponse
                <input type="date" name="date_limite" min="<?= e(date('Y-m-d')) ?>" required
                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
            </label>

            <label class="text-sm font-medium">
                Début de la période concernée
                <input type="date" name="periode_debut" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
            </label>

            <label class="text-sm font-medium">
                Fin de la période concernée
                <input type="date" name="periode_fin" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-2.5">
            </label>
        </div>

        <label class="block text-sm font-medium">
            Message
            <textarea
                name="message"
                maxlength="500"
                rows="3"
                required
                class="mt-1 w-full rounded-lg border border-slate-300 bg-white p-3"
                placeholder="Veuillez déclarer vos disponibilités et indisponibilités dans votre espace enseignant..."
            ></textarea>
        </label>

        <p class="rounded-lg bg-navy-50 p-3 text-sm text-navy-800">
            <i class="fa-solid fa-paper-plane mr-1" aria-hidden="true"></i>
            Chaque enseignant reçoit la demande dans sa cloche, par e-mail et par WhatsApp.
        </p>

        <div>
            <div class="mb-2 flex items-center justify-between gap-3">
                <p class="text-sm font-semibold text-slate-700">Enseignants destinataires</p>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        id="selection-tous"
                        onclick="document.querySelectorAll('.enseignant-destinataire').forEach(c => c.checked = this.checked)"
                    >
                    Tout sélectionner
                </label>
            </div>

            <div class="grid gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($enseignants as $enseignant): ?>
                    <label class="flex items-start gap-2 text-sm">
                        <input
                            type="checkbox"
                            class="enseignant-destinataire mt-1"
                            name="enseignants[]"
                            value="<?= (int) $enseignant['id_pers'] ?>"
                        >
                        <span>
                            <span class="block font-medium text-slate-800">
                                <?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?>
                            </span>
                            <span class="block text-xs text-slate-500">
                                <?= e($enseignant['email']) ?>
                                <?php if (!$enseignant['id_utilisateur']): ?>
                                    · Aucun compte de connexion
                                <?php endif; ?>
                            </span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <button
            type="submit"
            class="rounded-lg bg-navy-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-navy-700"
        >
            Envoyer la demande
        </button>
    </form>
</section>

<section class="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b p-5">
        <h3 class="font-bold text-navy-900">Suivi des demandes</h3>
        <p class="mt-1 text-sm text-slate-500">Vous êtes notifié (cloche, e-mail, WhatsApp) à chaque réponse d'un enseignant.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-3">Objet</th>
                    <th class="p-3">Période</th>
                    <th class="p-3">Limite</th>
                    <th class="p-3">Réponses</th>
                    <th class="p-3">Sans réponse</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($suivi as $s): ?>
                    <tr>
                        <td class="p-3 font-medium"><?= e($s['titre']) ?></td>
                        <td class="p-3"><?= e(date('d/m/Y', strtotime($s['periode_debut']))) ?> – <?= e(date('d/m/Y', strtotime($s['periode_fin']))) ?></td>
                        <td class="p-3"><?= e(date('d/m/Y', strtotime($s['date_limite']))) ?></td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= (int) $s['nb_reponses'] === (int) $s['nb_destinataires'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gold-100 text-gold-700' ?>">
                                <?= (int) $s['nb_reponses'] ?> / <?= (int) $s['nb_destinataires'] ?>
                            </span>
                        </td>
                        <td class="p-3 text-slate-600"><?= e($s['en_attente'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$suivi): ?>
                    <tr><td colspan="5" class="p-6 text-center text-slate-500">Aucune demande lancée pour le moment.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    <div class="border-b p-5">
        <h3 class="font-bold text-navy-900">Disponibilités déclarées par les enseignants</h3>
        <form method="get" action="<?= e(url('responsable/disponibilites')) ?>" class="mt-3 flex flex-wrap items-end gap-3">
            <label class="text-sm font-medium">
                Filtrer par enseignant
                <select name="enseignant" class="mt-1 block rounded-lg border border-slate-300 bg-white p-2">
                    <option value="">Tous les enseignants</option>
                    <?php foreach ($enseignants as $enseignant): ?>
                        <option
                            value="<?= (int) $enseignant['id_pers'] ?>"
                            <?= (int) $selected === (int) $enseignant['id_pers'] ? 'selected' : '' ?>
                        >
                            <?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">
                Filtrer
            </button>
            <a href="<?= e(url('responsable/disponibilites')) ?>" class="px-2 py-2 text-sm text-navy-700">
                Réinitialiser
            </a>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="p-3">Enseignant</th>
                    <th class="p-3">Jour</th>
                    <th class="p-3">Horaire</th>
                    <th class="p-3">État</th>
                    <th class="p-3">Commentaire</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="p-3 font-medium">
                            <?= e($row['prenom'] . ' ' . $row['nom']) ?>
                        </td>
                        <td class="p-3"><?= e($row['jour']) ?></td>
                        <td class="p-3">
                            <?= e(substr($row['heure_debut'], 0, 5)) ?>
                            –
                            <?= e(substr($row['heure_fin'], 0, 5)) ?>
                        </td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $row['type_dispo'] === 'DISPONIBLE' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                <?= e($row['type_dispo']) ?>
                            </span>
                        </td>
                        <td class="p-3"><?= e($row['commentaire'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-500">
                            Aucune disponibilité déclarée pour le moment.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
