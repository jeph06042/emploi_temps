<?php
/**
 * Pied de page commun (espaces connectés + page de connexion).
 * Les noms des développeurs sont à compléter dans $developpeurs.
 */
use App\Config\Config;

$inst = $inst ?? Config::get('app.institution');
$developpeurs = ['Les élèves-ingénieurs GLO3 - ENSPD '];   // ajouter ici les autres développeurs : ['Nom 1', 'Nom 2']
?>
<style>
.app-footer { margin-top: auto; flex-shrink: 0; width: 100%; box-sizing: border-box; text-align: center; font-size: .75rem; line-height: 1.5;
    padding: 1rem 1rem calc(1rem + env(safe-area-inset-bottom, 0px)); border-top: 1px solid rgba(100, 116, 139, .25); color: #64748b; }
.app-footer p { margin: 0; }
.app-footer strong { font-weight: 700; color: inherit; }
html[data-theme="dark"] .app-footer { color: #94a3b8; }
@media (min-width: 640px) {
    .app-footer { display: flex; justify-content: space-between; align-items: center; gap: 1rem; text-align: left; padding-left: 1.5rem; padding-right: 1.5rem; }
}
</style>
<footer class="app-foot app-footer no-print">
  <p>© <?= date('Y') ?> <?= e($inst['ecole'] ?? '') ?> — <?= e($inst['universite'] ?? '') ?></p>
  <p><?= e(Config::get('app.name')) ?> · Conçu et développé par <strong><?= e(implode(', ', $developpeurs)) ?></strong></p>
</footer>
