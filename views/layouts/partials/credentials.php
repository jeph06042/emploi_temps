<?php
// Identifiants provisoires : affichés une seule fois puis supprimés de la session.
$creds = $_SESSION['_credentials'] ?? [];
unset($_SESSION['_credentials']);
foreach ($creds as $c): ?>
  <section class="ui-card" style="border-color:#f5e08f;background:linear-gradient(135deg,#fffbeb,#fff)" aria-label="Identifiants provisoires">
    <div class="ui-head">
      <span class="ui-badge gold"><i class="fa-solid fa-key" aria-hidden="true"></i></span>
      <div>
        <h2 class="ui-title">Identifiants provisoires de <?= e($c['nom']) ?></h2>
        <p class="ui-sub">Transmettez-les de façon sécurisée. Ils ne seront plus affichés ; la personne devra choisir un nouveau mot de passe à sa première connexion.</p>
      </div>
    </div>
    <dl class="ui-grid two" style="margin:0">
      <?php foreach ([['Identifiant', $c['login']], ['Mot de passe provisoire', $c['mdp']]] as [$lib, $val]): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.7rem .9rem;border:1px solid #f5e08f;border-radius:.9rem;background:#fff">
          <div style="min-width:0">
            <dt class="ui-hint" style="margin:0"><?= e($lib) ?></dt>
            <dd style="margin:.1rem 0 0;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1rem;font-weight:800;color:#0f1f4d;overflow-wrap:anywhere"><?= e($val) ?></dd>
          </div>
          <button type="button" data-copy="<?= e($val) ?>" class="ui-btn ghost sm" aria-label="Copier <?= e(strtolower($lib)) ?>"><i class="fa-regular fa-copy" aria-hidden="true"></i>Copier</button>
        </div>
      <?php endforeach; ?>
    </dl>
  </section>
<?php endforeach; ?>
