<?php
use App\Helpers\Csrf;

/** @var array $enseignants $suivi $rows */
$auj = date('Y-m-d');
$ini = static fn(string $p, string $n): string => mb_strtoupper(mb_substr($p, 0, 1) . mb_substr($n, 0, 1));
$date = static fn(string $d): string => date('d/m/Y', strtotime($d));
$onglet = isset($_GET['demande']) ? 'demandes' : ($_GET['onglet'] ?? 'grille');
if (!in_array($onglet, ['grille', 'demandes', 'nouvelle'], true)) { $onglet = 'grille'; }
$jours = ['LUNDI' => 'Lundi', 'MARDI' => 'Mardi', 'MERCREDI' => 'Mercredi', 'JEUDI' => 'Jeudi', 'VENDREDI' => 'Vendredi', 'SAMEDI' => 'Samedi'];
$creneaux = ['Matin' => ['00:00', '12:00', 'fa-sun'], 'Après-midi' => ['12:00', '24:00', 'fa-cloud-sun']];
usort($rows, static fn(array $a, array $b): int => (int) $a['id_dispo'] <=> (int) $b['id_dispo']); // ordre d'arrivée dans chaque créneau
?>
<style>
.ed{--b:#16285a;--j:#facc15;--t:#0f1f4d;--g:#64748b;--l:#e2e8f0;color:var(--t)}
.ed *{box-sizing:border-box}.ed [hidden]{display:none!important}
.ed h2,.ed h3,.ed p{margin:0}
.ed-top{background:var(--b);border-radius:1.4rem;padding:1.4rem;color:#fff;margin-bottom:1.2rem}
.ed-top h2{font-size:clamp(1.3rem,3vw,1.9rem);font-weight:800;color:#fff;margin-bottom:1rem}
.ed-tabs{position:relative;display:grid;grid-template-columns:repeat(3,1fr);max-width:36rem;background:rgba(255,255,255,.1);border-radius:99px;padding:.3rem}
.ed-tabs i{position:absolute;top:.3rem;bottom:.3rem;left:.3rem;width:calc((100% - .6rem)/3);background:var(--j);border-radius:99px;transform:translateX(calc(var(--p)*100%));transition:transform .4s cubic-bezier(.34,1.3,.64,1)}
.ed-tabs button{position:relative;border:0;background:none;color:#fff;font:700 .85rem inherit;font-family:inherit;padding:.65rem .3rem;cursor:pointer;transition:color .3s}
.ed-tabs button[aria-selected=true]{color:var(--b)}
.ed-pane{animation:edUp .45s ease both}
.ed-search{width:100%;border:2px solid var(--l);border-radius:.9rem;padding:.7rem 1rem;background:#fff;color:var(--t);font:inherit;transition:.2s}
.ed-search:focus{outline:0;border-color:var(--b);box-shadow:0 0 0 4px rgba(250,204,21,.4)}
.ed-week{display:grid;gap:1rem;margin-top:1rem;grid-template-columns:repeat(auto-fit,minmax(17rem,1fr))}
.ed-card{background:#fff;border:1px solid var(--l);border-radius:1.1rem;overflow:hidden;animation:edUp .5s ease both;animation-delay:calc(var(--i,0)*70ms);transition:box-shadow .25s,transform .25s}
.ed-card:hover{transform:translateY(-4px);box-shadow:0 18px 30px -18px rgba(22,40,90,.45)}
.ed-day{display:flex;justify-content:space-between;align-items:center;padding:.8rem 1rem;background:var(--b);color:#fff;border-bottom:4px solid var(--j)}
.ed-day h3{font-size:1.05rem;font-weight:800;color:#fff}.ed-day span{font-size:.75rem;opacity:.85}
.ed-slot{padding:.8rem 1rem}.ed-slot+.ed-slot{border-top:1px dashed var(--l)}
.ed-slot>p{font-size:.8rem;font-weight:700;color:var(--g);margin-bottom:.5rem}.ed-slot>p i{color:#d4a20a;margin-right:.4rem}
.ed-qui{display:flex;gap:.6rem;align-items:center;padding:.45rem .6rem;border-radius:.8rem;background:#f1f5ff;margin-top:.4rem;transition:transform .2s}
.ed-qui:hover{transform:translateX(5px)}
.ed-qui.non{background:#fef9c3}
.ed-qui div{display:grid;min-width:0;font-size:.85rem}.ed-qui small{color:var(--g)}
.ed-av{flex:none;display:grid;place-items:center;width:2.2rem;height:2.2rem;border-radius:50%;background:var(--b);color:var(--j);font-size:.72rem;font-weight:800}
.ed-vide{font-size:.82rem;color:var(--g)}
.ed-box{padding:1.2rem}
.ed-ring{flex:none;display:grid;place-items:center;width:4.6rem;height:4.6rem;border-radius:50%;background:conic-gradient(var(--b) calc(var(--v)*1%),var(--l) 0)}
.ed-ring b{display:grid;place-items:center;width:3.6rem;height:3.6rem;border-radius:50%;background:#fff;font-size:.9rem}
.ed-ligne{display:flex;gap:1rem;align-items:center}.ed-ligne small{color:var(--g)}
.ed ol{margin:.8rem 0;padding-left:1.2rem;list-style:decimal;font-size:.85rem}
.ed-act{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-top:.8rem}.ed-act form{display:flex;flex-wrap:wrap;gap:.5rem;margin:0}
.ed-act .ed-search{width:auto;padding:.45rem .7rem}
.ed-btn{display:inline-block;border:2px solid var(--b);border-radius:.8rem;background:var(--b);color:#fff;font:700 .88rem inherit;font-family:inherit;padding:.6rem 1.1rem;cursor:pointer;transition:.2s}
.ed-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 10px 18px -10px var(--b)}
.ed-btn.clair{background:#fff;color:var(--b)}.ed-btn:disabled{opacity:.4;cursor:not-allowed}
.ed-new{display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,22rem),1fr));align-items:start}
.ed-new label.ch{display:grid;gap:.35rem;font-weight:700;font-size:.85rem;margin-top:.9rem}
.ed-dates{display:grid;gap:0 .7rem;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr))}
.ed-liste{display:grid;gap:.5rem;max-height:22rem;overflow-y:auto;margin:.8rem 0;padding:.2rem}
.ed-pers{position:relative;cursor:pointer}.ed-pers input{position:absolute;opacity:0}
.ed-pers>span{display:flex;gap:.7rem;align-items:center;padding:.6rem .8rem;border:2px solid var(--l);border-radius:.9rem;transition:.2s}
.ed-pers>span>div{display:grid;flex:1;min-width:0;overflow-wrap:anywhere}.ed-pers small{color:var(--g)}
.ed-pers>span::after{content:"+";font-weight:800;color:var(--g);transition:transform .3s}
.ed-pers input:checked+span{background:var(--b);border-color:var(--b);color:#fff}
.ed-pers input:checked+span small{color:#cbd5f5}.ed-pers input:checked+span .ed-av{background:var(--j);color:var(--b)}
.ed-pers input:checked+span::after{content:"✓";color:var(--j);transform:rotate(360deg)}
.ed-pers input:focus-visible+span{outline:3px solid var(--j)}.ed-pers input:disabled+span{opacity:.45;cursor:not-allowed}
@keyframes edUp{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.ed *{animation:none!important;transition:none!important}}
</style>

<div class="ed">
<header class="ed-top">
    <h2>Disponibilités de la semaine</h2>
    <div class="ed-tabs" role="tablist" style="--p:<?= array_search($onglet, ['grille', 'demandes', 'nouvelle'], true) ?>">
        <i aria-hidden="true"></i>
        <?php foreach (['grille' => 'Semaine', 'demandes' => 'Demandes', 'nouvelle' => 'Nouvelle'] as $k => $t): ?>
            <button type="button" role="tab" data-pane="<?= $k ?>" aria-selected="<?= $onglet === $k ? 'true' : 'false' ?>"><?= $t ?></button>
        <?php endforeach; ?>
    </div>
</header>

<section class="ed-pane" id="p-grille" <?= $onglet === 'grille' ? '' : 'hidden' ?>>
    <input type="search" class="ed-search" data-filtre=".ed-qui" placeholder="Rechercher un enseignant…" aria-label="Rechercher un enseignant">
    <div class="ed-week">
    <?php $n = 0; foreach ($jours as $cle => $jour): $duJour = array_filter($rows, static fn(array $r): bool => $r['jour'] === $cle); ?>
        <article class="ed-card" style="--i:<?= $n++ ?>">
            <div class="ed-day"><h3><?= $jour ?></h3><span><?= count($duJour) ?> déclaration<?= count($duJour) > 1 ? 's' : '' ?></span></div>
            <?php foreach ($creneaux as $nom => [$min, $max, $icone]):
                $liste = array_filter($duJour, static fn(array $r): bool => substr($r['heure_debut'], 0, 5) < $max && substr($r['heure_fin'], 0, 5) > $min); ?>
                <div class="ed-slot">
                    <p><i class="fa-solid <?= $icone ?>" aria-hidden="true"></i><?= $nom ?></p>
                    <?php if (!$liste): ?><span class="ed-vide">Personne pour l'instant</span><?php endif; ?>
                    <?php foreach ($liste as $r): $non = $r['type_dispo'] !== 'DISPONIBLE'; ?>
                        <div class="ed-qui <?= $non ? 'non' : '' ?>">
                            <span class="ed-av" aria-hidden="true"><?= e($ini($r['prenom'], $r['nom'])) ?></span>
                            <div>
                                <strong><?= e($r['prenom'] . ' ' . $r['nom']) ?></strong>
                                <small><?= $non ? 'Indisponible' : 'Disponible' ?> de <?= e(substr($r['heure_debut'], 0, 5)) ?> à <?= e(substr($r['heure_fin'], 0, 5)) ?></small>
                                <?php if ($r['commentaire']): ?><small><?= e($r['commentaire']) ?></small><?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </article>
    <?php endforeach; ?>
    </div>
</section>

<section class="ed-pane" id="p-demandes" <?= $onglet === 'demandes' ? '' : 'hidden' ?>>
    <?php if (!$suivi): ?><p class="ed-card ed-box">Aucune demande lancée pour le moment.</p><?php endif; ?>
    <div class="ed-week">
    <?php foreach ($suivi as $k => $s): $id = (int) $s['id_demande']; $rep = (int) $s['nb_reponses']; $tot = (int) $s['nb_destinataires']; $fini = ($tot > 0 && $rep === $tot) || $s['cloturee_le']; ?>
        <article class="ed-card ed-box" style="--i:<?= min($k, 8) ?>">
            <div class="ed-ligne">
                <div class="ed-ring" style="--v:<?= $tot ? round($rep * 100 / $tot) : 0 ?>"><b><?= $rep ?>/<?= $tot ?></b></div>
                <div><h3><?= e($s['titre']) ?></h3><small><?= e($date($s['periode_debut'])) ?> au <?= e($date($s['periode_fin'])) ?><br><?= $fini ? 'Clôturée' : 'Réponse attendue avant le ' . e($date($s['date_limite'])) ?></small></div>
            </div>
            <?php if ($s['repondu']): ?><ol><?php foreach (explode('|', $s['repondu']) as $qui): ?><li><?= e($qui) ?></li><?php endforeach; ?></ol><?php endif; ?>
            <?php if (!$fini): ?>
                <?php foreach (\App\Models\DemandeDisponibilite::enAttente($id) as $a):
                    $recent = $a['derniere_relance'] && strtotime($a['derniere_relance']) > time() - 3600 * \App\Models\DemandeDisponibilite::HEURES_ENTRE_RELANCES; ?>
                    <div class="ed-qui non">
                        <div style="flex:1">
                            <strong><?= e($a['prenom'] . ' ' . $a['nom']) ?></strong>
                            <small><?= !$a['id_utilisateur'] ? 'Aucun compte actif' : ($a['derniere_relance'] ? 'Relancé le ' . e(date('d/m à H:i', strtotime($a['derniere_relance']))) : 'En attente') ?></small>
                        </div>
                        <form method="post" action="<?= e(url("responsable/disponibilites/$id/relancer/" . (int) $a['id_pers'])) ?>" style="margin:0"><?= Csrf::field() ?>
                            <button class="ed-btn clair" <?= !$a['id_utilisateur'] || $recent ? 'disabled' : '' ?> aria-label="<?= e('Relancer ' . $a['prenom'] . ' ' . $a['nom']) ?>">Relancer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="ed-act">
                <a class="ed-btn clair" href="<?= e(url("responsable/disponibilites/$id/pdf")) ?>"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF</a>
                <?php if (!$fini): ?>
                <form method="post" action="<?= e(url("responsable/disponibilites/$id/relancer")) ?>"><?= Csrf::field() ?>
                    <input type="date" name="date_limite" class="ed-search" required min="<?= e($auj) ?>" value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" aria-label="Nouvelle date limite">
                    <button class="ed-btn">Relancer tous</button>
                </form>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
</section>

<section class="ed-pane" id="p-nouvelle" <?= $onglet === 'nouvelle' ? '' : 'hidden' ?>>
    <form method="post" action="<?= e(url('responsable/disponibilites/demande')) ?>" class="ed-new" id="form-demande">
        <?= Csrf::field() ?>
        <div class="ed-card ed-box">
            <h3>Votre demande</h3>
            <label class="ch">Objet<input name="titre" maxlength="150" required class="ed-search" placeholder="Disponibilités du semestre 2"></label>
            <div class="ed-dates">
                <label class="ch">Répondre avant le<input type="date" name="date_limite" min="<?= e($auj) ?>" required class="ed-search"></label>
                <label class="ch">Début de période<input type="date" name="periode_debut" id="deb" required class="ed-search"></label>
                <label class="ch">Fin de période<input type="date" name="periode_fin" id="fin" required class="ed-search"></label>
            </div>
            <label class="ch">Message<textarea name="message" maxlength="500" rows="4" required class="ed-search" placeholder="Merci de déclarer vos disponibilités dans votre espace enseignant."></textarea></label>
        </div>
        <div class="ed-card ed-box" style="--i:1">
            <h3>Destinataires</h3>
            <input type="search" class="ed-search" data-filtre=".ed-pers" placeholder="Rechercher un enseignant…" aria-label="Rechercher un destinataire" style="margin-top:.9rem">
            <div class="ed-act"><button type="button" class="ed-btn clair" id="tous">Tout sélectionner</button><strong id="nb" aria-live="polite">0 sélectionné</strong></div>
            <div class="ed-liste">
            <?php foreach ($enseignants as $p): $actif = (bool) $p['id_utilisateur']; ?>
                <label class="ed-pers">
                    <input type="checkbox" name="enseignants[]" value="<?= (int) $p['id_pers'] ?>" autocomplete="off" <?= $actif ? '' : 'disabled' ?>>
                    <span><b class="ed-av" aria-hidden="true"><?= e($ini($p['prenom'], $p['nom'])) ?></b>
                        <div><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong><small><?= e($actif ? $p['email'] : 'Aucun compte de connexion') ?></small></div></span>
                </label>
            <?php endforeach; ?>
            </div>
            <button type="submit" class="ed-btn" id="envoi" disabled style="width:100%"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Envoyer la demande</button>
        </div>
    </form>
</section>
</div>

<script>
(function () {
    var racine = document.querySelector('.ed'), onglets = racine.querySelectorAll('[role=tab]');
    onglets.forEach(function (b, i) {
        b.addEventListener('click', function () {
            onglets.forEach(function (o) { o.setAttribute('aria-selected', o === b); document.getElementById('p-' + o.dataset.pane).hidden = o !== b; });
            b.parentNode.style.setProperty('--p', i);
            history.replaceState(null, '', '?onglet=' + b.dataset.pane);
        });
    });
    racine.querySelectorAll('[data-filtre]').forEach(function (q) {
        q.addEventListener('input', function () {
            q.closest('section').querySelectorAll(q.dataset.filtre).forEach(function (el) {
                el.hidden = el.textContent.toLowerCase().indexOf(q.value.trim().toLowerCase()) === -1;
            });
        });
    });
    var cases = Array.prototype.slice.call(racine.querySelectorAll('.ed-pers input:not(:disabled)'));
    var tous = document.getElementById('tous');
    function maj() {
        var n = cases.filter(function (c) { return c.checked; }).length;
        document.getElementById('nb').textContent = n + ' sélectionné' + (n > 1 ? 's' : '');
        document.getElementById('envoi').disabled = n === 0;
        tous.textContent = n && n === cases.length ? 'Tout désélectionner' : 'Tout sélectionner';
    }
    tous.addEventListener('click', function () {
        var cocher = !cases.every(function (c) { return c.checked; });
        cases.forEach(function (c) { c.checked = cocher; });
        maj();
    });
    cases.forEach(function (c) { c.addEventListener('change', maj); });
    var deb = document.getElementById('deb'), fin = document.getElementById('fin');
    deb.addEventListener('change', function () { fin.min = deb.value; });
    maj();
})();
</script>
