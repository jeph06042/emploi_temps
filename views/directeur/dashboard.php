<?php
/** Contenu seul : l'en-tête, le menu, les notifications et les messages viennent du layout. */
/** @var array $demandes  @var bool $configure  @var ?string $secret  @var string $vue */
use App\Helpers\Auth;
use App\Helpers\Csrf;

$nb    = count($demandes);
$champ = 'mt-1 block';
$label = 'block text-sm';
?>
<section class="relative mb-6 overflow-hidden rounded-2xl bg-navy-800 p-5 text-white shadow-xl sm:p-8">
  <div class="pointer-events-none absolute -right-16 -top-20 h-56 w-56 rounded-full bg-gold-300 opacity-20 blur-3xl" aria-hidden="true"></div>
  <p class="text-sm font-semibold text-gold-300">Bonjour <?= e(Auth::user()['nom'] ?? '') ?></p>
  <h2 class="mt-1 text-xl font-bold sm:text-2xl">Validation des emplois du temps</h2>
  <p class="mt-3 text-sm">
    <?= $nb ? $nb . ' emploi' . ($nb > 1 ? 's' : '') . ' du temps en attente de votre signature.' : 'Aucune signature en attente.' ?>
  </p>
</section>

<style>
  .dir-grille table { width: 100%; min-width: 40rem; border-collapse: collapse; font-size: .98rem; text-align: center; }
  .dir-grille th, .dir-grille td { border: 1px solid #cbd5e1; padding: .4rem; }
</style>

<?php if ($vue === 'accueil'): ?>
<style>
  .dir-trait { stroke-dasharray: 600; stroke-dashoffset: 600; animation: dirSigne 4s ease-in-out infinite; }
  .dir-actif { animation: dirPouls 2s ease-out infinite; }
  @keyframes dirSigne { 60%, 90% { stroke-dashoffset: 0; } 100% { stroke-dashoffset: 0; opacity: 0; } }
  @keyframes dirPouls { 0% { box-shadow: 0 0 0 0 rgba(250, 204, 21, .7); } 100% { box-shadow: 0 0 0 14px rgba(250, 204, 21, 0); } }
  @media (prefers-reduced-motion: reduce) { .dir-trait { animation: none; stroke-dashoffset: 0; } .dir-actif { animation: none; } }
</style>
<?php
$etape = !$configure ? 1 : ($nb ? 2 : 3);
$etapes = [
    1 => ['fa-signature', 'Préparer ma signature', 'Une seule fois : signature, cachet et phrase secrète.'],
    2 => ['fa-magnifying-glass', 'Vérifier et signer', $nb ? $nb . ' emploi(s) du temps vous attend(ent).' : 'Les demandes du responsable arrivent ici.'],
    3 => ['fa-paper-plane', 'Publication', 'Dès la signature, l\'emploi du temps est publié.'],
];
?>
<section class="ui-card">
  <div class="ui-head">
    <span class="ui-badge gold"><i class="fa-solid fa-route" aria-hidden="true"></i></span>
    <h2 class="ui-title">Votre parcours de validation</h2>
  </div>
  <ol class="grid gap-4 md:grid-cols-3">
  <?php foreach ($etapes as $n => [$icone, $titre, $texte]): ?>
    <li class="rounded-2xl border p-5 text-center <?= $n === $etape ? 'border-gold-300' : 'border-slate-300' ?>" <?= $n === $etape ? 'aria-current="step"' : '' ?>>
      <span class="ui-badge <?= $n === $etape ? 'gold dir-actif' : '' ?>" style="display:inline-grid;place-items:center;width:3rem;height:3rem;border-radius:50%">
        <i class="fa-solid <?= $n < $etape && $n === 1 ? 'fa-check' : $icone ?>" aria-hidden="true"></i>
      </span>
      <h3 class="mt-3 text-sm font-bold"><?= e($titre) ?></h3>
      <p class="mt-1 text-sm"><?= e($texte) ?></p>
    </li>
  <?php endforeach; ?>
  </ol>
  <svg viewBox="0 0 320 70" class="mx-auto mt-6 block w-full" style="max-width:22rem" aria-hidden="true">
    <path class="dir-trait" d="M10 50 C30 5 55 5 48 40 S70 62 92 30 S105 55 125 42 C150 5 165 10 155 45 C175 60 190 20 205 40 S235 50 250 32 S285 45 310 25" fill="none" stroke="#c9971c" stroke-width="3" stroke-linecap="round"/>
  </svg>
  <?php if ($etape < 3): ?>
  <div class="mt-4 text-center">
    <a class="ui-btn" href="<?= e(url('directeur/signatures')) ?>"><?= $etape === 1 ? 'Préparer ma signature' : 'Voir les emplois à signer' ?></a>
  </div>
  <?php endif; ?>
</section>
<?php else: ?>

<?php if ($secret): ?>
<div class="mb-6 rounded-2xl border border-gold-300 bg-white p-5 text-slate-800 shadow" role="status">
  <p class="font-bold">Scannez ce code avec Aegis (affiché une seule fois)</p>
  <p class="text-sm">Dans Aegis, appuyez sur +, choisissez « Scanner un code QR » et visez cet écran.</p>
  <div id="qr-totp" style="display:inline-block;background:#fff;padding:16px" data-uri="<?= e('otpauth://totp/ENSPD:Directeur?secret=' . $secret . '&issuer=ENSPD&algorithm=SHA1&digits=6&period=30') ?>"></div>
  <p class="text-sm">Si le scan ne marche pas, recopiez cette clé :</p>
  <p class="break-all font-bold"><?= e($secret) ?></p>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
  var el = document.getElementById('qr-totp');
  if (window.QRCode) { new QRCode(el, { text: el.dataset.uri, width: 200, height: 200 }); }
})();
</script>
<?php endif; ?>

<?php if (!$configure): ?>
<section class="ui-card open ui-formwrap mb-6">
  <div class="ui-head">
    <span class="ui-badge gold"><i class="fa-solid fa-signature" aria-hidden="true"></i></span>
    <h2 class="ui-title">Configurer ma signature</h2>
  </div>
  <form class="grid gap-4 sm:grid-cols-2" method="post" action="<?= e(url('directeur/configurer')) ?>" enctype="multipart/form-data">
    <?= Csrf::field() ?>
    <label class="<?= $label ?>">Signature (PNG)<input class="<?= $champ ?>" type="file" name="signature" accept="image/png" required></label>
    <label class="<?= $label ?>">Cachet (PNG)<input class="<?= $champ ?>" type="file" name="cachet" accept="image/png" required></label>
    <label class="<?= $label ?> sm:col-span-2">Phrase secrète (12 caractères minimum)<input class="<?= $champ ?>" type="password" name="phrase" minlength="12" autocomplete="new-password" required></label>
    <div class="sm:col-span-2"><button class="ui-btn"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>Enregistrer</button></div>
  </form>
</section>
<?php endif; ?>

<div id="demandes" class="space-y-6">
<?php if (!$demandes): ?>
  <div class="rounded-2xl border-2 border-dashed border-slate-300 p-8 text-center text-sm">
    <i class="fa-solid fa-circle-check mb-2 text-2xl" aria-hidden="true"></i>
    <p>Aucun emploi du temps à signer. Les prochaines demandes apparaîtront ici.</p>
  </div>
<?php endif; ?>

<?php foreach ($demandes as $d): $e = $d['e']; $grille = $d['grille']; ?>
  <section class="ui-card open ui-formwrap">
    <div class="ui-head">
      <span class="ui-badge gold"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i></span>
      <div>
        <h3 class="ui-title"><?= e($e['libelle_filiere']) ?>, <?= e($e['libelle_semestre']) ?></h3>
        <p class="text-sm">Du <?= e(date_courte($e['date_debut'])) ?> au <?= e(date_courte($e['date_fin'])) ?>. Envoyé le <?= e(date('d/m/Y à H:i', strtotime($d['soumis_le']))) ?>.</p>
      </div>
    </div>

    <div class="dir-grille mb-4 overflow-x-auto"><?php $ajoutUrl = null; $editable = false; require VIEW_PATH . '/responsable/partials/grille.php'; ?></div>

    <div class="grid gap-6 border-t border-slate-200 pt-5 lg:grid-cols-2">
      <form class="space-y-4" method="post" action="<?= e(url('directeur/demandes/' . $d['id'] . '/signer')) ?>">
        <?= Csrf::field() ?>
        <label class="<?= $label ?>">Phrase secrète<input class="<?= $champ ?>" type="password" name="phrase" required></label>
        <label class="<?= $label ?>">Code à 6 chiffres<input class="<?= $champ ?>" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required></label>
        <button class="ui-btn w-full justify-center sm:w-auto"><i class="fa-solid fa-signature" aria-hidden="true"></i>Signer et publier</button>
      </form>
      <form class="space-y-4" method="post" action="<?= e(url('directeur/demandes/' . $d['id'] . '/rejeter')) ?>">
        <?= Csrf::field() ?>
        <label class="<?= $label ?>">Motif du rejet<textarea class="<?= $champ ?>" name="motif" rows="3" maxlength="500" required></textarea></label>
        <button class="ui-btn ghost w-full justify-center sm:w-auto"><i class="fa-solid fa-xmark" aria-hidden="true"></i>Rejeter</button>
      </form>
    </div>
  </section>
<?php endforeach; ?>
</div>
<?php endif; ?>
