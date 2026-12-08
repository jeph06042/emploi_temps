<?php
/**
 * Éditeur de l'emploi du temps du responsable pédagogique.
 * Le responsable prépare la grille, contrôle les conflits et publie la version
 * destinée aux étudiants. Les données restent fournies par le contrôleur.
 */
use App\Helpers\Csrf;
use App\Models\Conflits;

$ton = [
    'BROUILLON' => 'bg-gold-100 text-gold-700',
    'PUBLIE' => 'bg-emerald-50 text-emerald-700',
    'ARCHIVE' => 'bg-slate-100 text-slate-600',
][$e['statut']] ?? 'bg-slate-100 text-slate-600';

$libelle = [
    'BROUILLON' => 'Brouillon',
    'PUBLIE' => 'Publié',
    'ARCHIVE' => 'Archivé',
][$e['statut']] ?? $e['statut'];

$erreurs = array_values(array_filter(
    $conflits,
    fn ($m) => $m['niveau'] === Conflits::ERREUR
));
$avert = array_values(array_filter(
    $conflits,
    fn ($m) => $m['niveau'] === Conflits::AVERTISSEMENT
));

$base = 'responsable/emplois/' . $e['id'];
$bouton = 'inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold';
$peutPublier = $brouillon && $nbSeances > 0 && !$erreurs;
$fin = $lundi->modify('+5 days');
$prec = $lundi->modify('-7 days');
$suiv = $lundi->modify('+7 days');
?>

<section class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="flex flex-wrap items-center gap-3">
                <span class="rounded-full px-3 py-1 text-xs font-bold <?= e($ton) ?>">
                    <?= e($libelle) ?>
                </span>
                <span class="text-sm text-slate-500">
                    <?= e($e['libelle_annee']) ?> · <?= e($e['libelle_semestre']) ?>
                </span>
            </p>

            <h2 class="mt-2 text-xl font-bold text-navy-900">
                <?= e($e['libelle_filiere']) ?>
            </h2>

            <p class="text-sm text-slate-600">
                <?= e($e['libelle_formation']) ?> · <?= e($e['nom_depart']) ?>
            </p>

            <p class="mt-1 text-sm text-slate-500">
                Période du <?= e(date_courte($e['date_debut'])) ?>
                au <?= e(date_courte($e['date_fin'])) ?>

                <?php if (!empty($e['date_publication'])): ?>
                    · publié le <?= e(date('d/m/Y à H:i', strtotime($e['date_publication']))) ?>
                <?php endif; ?>

                <?php if (!empty($e['createur'])): ?>
                    · créé par <?= e($e['createur']) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if ($brouillon): ?>
                <a href="<?= e(url("$base/journee")) ?>"
                   class="<?= $bouton ?> bg-navy-800 text-white hover:bg-navy-700">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    Programmer une journée
                </a>

                <a href="<?= e(url("$base/generer")) ?>"
                   class="<?= $bouton ?> border border-gold-300 bg-gold-50 text-gold-700 hover:bg-gold-100">
                    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                    Génération automatique
                </a>
            <?php endif; ?>

            <a href="<?= e(url("$base/apercu")) ?>"
               class="<?= $bouton ?> border border-slate-300 text-slate-700 hover:bg-slate-50">
                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                Aperçu officiel
            </a>

            <?php if ($brouillon): ?>
                <form method="post"
                      action="<?= e(url("$base/publier")) ?>"
                      data-confirm="Publier cet emploi du temps ? Il deviendra consultable par les étudiants concernés."
                      data-confirm-label="Publier">
                    <?= Csrf::field() ?>
                    <button type="submit"
                            <?= $peutPublier ? '' : 'disabled title="' . e($nbSeances === 0 ? 'Programmez au moins une séance' : 'Résolvez les conflits bloquants avant de publier') . '"' ?>
                            class="<?= $bouton ?> bg-emerald-600 text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        Publier pour les étudiants
                    </button>
                </form>

                <form method="post"
                      action="<?= e(url("$base/supprimer")) ?>"
                      data-confirm="Supprimer ce brouillon et ses <?= (int) $nbSeances ?> séance(s) ?"
                      data-confirm-label="Supprimer">
                    <?= Csrf::field() ?>
                    <button type="submit" class="<?= $bouton ?> text-rose-700 hover:bg-rose-50">
                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                        Supprimer
                    </button>
                </form>

            <?php elseif ($e['statut'] === 'PUBLIE'): ?>
                <form method="post"
                      action="<?= e(url("$base/reviser")) ?>"
                      data-confirm="Créer un brouillon de révision ? La version publiée restera visible par les étudiants jusqu'à la publication de la nouvelle version."
                      data-confirm-label="Créer la révision">
                    <?= Csrf::field() ?>
                    <button type="submit" class="<?= $bouton ?> bg-gold-400 text-navy-900 hover:bg-gold-300">
                        <i class="fa-solid fa-code-branch" aria-hidden="true"></i>
                        Préparer une révision
                    </button>
                </form>

                <form method="post"
                      action="<?= e(url("$base/archiver")) ?>"
                      data-confirm="Archiver cet emploi du temps ? Il ne sera alors plus proposé aux étudiants."
                      data-confirm-label="Archiver">
                    <?= Csrf::field() ?>
                    <button type="submit" class="<?= $bouton ?> text-rose-700 hover:bg-rose-50">
                        <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                        Archiver
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-100 pt-4 text-xs text-slate-600">
        <span>Cours programmés :
            <strong><?= (int) $bilan['programmes'] ?></strong>
            sur <strong><?= (int) $bilan['prevus'] ?></strong>
        </span>
        <span>Restants :
            <strong><?= (int) $bilan['restants'] ?></strong>
        </span>
        <span>Public concerné :
            <strong>Étudiants de <?= e($e['libelle_filiere']) ?></strong>
        </span>
    </div>
</section>

<section class="mb-5 rounded-2xl border bg-white p-5 shadow-sm <?= $erreurs ? 'border-rose-300' : 'border-slate-200' ?>"
         aria-label="Contrôle des conflits">
    <h3 class="mb-3 font-bold text-navy-900">Vérification avant publication</h3>

    <?php if (!$conflits): ?>
        <p class="flex items-center gap-3 text-sm font-semibold text-emerald-700">
            <i class="fa-solid fa-circle-check text-lg" aria-hidden="true"></i>
            <?= $nbSeances
                ? 'Aucun conflit détecté sur les ' . (int) $nbSeances . ' séance(s).'
                : 'Aucune séance programmée pour le moment.' ?>
        </p>
    <?php else: ?>
        <?php if ($erreurs): ?>
            <p class="mb-2 flex items-center gap-2 text-sm font-bold text-rose-700">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                <?= count($erreurs) ?> conflit(s) bloquant(s) : la publication est désactivée.
            </p>
            <ul class="mb-3 list-disc space-y-1 pl-6 text-sm text-rose-800">
                <?php foreach ($erreurs as $m): ?>
                    <li><?= e($m['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($avert): ?>
            <p class="mb-2 flex items-center gap-2 text-sm font-bold text-gold-700">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <?= count($avert) ?> avertissement(s) à vérifier.
            </p>
            <ul class="list-disc space-y-1 pl-6 text-sm text-gold-700">
                <?php foreach ($avert as $m): ?>
                    <li><?= e($m['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="font-bold text-navy-900">
                Grille hebdomadaire
            </h3>
            <p class="text-sm text-slate-500">
                Valable sur toute la période, du <?= e(date_courte($e['date_debut'])) ?>
                au <?= e(date_courte($e['date_fin'])) ?>
            </p>
        </div>

    </div>

    <div class="scroll-thin overflow-x-auto">
        <?php
            $ajoutUrl = $brouillon ? url("$base/journee") : null;
            require VIEW_PATH . '/responsable/partials/grille.php';
        ?>
    </div>
</section>

<section class="mt-8">
    <h3 class="mb-3 font-bold text-navy-900">
        Toutes les séances (<?= (int) $nbSeances ?>)
    </h3>
    <?php
        $columns = [
            ['jour', 'Jour', 'text'],
            ['horaire', 'Horaire', 'text'],
            ['cours', 'Cours', 'text'],
            ['libelle_salle', 'Salle', 'text'],
            ['enseignants', 'Intervenants', 'badges'],
            ['type_seance', 'Type', 'text'],
        ];
        $subtitle = '';
        $createUrl = null;
        $createLabel = '';
        $filters = [];
        $filterValues = [];
        $total = count($rows);
        $page = 1;
        $perPage = max(1, $total);
        $empty = 'Aucune séance. Programmez-en une ou lancez la génération automatique.';
        require VIEW_PATH . '/admin/list.php';
    ?>
</section>
