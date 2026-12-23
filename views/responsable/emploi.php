<?php
/**
 * Éditeur de l'emploi du temps du responsable pédagogique.
 * Le responsable prépare la grille, contrôle les conflits et publie la version
 * destinée aux étudiants. Les données restent fournies par le contrôleur.
 */
use App\Helpers\Csrf;
use App\Helpers\Duree;
use App\Models\Conflits;

require_once __DIR__ . '/partials/ui.php';

$ton = [
    'BROUILLON' => 'wait',
    'PUBLIE' => 'ok',
    'ARCHIVE' => 'mute',
][$e['statut']] ?? 'mute';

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

// Workflow directeur : $validation = dernière ligne de validation_edt (ou null), fournie par le contrôleur.
$validation = $validation ?? null;
$enAttente = $brouillon && ($validation['statut'] ?? '') === 'soumis';
$rejete = $brouillon && ($validation['statut'] ?? '') === 'rejete';
$modifiable = $brouillon && !$enAttente;   // verrouillé pendant l'examen par le directeur
$peutSoumettre = $modifiable && $nbSeances > 0 && !$erreurs;
if ($enAttente) { $ton = 'wait'; $libelle = 'En attente de signature'; }
if ($rejete) { $ton = 'mute'; $libelle = 'Rejeté par le directeur'; }

$prevus = (int) $bilan['prevus'];
$programmes = (int) $bilan['programmes'];
$avancement = $prevus > 0 ? min(100, (int) round($programmes * 100 / $prevus)) : 0;
?>

<section class="ui-card ui-reveal" style="--i:0">
    <div class="ui-head" style="margin-bottom:.4rem">
        <span class="ui-badge gold"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
        <div>
            <p style="margin:0;display:flex;flex-wrap:wrap;align-items:center;gap:.6rem">
                <span class="ui-pill <?= e($ton) ?>"><?= e($libelle) ?></span>
                <span class="ui-sub" style="margin:0"><?= e($e['libelle_annee']) ?> · <?= e($e['libelle_semestre']) ?></span>
            </p>
            <h2 class="ui-title" style="margin-top:.4rem;font-size:1.3rem"><?= e($e['libelle_filiere']) ?></h2>
            <p class="ui-sub"><?= e($e['libelle_formation']) ?> · <?= e($e['nom_depart']) ?></p>
            <p class="ui-sub">
                Période du <?= e(date_courte($e['date_debut'])) ?> au <?= e(date_courte($e['date_fin'])) ?>
                <?php if (!empty($e['date_publication'])): ?>
                    · publié le <?= e(date('d/m/Y à H:i', strtotime($e['date_publication']))) ?>
                <?php endif; ?>
                <?php if (!empty($e['createur'])): ?>
                    · créé par <?= e($e['createur']) ?>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <?php if ($enAttente): ?>
        <p class="ui-alert warn" role="status">
            <i class="fa-solid fa-hourglass-half" aria-hidden="true"></i>
            <span>Envoyé au directeur le <?= e(date('d/m/Y à H:i', strtotime($validation['soumis_le']))) ?>. La grille est verrouillée jusqu'à sa décision.</span>
        </p>
    <?php elseif ($rejete): ?>
        <p class="ui-alert err" role="alert">
            <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
            <span>Rejeté par le directeur : <?= e($validation['motif']) ?>. Corrigez puis renvoyez.</span>
        </p>
    <?php endif; ?>

    <div class="ui-toolbar" style="margin-top:1rem">
        <?php if ($modifiable): ?>
            <a href="<?= e(url("$base/journee")) ?>" class="ui-btn">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                Programmer une journée
            </a>

            <a href="<?= e(url("$base/generer")) ?>" class="ui-btn gold">
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                Génération automatique
            </a>
        <?php endif; ?>

        <a href="<?= e(url("$base/apercu")) ?>" class="ui-btn ghost">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
            Aperçu officiel
        </a>

        <?php if ($modifiable): ?>
            <form method="post"
                  action="<?= e(url("$base/soumettre")) ?>"
                  data-confirm="Envoyer au directeur ? La grille sera verrouillée jusqu'à sa décision."
                  data-confirm-label="Envoyer">
                <?= Csrf::field() ?>
                <button type="submit"
                        <?= $peutSoumettre ? '' : 'disabled title="' . e($nbSeances === 0 ? 'Programmez au moins une séance' : 'Résolvez les conflits bloquants avant l’envoi') . '"' ?>
                        class="ui-btn green">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    Envoyer au directeur
                </button>
            </form>

            <form method="post"
                  action="<?= e(url("$base/supprimer")) ?>"
                  data-confirm="Supprimer ce brouillon et ses <?= (int) $nbSeances ?> séance(s) ?"
                  data-confirm-label="Supprimer">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn danger">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i>
                    Supprimer
                </button>
            </form>

        <?php elseif ($e['statut'] === 'PUBLIE'): ?>
            <form method="post"
                  action="<?= e(url("$base/reviser")) ?>"
                  data-confirm="Créer un brouillon de révision ? La version publiée restera visible par les étudiants jusqu'à la signature de la nouvelle version par le directeur."
                  data-confirm-label="Créer la révision">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn gold">
                    <i class="fa-solid fa-code-branch" aria-hidden="true"></i>
                    Préparer une révision
                </button>
            </form>

            <form method="post"
                  action="<?= e(url("$base/archiver")) ?>"
                  data-confirm="Archiver cet emploi du temps ? Il ne sera alors plus proposé aux étudiants."
                  data-confirm-label="Archiver">
                <?= Csrf::field() ?>
                <button type="submit" class="ui-btn danger">
                    <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                    Archiver
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="ui-mini">
        <div>
            <span>Cours programmés</span>
            <strong><?= $programmes ?> <small style="font-weight:600;color:var(--ui-muted)">sur <?= $prevus ?></small></strong>
            <div class="ui-progress" aria-hidden="true"><span style="width:<?= $avancement ?>%"></span></div>
        </div>
        <div>
            <span>Restants</span>
            <strong><?= (int) $bilan['restants'] ?></strong>
        </div>
        <div>
            <span>Public concerné</span>
            <strong style="font-size:.95rem">Étudiants de <?= e($e['libelle_filiere']) ?></strong>
        </div>
    </div>
</section>

<!--section class="ui-card <?= $erreurs ? 'danger' : '' ?> ui-reveal" style="--i:1" aria-label="Contrôle des conflits">
    <div class="ui-head" style="margin-bottom:.8rem">
        <span class="ui-badge <?= $erreurs ? 'rose' : 'green' ?>"><i class="fa-solid <?= $erreurs ? 'fa-triangle-exclamation' : 'fa-circle-check' ?>" aria-hidden="true"></i></span>
        <div>
            <h3 class="ui-title">Vérification avant publication</h3>
            
        </div>
    </div>

    <?php if (!$conflits): ?>
        <p class="ui-alert ok" style="margin:0">
            <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
            <span><?= $nbSeances
                ? 'Aucun conflit détecté sur les ' . (int) $nbSeances . ' séance(s).'
                : 'Aucune séance programmée pour le moment.' ?></span>
        </p>
    <?php else: ?>
        <?php if ($erreurs): ?>
            <p class="ui-alert err" style="margin-bottom:.4rem">
                <i class="fa-solid fa-circle-xmark" aria-hidden="true"></i>
                <strong><?= count($erreurs) ?> conflit(s) bloquant(s) : la publication est désactivée.</strong>
            </p>
            <ul class="ui-list err">
                <?php foreach ($erreurs as $m): ?>
                    <li><?= e($m['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($avert): ?>
            <p class="ui-alert warn" style="margin-bottom:.4rem">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <strong><?= count($avert) ?> avertissement(s) à vérifier.</strong>
            </p>
            <ul class="ui-list warn" style="margin-bottom:0">
                <?php foreach ($avert as $m): ?>
                    <li><?= e($m['message']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>
</section-->

<section class="ui-card ui-reveal" style="--i:2">
    <div class="ui-head">
        <span class="ui-badge"><i class="fa-solid fa-table-cells" aria-hidden="true"></i></span>
        <div>
            <h3 class="ui-title">Grille hebdomadaire</h3>
        </div>
    </div>

    <div class="scroll-thin overflow-x-auto" style="overflow-x:auto;-webkit-overflow-scrolling:touch">
        <?php
            $ajoutUrl = $modifiable ? url("$base/journee") : null;
            $editable = $modifiable;   // brouillon : modifier / supprimer directement depuis la grille
            require VIEW_PATH . '/responsable/partials/grille.php';
        ?>
    </div>
</section>

<section class="ui-card ui-reveal" style="--i:2">
    <div class="ui-head">
        <span class="ui-badge gold"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
        <div>
            <h3 class="ui-title">Volumes horaires des cours</h3>
            <p class="ui-sub">Les séances se répètent chaque semaine : les heures comptées sont celles de toute la période. « Épuisé » = périodes déjà publiées ; « Cette période » = ce document.</p>
        </div>
    </div>
    <div class="scroll-thin" style="overflow-x:auto">
        <table class="edt-vol" style="width:100%;border-collapse:collapse;font-size:.85rem">
            <thead>
                <tr>
                    <th style="text-align:left;padding:.4rem">Cours</th>
                    <th style="padding:.4rem">Volume</th>
                    <th style="padding:.4rem">Épuisé</th>
                    <th style="padding:.4rem">Effectué</th>
                    <th style="padding:.4rem">Cette période</th>
                    <th style="padding:.4rem">Restant</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($volumes as $v): ?>
                <tr style="border-top:1px solid rgba(148,163,184,.3);text-align:center">
                    <td style="text-align:left;padding:.4rem"><strong><?= e($v['code']) ?></strong> · <?= e($v['libelle']) ?></td>
                    <td><?= e(Duree::format($v['volume'])) ?></td>
                    <td><?= e(Duree::format($v['epuise'])) ?></td>
                    <td><?= e(Duree::format($v['effectue'])) ?></td>
                    <td><?= e(Duree::format($v['periode'])) ?></td>
                    <td style="font-weight:700;color:<?= $v['restant'] < 0 ? '#be123c' : ($v['restant'] === 0 ? '#059669' : 'inherit') ?>"><?= e(Duree::format(max(0, $v['restant']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="ui-reveal" style="--i:3">
    <h3 class="ui-section-title">Toutes les séances (<?= (int) $nbSeances ?>)</h3>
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