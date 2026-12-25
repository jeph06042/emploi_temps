<?php
use App\Helpers\Csrf;

/** @var array $enseignants $suivi $rows */
$aujourdhui = date('Y-m-d');

// ---------- Filtres de la liste des disponibilités déclarées ----------
$dateValide = static fn($v): string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false) ? $v : '';
$filtreDebut = $dateValide($_GET['periode_debut'] ?? '');
$filtreFin   = $dateValide($_GET['periode_fin'] ?? '');
if ($filtreDebut !== '' && $filtreFin !== '' && $filtreDebut > $filtreFin) {
    [$filtreDebut, $filtreFin] = [$filtreFin, $filtreDebut];
}
$tri = (($_GET['tri'] ?? '') === 'arrivee') ? 'arrivee' : 'nom';
$filtrePeriodeActif = $filtreDebut !== '' || $filtreFin !== '';

$rows = array_values($rows);
$groupesTous = [];                      // tous les enseignants ayant déclaré (bandeau du haut)
foreach ($rows as $r) {
    $groupesTous[trim($r['prenom'] . ' ' . $r['nom'])] = true;
}

// Colonnes disponibles dans les lignes (selon la requête du contrôleur)
$premiereLigne = $rows[0] ?? [];
$aPeriode = array_key_exists('periode_debut', $premiereLigne) && array_key_exists('periode_fin', $premiereLigne);
$cleDate = null;
foreach (['created_at', 'date_creation', 'date_declaration', 'date_reponse', 'cree_le', 'date_saisie'] as $c) {
    if (array_key_exists($c, $premiereLigne)) { $cleDate = $c; break; }
}
$cleId = null;
foreach (['id_dispo', 'id_disponibilite', 'id_disp', 'id'] as $c) {
    if (array_key_exists($c, $premiereLigne)) { $cleId = $c; break; }
}

// Période affichée : celle choisie (Du / Au ou « Période d'une demande »), sinon celle de la dernière demande lancée.
// Les disponibilités sont hebdomadaires : on les déplie date par date sur cette période (ordre chronologique).
$periodeParDefaut = false;
$periodeDebut = $filtreDebut;
$periodeFin = $filtreFin;
if ($periodeDebut === '' && $periodeFin === '' && !empty($suivi[0]['periode_debut'])) {
    $periodeDebut = substr((string) $suivi[0]['periode_debut'], 0, 10);
    $periodeFin = substr((string) $suivi[0]['periode_fin'], 0, 10);
    $periodeParDefaut = true;
} elseif ($periodeDebut === '' && $periodeFin !== '') {
    $periodeDebut = date('Y-m-d', strtotime($periodeFin . ' -30 days'));
} elseif ($periodeFin === '' && $periodeDebut !== '') {
    $periodeFin = date('Y-m-d', strtotime($periodeDebut . ' +30 days'));
}
$modeDate = $periodeDebut !== '' && $periodeFin !== '';
if ($modeDate && strtotime($periodeFin) - strtotime($periodeDebut) > 92 * 86400) {
    $periodeFin = date('Y-m-d', strtotime($periodeDebut . ' +92 days'));   // plafond d'affichage : environ 3 mois
}

// Tri : ordre croissant du nom de l'enseignant (puis ordre d'arrivée), ou ordre d'arrivée seul
$collator = class_exists('Collator') ? new Collator('fr_FR') : null;
$cmpTexte = static fn(string $a, string $b): int => $collator
    ? (int) $collator->compare($a, $b)
    : strcmp(mb_strtolower($a), mb_strtolower($b));
$ordreJours = ['lundi' => 1, 'mardi' => 2, 'mercredi' => 3, 'jeudi' => 4, 'vendredi' => 5, 'samedi' => 6, 'dimanche' => 7];
$arrivee = static function (array $r) use ($cleDate, $cleId): int {
    if ($cleDate !== null && !empty($r[$cleDate])) { return (int) strtotime((string) $r[$cleDate]); }
    if ($cleId !== null) { return (int) $r[$cleId]; }
    return 0;
};
foreach ($rows as $i => $r) { $rows[$i]['_ord'] = $i; }   // départage stable
usort($rows, static function (array $a, array $b) use ($tri, $cmpTexte, $arrivee, $ordreJours): int {
    $nom = $cmpTexte(trim(($a['nom'] ?? '') . ' ' . ($a['prenom'] ?? '')), trim(($b['nom'] ?? '') . ' ' . ($b['prenom'] ?? '')));
    $arr = $arrivee($a) <=> $arrivee($b);
    $jour = ($ordreJours[mb_strtolower((string) ($a['jour'] ?? ''))] ?? 9) <=> ($ordreJours[mb_strtolower((string) ($b['jour'] ?? ''))] ?? 9);
    $heure = strcmp((string) ($a['heure_debut'] ?? ''), (string) ($b['heure_debut'] ?? ''));
    $chaine = $tri === 'arrivee' ? [$arr, $nom, $jour, $heure] : [$nom, $arr, $jour, $heure];
    foreach ($chaine as $c) { if ($c !== 0) { return $c; } }
    return $a['_ord'] <=> $b['_ord'];
});

// Disponibilités regroupées par enseignant (après filtre et tri)
$groupes = [];
foreach ($rows as $r) {
    $groupes[trim($r['prenom'] . ' ' . $r['nom'])][] = $r;
}
$initiales = static fn(string $prenom, string $nom): string =>
    mb_strtoupper(mb_substr(trim($prenom), 0, 1) . mb_substr(trim($nom), 0, 1));
$fmtDate = static fn(string $d): string => date('d/m/Y', strtotime($d));

// Par enseignant (ordre alphabétique) : une seule ligne par jour déclaré, valable sur toute la période affichée
$joursFr = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$parDate = [];
if ($modeDate) {
    foreach ($groupes as $nom => $lignes) {
        usort($lignes, static fn(array $x, array $y): int =>
            (($ordreJours[mb_strtolower((string) $x['jour'])] ?? 9) <=> ($ordreJours[mb_strtolower((string) $y['jour'])] ?? 9))
            ?: strcmp((string) $x['heure_debut'], (string) $y['heure_debut']));
        $nbD = count(array_filter($lignes, static fn(array $l): bool => $l['type_dispo'] === 'DISPONIBLE'));
        $parDate[$nom] = ['dispo' => $nbD, 'indispo' => count($lignes) - $nbD, 'lignes' => $lignes];
    }
}
?>
<style>
  /* ===== Collecte des disponibilités : styles autonomes (aucune recompilation Tailwind requise) ===== */
  .dp { --navy: #16285a; --gold: #facc15; --green: #10b981; --rose: #f43f5e; --ink: #0f1f4d; --muted: #64748b; --line: rgba(148, 163, 184, .3); }
  .dp * { box-sizing: border-box; }
  .dp-hero { position: relative; overflow: hidden; isolation: isolate; }
  .dp-chip { display: inline-flex; align-items: center; gap: .45rem; padding: .35rem .8rem; border-radius: 999px; font-size: .75rem; font-weight: 600;
    background: rgba(255, 255, 255, .10); border: 1px solid rgba(255, 255, 255, .2); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); }

  .dp-card { position: relative; background: #fff; border: 1px solid var(--line); border-radius: 1.1rem; padding: 1.1rem; margin-bottom: 1.25rem; overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 28px -16px rgba(15, 23, 42, .18); }
  @media (min-width: 640px) { .dp-card { padding: 1.5rem 1.6rem; } }
  .dp-head { display: flex; align-items: flex-start; gap: .8rem; margin-bottom: 1.1rem; }
  .dp-badge { flex-shrink: 0; width: 2.2rem; height: 2.2rem; display: grid; place-items: center; border-radius: .75rem; color: #fff; font-size: .82rem;
    background: var(--navy); box-shadow: 0 6px 12px -8px rgba(22, 40, 90, .4); }
  .dp-badge i { opacity: .82; }
  .dp-badge.gold { background: var(--gold); color: var(--navy); box-shadow: 0 6px 12px -8px rgba(245, 158, 11, .45); }
  .dp-badge.green { background: #059669; box-shadow: 0 6px 12px -8px rgba(5, 150, 105, .45); }
  .dp-title { margin: 0; font-size: 1.1rem; font-weight: 800; color: var(--ink); line-height: 1.25; }
  .dp-sub { margin: .2rem 0 0; font-size: .85rem; color: var(--muted); }

  /* --- Formulaire --- */
  .dp-form { display: grid; gap: 1.1rem; }
  .dp-grid { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 768px) { .dp-grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .dp-field { display: block; min-width: 0; }
  .dp-label { display: block; margin-bottom: .35rem; font-size: .85rem; font-weight: 700; color: var(--ink); }
  .dp-input { display: block; width: 100%; min-width: 0; background: #fff; color: #0f172a; font: inherit; font-size: 1rem; line-height: 1.4;
    padding: .72rem .9rem; border: 1px solid #cbd5e1; border-radius: .75rem; transition: border-color .2s, box-shadow .2s; }
  .dp-input::placeholder { color: #94a3b8; }
  .dp-input:focus { outline: none; border-color: #e0a800; box-shadow: 0 0 0 4px rgba(250, 204, 21, .28); }
  textarea.dp-input { resize: vertical; min-height: 6.5rem; }
  .dp-count { margin-top: .3rem; font-size: .75rem; color: var(--muted); text-align: right; }
  .dp-note { display: flex; gap: .65rem; align-items: flex-start; padding: .8rem 1rem; border-radius: .85rem; font-size: .88rem; line-height: 1.45;
    color: #1e3a8a; background: #eff6ff; border: 1px solid #c7d2fe; }
  .dp-note i { margin-top: .15rem; }

  /* --- Destinataires --- */
  .dp-tools { display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; margin-bottom: .75rem; }
  .dp-search { position: relative; flex: 1 1 14rem; min-width: 0; }
  .dp-search i { position: absolute; left: .85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: .85rem; }
  .dp-search .dp-input { padding-left: 2.3rem; }
  .dp-all { display: inline-flex; align-items: center; gap: .5rem; padding: .6rem .9rem; border: 1px solid #cbd5e1; border-radius: .75rem; background: #f8fafc; font-size: .88rem; font-weight: 600; color: var(--ink); cursor: pointer; user-select: none; }
  .dp-all input { width: 1.05rem; height: 1.05rem; accent-color: var(--navy); }
  .dp-selcount { font-size: .82rem; font-weight: 700; color: var(--navy); background: rgba(250, 204, 21, .25); padding: .3rem .7rem; border-radius: 999px; white-space: nowrap; }
  .dp-people { display: grid; gap: .6rem; grid-template-columns: minmax(0, 1fr); }
  @media (min-width: 640px) { .dp-people { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (min-width: 1100px) { .dp-people { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
  .dp-pers { position: relative; display: block; cursor: pointer; min-width: 0; }
  .dp-pers[hidden] { display: none; }
  .dp-sr { position: absolute; opacity: 0; pointer-events: none; }
  .dp-pers-body { display: flex; align-items: center; gap: .8rem; padding: .75rem .9rem; border: 1.5px solid #e2e8f0; border-radius: .9rem; background: #fff; transition: border-color .2s, background .2s, box-shadow .2s, transform .2s; }
  .dp-pers:hover .dp-pers-body { border-color: #cbd5e1; transform: translateY(-1px); }
  .dp-sr:focus-visible + .dp-pers-body { outline: 3px solid rgba(250, 204, 21, .6); outline-offset: 2px; }
  .dp-sr:checked + .dp-pers-body { border-color: #e0a800; background: #fffbeb; box-shadow: 0 8px 20px -12px rgba(224, 168, 0, .7); }
  .dp-avatar { flex-shrink: 0; width: 2.6rem; height: 2.6rem; display: grid; place-items: center; border-radius: 50%; font-size: .85rem; font-weight: 800; color: #fff; background: var(--navy); }
  .dp-pers-txt { flex: 1; min-width: 0; }
  .dp-pers-name { display: block; font-size: .95rem; font-weight: 700; color: var(--ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .dp-pers-mail { display: block; font-size: .78rem; color: var(--muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .dp-pers-warn { display: inline-block; margin-top: .15rem; font-size: .7rem; font-weight: 700; color: #b45309; background: #fef3c7; padding: .1rem .5rem; border-radius: 999px; }
  .dp-tick { flex-shrink: 0; width: 1.5rem; height: 1.5rem; display: grid; place-items: center; border-radius: 50%; border: 2px solid #cbd5e1; color: transparent; font-size: .7rem; transition: all .2s; }
  .dp-sr:checked + .dp-pers-body .dp-tick { background: var(--green); border-color: var(--green); color: #fff; transform: scale(1.08); }
  .dp-empty { grid-column: 1 / -1; padding: 1.5rem; text-align: center; font-size: .9rem; color: var(--muted); border: 2px dashed rgba(148, 163, 184, .45); border-radius: .9rem; background: rgba(241, 245, 249, .6); }

  .dp-btn { display: inline-flex; align-items: center; justify-content: center; gap: .55rem; padding: .85rem 1.5rem; border: 0; border-radius: .85rem; font: inherit; font-size: .95rem; font-weight: 800; color: #fff; cursor: pointer;
    background: var(--navy); box-shadow: 0 12px 24px -12px rgba(22, 40, 90, .8); transition: transform .2s, box-shadow .2s, opacity .2s; }
  .dp-btn:hover:not(:disabled) { transform: translateY(-2px); box-shadow: 0 18px 30px -12px rgba(22, 40, 90, .85); }
  .dp-btn:disabled { opacity: .45; cursor: not-allowed; box-shadow: none; }
  .dp-btn.ghost { background: #fff; color: var(--ink); border: 1px solid #cbd5e1; box-shadow: none; padding: .7rem 1.1rem; }
  .dp-actions { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; }
  @media (max-width: 639px) { .dp-actions .dp-btn:not(.ghost) { width: 100%; } }

  /* --- Suivi : tableau -> cartes sur mobile --- */
  .dp-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
  .dp-table th { padding: .75rem .9rem; text-align: left; font-size: .72rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: var(--muted); background: #f8fafc; border-bottom: 1px solid var(--line); }
  .dp-table td { padding: .9rem; border-bottom: 1px solid rgba(148, 163, 184, .2); vertical-align: top; color: #334155; }
  .dp-table tbody tr:hover { background: #fafcff; }
  .dp-table td.main { font-weight: 700; color: var(--ink); }
  .dp-pill { display: inline-block; padding: .2rem .65rem; border-radius: 999px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
  .dp-pill.ok { background: #d1fae5; color: #047857; }
  .dp-pill.wait { background: #fef3c7; color: #b45309; }
  .dp-pill.late { background: #ffe4e6; color: #be123c; }
  .dp-pill.off { background: #ffe4e6; color: #be123c; }
  .dp-progress { width: 100%; min-width: 7rem; height: .45rem; margin-top: .45rem; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
  .dp-progress span { display: block; height: 100%; border-radius: inherit; background: #10b981; }
  .dp-chips { display: flex; flex-wrap: wrap; gap: .3rem; }
  .dp-mini { padding: .15rem .55rem; border-radius: 999px; font-size: .72rem; font-weight: 600; background: #f1f5f9; color: #475569; }
  @media (max-width: 719px) {
    .dp-table thead { display: none; }
    .dp-table, .dp-table tbody, .dp-table tr, .dp-table td { display: block; width: 100%; }
    .dp-table tr { margin-bottom: .8rem; border: 1px solid var(--line); border-radius: .9rem; background: #fff; overflow: hidden; }
    .dp-table td { display: flex; justify-content: space-between; gap: 1rem; padding: .65rem .9rem; border-bottom: 1px dashed rgba(148, 163, 184, .3); text-align: right; }
    .dp-table td:last-child { border-bottom: 0; }
    .dp-table td::before { content: attr(data-label); flex-shrink: 0; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); text-align: left; }
    .dp-table td.main { display: block; background: #f8fafc; text-align: left; }
    .dp-table td.main::before { display: none; }
    .dp-chips { justify-content: flex-end; }
  }
  .dp-vide { padding: 2rem 1rem; text-align: center; color: var(--muted); font-size: .92rem; }

  /* --- Disponibilités par enseignant --- */
  .dp-summary { display: grid; gap: .75rem; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-bottom: 1rem; }
  .dp-sum { padding: .8rem .6rem; border-radius: .9rem; text-align: center; background: #f8fafc; border: 1px solid var(--line); }
  .dp-sum strong { display: block; font-size: 1.5rem; font-weight: 800; line-height: 1.1; color: var(--ink); }
  .dp-sum span { font-size: .72rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: var(--muted); }
  .dp-sum.g strong { color: #059669; } .dp-sum.r strong { color: #e11d48; }
  .dp-filter { display: flex; flex-wrap: wrap; gap: .6rem; align-items: flex-end; margin-bottom: 1.1rem; }
  .dp-filter .dp-field { flex: 1 1 14rem; }

  .dp-filter .dp-field.sm { flex: 1 1 9.5rem; }
  .dp-resultbar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin: 0 0 .9rem; font-size: .85rem; color: var(--muted); }
  .dp-resultbar strong { color: var(--ink); }
  .dp-resultbar .dp-mini { background: #eef2f9; color: #1f3666; font-weight: 700; }
  .dp-warn { margin-bottom: .9rem; }
  .dp-reveal { opacity: 0; transform: translateY(14px); animation: dpUp .8s cubic-bezier(.22, 1, .36, 1) forwards; animation-delay: calc(var(--i, 0) * 80ms); }
  @keyframes dpUp { 0% { opacity: 0; transform: translateY(28px) scale(.985); } 55% { opacity: 1; transform: translateY(-6px) scale(1); } 100% { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) { .dp-reveal { opacity: 1; transform: none; animation: none; } .dp-hero::before, .dp-hero::after { animation: none; } .dp-pers-body, .dp-btn { transition: none; } }
</style>

<div class="dp">

<section class="dp-hero dp-reveal mb-6 rounded-2xl bg-navy-800 p-5 text-white sm:p-8" style="--i:0">
    <p class="text-sm font-semibold text-gold-300">Responsable pédagogique</p>
    <h2 class="mt-1 text-xl font-bold sm:text-2xl">Collecte des disponibilités</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        <span class="dp-chip"><i class="fa-solid fa-paper-plane"></i><?= count($suivi) ?> demande<?= count($suivi) > 1 ? 's' : '' ?> lancée<?= count($suivi) > 1 ? 's' : '' ?></span>
        <span class="dp-chip"><i class="fa-solid fa-user-check"></i><?= count($groupesTous) ?> enseignant<?= count($groupesTous) > 1 ? 's' : '' ?> ayant déclaré</span>
    </div>
</section>

<!-- ============ Lancer une demande ============ -->
<section class="dp-card dp-reveal" style="--i:1">
    <div class="dp-head">
        <span class="dp-badge gold"><i class="fa-solid fa-bullhorn"></i></span>
        <div>
            <h3 class="dp-title">Lancer une demande de disponibilité</h3>
        </div>
    </div>

    <form method="post" action="<?= e(url('responsable/disponibilites/demande')) ?>" class="dp-form" id="form-demande">
        <?= Csrf::field() ?>

        <label class="dp-field">
            <span class="dp-label">Objet de la demande</span>
            <input type="text" name="titre" maxlength="150" required class="dp-input"
                   placeholder="Ex. Collecte des disponibilités du semestre 2">
        </label>

        <div class="dp-grid three">
            <label class="dp-field">
                <span class="dp-label">Date limite de réponse</span>
                <input type="date" name="date_limite" min="<?= e($aujourdhui) ?>" required class="dp-input">
            </label>
            <label class="dp-field">
                <span class="dp-label">Début de la période concernée</span>
                <input type="date" name="periode_debut" id="periode_debut" required class="dp-input">
            </label>
            <label class="dp-field">
                <span class="dp-label">Fin de la période concernée</span>
                <input type="date" name="periode_fin" id="periode_fin" required class="dp-input">
            </label>
        </div>

        <label class="dp-field">
            <span class="dp-label">Message</span>
            <textarea name="message" id="message" maxlength="500" rows="3" required class="dp-input"
                      placeholder="Veuillez déclarer vos disponibilités et indisponibilités dans votre espace enseignant..."></textarea>
            <span class="dp-count"><span id="message-compteur">0</span> / 500</span>
        </label>

        <div>
            <p class="dp-label">Enseignants destinataires</p>
            <div class="dp-tools">
                <div class="dp-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="recherche-ens" class="dp-input" placeholder="Rechercher un enseignant…" autocomplete="off">
                </div>
                <label class="dp-all">
                    <input type="checkbox" id="selection-tous">
                    Tout sélectionner
                </label>
                <span class="dp-selcount" id="compteur-ens">0 sélectionné</span>
            </div>

            <div class="dp-people" id="liste-ens">
                <?php foreach ($enseignants as $enseignant): ?>
                    <label class="dp-pers" data-nom="<?= e(mb_strtolower($enseignant['prenom'] . ' ' . $enseignant['nom'] . ' ' . $enseignant['email'])) ?>">
                        <input type="checkbox" class="dp-sr enseignant-destinataire" name="enseignants[]" value="<?= (int) $enseignant['id_pers'] ?>">
                        <span class="dp-pers-body">
                            <span class="dp-avatar"><?= e($initiales((string) $enseignant['prenom'], (string) $enseignant['nom'])) ?></span>
                            <span class="dp-pers-txt">
                                <span class="dp-pers-name"><?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?></span>
                                <span class="dp-pers-mail"><?= e($enseignant['email']) ?></span>
                                <?php if (!$enseignant['id_utilisateur']): ?>
                                    <span class="dp-pers-warn">Aucun compte de connexion</span>
                                <?php endif; ?>
                            </span>
                            <span class="dp-tick"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                        </span>
                    </label>
                <?php endforeach; ?>
                <p class="dp-empty" id="aucun-ens" hidden>Aucun enseignant ne correspond à votre recherche.</p>
            </div>
        </div>

        <div class="dp-actions">
            <button type="submit" class="dp-btn" id="btn-envoi" disabled title="Sélectionnez au moins un enseignant">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                Envoyer la demande
            </button>
        </div>
    </form>
</section>

<!-- ============ Suivi des demandes ============ -->
<section class="dp-card dp-reveal" style="--i:2">
    <div class="dp-head">
        <span class="dp-badge"><i class="fa-solid fa-list-check"></i></span>
        <div>
            <h3 class="dp-title">Suivi des demandes</h3>
        </div>
    </div>

    <?php if ($suivi): ?>
    <table class="dp-table">
        <thead>
            <tr><th>Objet</th><th>Période</th><th>Limite</th><th>Réponses</th><th>Sans réponse</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php foreach ($suivi as $s): ?>
            <?php
                $rep = (int) $s['nb_reponses'];
                $tot = (int) $s['nb_destinataires'];
                $complet = $tot > 0 && $rep === $tot;
                $depasse = !$complet && $s['date_limite'] < $aujourdhui;
                $part = $tot > 0 ? (int) round($rep * 100 / $tot) : 0;
                $attente = array_values(array_filter(array_map('trim', explode(',', (string) ($s['en_attente'] ?? '')))));
                $urgent = !$complet && !$depasse && $s['date_limite'] <= date('Y-m-d', strtotime('+' . \App\Models\DemandeDisponibilite::JOURS_ALERTE . ' days'));
                $cible = (int) ($_GET['demande'] ?? 0) === (int) $s['id_demande'];
            ?>
            <tr<?= $cible ? ' style="background:#fffbeb;outline:2px solid #facc15"' : '' ?>>
                <td class="main" data-label="Objet"><?= e($s['titre']) ?></td>
                <td data-label="Période"><?= e(date('d/m/Y', strtotime($s['periode_debut']))) ?> – <?= e(date('d/m/Y', strtotime($s['periode_fin']))) ?></td>
                <td data-label="Limite">
                    <?= e(date('d/m/Y', strtotime($s['date_limite']))) ?>
                    <?php if ($depasse): ?><span class="dp-pill late">Dépassée</span><?php endif; ?>
                    <?php if ($urgent): ?><span class="dp-pill wait">Bientôt terminée</span><?php endif; ?>
                </td>
                <td data-label="Réponses">
                    <span>
                        <span class="dp-pill <?= $complet ? 'ok' : 'wait' ?>"><?= $rep ?> / <?= $tot ?></span>
                        <span class="dp-progress" aria-hidden="true"><span style="width:<?= $part ?>%"></span></span>
                    </span>
                </td>
                <td data-label="Sans réponse">
                    <?php if ($attente): ?>
                        <span class="dp-chips"><?php foreach ($attente as $nom): ?><span class="dp-mini"><?= e($nom) ?></span><?php endforeach; ?></span>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td data-label="Action">
                    <?php if ($complet): ?>
                        <span class="dp-pill ok">Complète</span>
                    <?php else: ?>
                        <form method="post" action="<?= e(url('responsable/disponibilites/' . (int) $s['id_demande'] . '/relancer')) ?>"
                              data-confirm="Relancer les enseignants sans réponse ?" data-confirm-label="Relancer"
                              style="display:grid;gap:.4rem;min-width:11rem;margin:0">
                            <?= Csrf::field() ?>
                            <label style="font-size:.75rem;font-weight:700">Nouvelle date limite
                                <input type="date" name="date_limite" class="dp-input" required min="<?= e($aujourdhui) ?>"
                                       value="<?= e(max(substr((string) $s['date_limite'], 0, 10), date('Y-m-d', strtotime('+3 days')))) ?>">
                            </label>
                            <button type="submit" class="dp-btn ghost" style="<?= $urgent || $depasse ? 'background:#facc15;border-color:#facc15' : '' ?>">
                                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>Relancer
                            </button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p class="dp-vide">Aucune demande lancée pour le moment.</p>
    <?php endif; ?>
</section>

<!-- ============ Réponses classées en PDF ============ -->
<?php $avecReponses = array_values(array_filter($suivi, static fn (array $s): bool => (int) $s['nb_reponses'] > 0)); ?>
<section class="dp-card dp-reveal" id="reponses-pdf" style="--i:3">
    <div class="dp-head">
        <span class="dp-badge gold"><i class="fa-solid fa-folder-open"></i></span>
        <div>
            <h3 class="dp-title">Réponses reçues (fichiers PDF)</h3>
        </div>
    </div>
    <?php if ($avecReponses): ?>
    <table class="dp-table">
        <thead><tr><th>Demande</th><th>Période</th><th>Réponses</th><th>Fichier</th></tr></thead>
        <tbody>
        <?php foreach ($avecReponses as $s): ?>
            <tr>
                <td class="main" data-label="Demande"><?= e($s['titre']) ?></td>
                <td data-label="Période"><?= e($fmtDate($s['periode_debut'])) ?> – <?= e($fmtDate($s['periode_fin'])) ?></td>
                <td data-label="Réponses"><span class="dp-pill <?= (int) $s['nb_reponses'] === (int) $s['nb_destinataires'] ? 'ok' : 'wait' ?>"><?= (int) $s['nb_reponses'] ?> / <?= (int) $s['nb_destinataires'] ?></span></td>
                <td data-label="Fichier">
                    <a class="dp-btn ghost" href="<?= e(url('responsable/disponibilites/' . (int) $s['id_demande'] . '/pdf')) ?>" download>
                        <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>Télécharger le PDF
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <p class="dp-vide">Aucune réponse reçue pour le moment.</p>
    <?php endif; ?>
</section>

<!-- ============ Disponibilités déclarées ============ -->
<section class="dp-card dp-reveal" style="--i:3">
    <div class="dp-head">
        <span class="dp-badge green"><i class="fa-solid fa-calendar-check"></i></span>
        <div>
            <h3 class="dp-title">Disponibilités déclarées par les enseignants</h3>
        </div>
    </div>

    <?php
        $nbDispo = 0;
        foreach ($rows as $r) { if ($r['type_dispo'] === 'DISPONIBLE') { $nbDispo++; } }
        $nbIndispo = count($rows) - $nbDispo;
    ?>
    <div class="dp-summary">
        <div class="dp-sum"><strong><?= count($groupes) ?></strong><span>Enseignants</span></div>
        <div class="dp-sum g"><strong><?= $nbDispo ?></strong><span>Disponibles</span></div>
        <div class="dp-sum r"><strong><?= $nbIndispo ?></strong><span>Indisponibles</span></div>
    </div>

    <form method="get" action="<?= e(url('responsable/disponibilites')) ?>" class="dp-filter" id="form-filtre">
        <?php if ($suivi): ?>
        <label class="dp-field">
            <span class="dp-label">Période d'une demande</span>
            <select id="choix-periode" class="dp-input">
                <option value="">— Choisir une période —</option>
                <?php foreach ($suivi as $s): ?>
                    <option value="1" data-debut="<?= e(substr((string) $s['periode_debut'], 0, 10)) ?>" data-fin="<?= e(substr((string) $s['periode_fin'], 0, 10)) ?>">
                        <?= e($s['titre']) ?> (<?= e($fmtDate($s['periode_debut'])) ?> – <?= e($fmtDate($s['periode_fin'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <label class="dp-field sm">
            <span class="dp-label">Du</span>
            <input type="date" name="periode_debut" id="filtre_debut" value="<?= e($filtreDebut) ?>" class="dp-input">
        </label>
        <label class="dp-field sm">
            <span class="dp-label">Au</span>
            <input type="date" name="periode_fin" id="filtre_fin" value="<?= e($filtreFin) ?>" class="dp-input">
        </label>
        <label class="dp-field">
            <span class="dp-label">Enseignant</span>
            <select name="enseignant" class="dp-input">
                <option value="">Tous les enseignants</option>
                <?php foreach ($enseignants as $enseignant): ?>
                    <option value="<?= (int) $enseignant['id_pers'] ?>" <?= (int) $selected === (int) $enseignant['id_pers'] ? 'selected' : '' ?>>
                        <?= e($enseignant['prenom'] . ' ' . $enseignant['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="dp-field sm">
            <span class="dp-label">Classer par</span>
            <select name="tri" class="dp-input">
                <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
                <option value="arrivee" <?= $tri === 'arrivee' ? 'selected' : '' ?>>Ordre d'arrivée</option>
            </select>
        </label>
        <button class="dp-btn ghost" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i>Filtrer</button>
        <a href="<?= e(url('responsable/disponibilites')) ?>" class="dp-btn ghost">Réinitialiser</a>
    </form>

    <p class="dp-resultbar">
        <span><strong><?= count($rows) ?></strong> créneau<?= count($rows) > 1 ? 'x' : '' ?> · <strong><?= count($groupes) ?></strong> enseignant<?= count($groupes) > 1 ? 's' : '' ?></span>
        <?php if ($modeDate): ?>
            <span class="dp-mini"><i class="fa-regular fa-calendar"></i> du <?= e($fmtDate($periodeDebut)) ?> au <?= e($fmtDate($periodeFin)) ?><?= $periodeParDefaut ? ' (dernière demande)' : '' ?></span>
        <?php endif; ?>
        <span class="dp-mini"><?= $tri === 'arrivee' ? "Ordre d'arrivée" : 'Nom croissant' ?></span>
    </p>

    <?php if ($modeDate): ?>
        <?php if ($parDate): ?>
            <?php foreach ($parDate as $nom => $g): ?>
                <?php $prem = $groupes[$nom][0]; ?>
                <div class="dp-card" style="margin-bottom:1rem;padding:1rem">
                    <div class="dp-head" style="margin-bottom:.6rem;align-items:center">
                        <span class="dp-avatar"><?= e($initiales((string) $prem['prenom'], (string) $prem['nom'])) ?></span>
                        <div>
                            <h4 class="dp-title" style="font-size:1rem"><?= e($nom) ?></h4>
                            <p class="dp-sub">
                                <span class="dp-pill ok"><?= (int) $g['dispo'] ?> disponible<?= $g['dispo'] > 1 ? 's' : '' ?></span>
                                <span class="dp-pill off"><?= (int) $g['indispo'] ?> indisponible<?= $g['indispo'] > 1 ? 's' : '' ?></span>
                            </p>
                        </div>
                    </div>
                    <table class="dp-table">
                        <thead><tr><th>Jour</th><th>Horaire</th><th>Statut</th><th>Commentaire</th></tr></thead>
                        <tbody>
                        <?php foreach ($g['lignes'] as $l): $ok = $l['type_dispo'] === 'DISPONIBLE'; ?>
                            <tr>
                                <td class="main" data-label="Jour"><?= e(ucfirst(mb_strtolower((string) $l['jour']))) ?></td>
                                <td data-label="Horaire"><?= e(substr((string) $l['heure_debut'], 0, 5)) ?> – <?= e(substr((string) $l['heure_fin'], 0, 5)) ?></td>
                                <td data-label="Statut"><span class="dp-pill <?= $ok ? 'ok' : 'off' ?>"><?= $ok ? 'Disponible' : 'Indisponible' ?></span></td>
                                <td data-label="Commentaire"><?= !empty($l['commentaire']) ? e($l['commentaire']) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="dp-vide">Aucune disponibilité déclarée sur cette période.</p>
        <?php endif; ?>
    <?php elseif ($rows): ?>
        <table class="dp-table">
            <thead>
                <tr><th>Enseignant</th><?php if ($aPeriode): ?><th>Période</th><?php endif; ?><th>Jour</th><th>Horaire</th><th>Statut</th><th>Commentaire</th><?php if ($cleDate): ?><th>Reçue le</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php $ok = $row['type_dispo'] === 'DISPONIBLE'; ?>
                <tr>
                    <td class="main" data-label="Enseignant"><?= e(trim($row['prenom'] . ' ' . $row['nom'])) ?></td>
                    <?php if ($aPeriode): ?>
                        <td data-label="Période"><?= !empty($row['periode_debut']) ? e($fmtDate($row['periode_debut'])) . ' – ' . e($fmtDate($row['periode_fin'])) : '—' ?></td>
                    <?php endif; ?>
                    <td data-label="Jour"><?= e($row['jour']) ?></td>
                    <td data-label="Horaire"><?= e(substr($row['heure_debut'], 0, 5)) ?> – <?= e(substr($row['heure_fin'], 0, 5)) ?></td>
                    <td data-label="Statut"><span class="dp-pill <?= $ok ? 'ok' : 'off' ?>"><?= $ok ? 'Disponible' : 'Indisponible' ?></span></td>
                    <td data-label="Commentaire"><?= !empty($row['commentaire']) ? e($row['commentaire']) : '—' ?></td>
                    <?php if ($cleDate): ?>
                        <td data-label="Reçue le"><?= !empty($row[$cleDate]) ? e(date('d/m/Y H:i', strtotime((string) $row[$cleDate]))) : '—' ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="dp-vide"><?= ($filtrePeriodeActif || $selected) ? 'Aucune disponibilité ne correspond à ces filtres.' : 'Aucune disponibilité déclarée pour le moment.' ?></p>
    <?php endif; ?>
</section>

</div>

<script>
(function () {
    var liste = document.getElementById('liste-ens');
    if (!liste) return;
    var cases = Array.prototype.slice.call(liste.querySelectorAll('.enseignant-destinataire'));
    var cartes = Array.prototype.slice.call(liste.querySelectorAll('.dp-pers'));
    var tous = document.getElementById('selection-tous');
    var compteur = document.getElementById('compteur-ens');
    var bouton = document.getElementById('btn-envoi');
    var recherche = document.getElementById('recherche-ens');
    var vide = document.getElementById('aucun-ens');

    function visibles() { return cases.filter(function (c) { return !c.closest('.dp-pers').hidden; }); }

    function maj() {
        var n = cases.filter(function (c) { return c.checked; }).length;
        compteur.textContent = n + ' sélectionné' + (n > 1 ? 's' : '');
        bouton.disabled = n === 0;
        bouton.title = n === 0 ? 'Sélectionnez au moins un enseignant' : '';
        var v = visibles();
        tous.checked = v.length > 0 && v.every(function (c) { return c.checked; });
    }

    tous.addEventListener('change', function () {
        visibles().forEach(function (c) { c.checked = tous.checked; });
        maj();
    });
    cases.forEach(function (c) { c.addEventListener('change', maj); });

    recherche.addEventListener('input', function () {
        var q = recherche.value.trim().toLowerCase();
        var n = 0;
        cartes.forEach(function (c) {
            var ok = !q || c.getAttribute('data-nom').indexOf(q) !== -1;
            c.hidden = !ok;
            if (ok) n++;
        });
        vide.hidden = n !== 0;
        maj();
    });

    // Compteur de caractères du message
    var msg = document.getElementById('message');
    var cpt = document.getElementById('message-compteur');
    if (msg && cpt) {
        var sync = function () { cpt.textContent = msg.value.length; };
        msg.addEventListener('input', sync);
        sync();
    }

    // La fin de période ne peut pas précéder le début
    var deb = document.getElementById('periode_debut');
    var fin = document.getElementById('periode_fin');
    if (deb && fin) {
        deb.addEventListener('change', function () {
            fin.min = deb.value;
            if (fin.value && fin.value < deb.value) { fin.value = deb.value; }
        });
    }

    maj();
})();
</script>

<script>
(function () {
    var choix = document.getElementById('choix-periode');
    var du = document.getElementById('filtre_debut');
    var au = document.getElementById('filtre_fin');
    if (!du || !au) return;
    if (choix) {
        choix.addEventListener('change', function () {
            var o = choix.options[choix.selectedIndex];
            if (!o || !o.getAttribute('data-debut')) return;
            du.value = o.getAttribute('data-debut');
            au.value = o.getAttribute('data-fin');
            document.getElementById('form-filtre').submit();
        });
    }
    function liberer() { if (choix) choix.selectedIndex = 0; }
    du.addEventListener('change', liberer);
    au.addEventListener('change', liberer);
})();
</script>
