<?php /** @var array $rows  (vue des demandes de disponibilité, affichée côté enseignant) */ ?>
<section class="ui-hero" data-reveal>
  <p class="ui-hero-kicker">Enseignant</p>
  <h2>Demandes de disponibilité</h2>
  <p class="ui-hero-text">Le responsable pédagogique vous demande de déclarer vos créneaux. Ouvrez une demande pour répondre.</p>
</section>

<section class="ui-card flush" data-reveal>
  <?php if (!$rows): ?>
    <div class="ui-void"><span class="ic"><i class="fa-regular fa-envelope-open" aria-hidden="true"></i></span><strong>Aucune demande</strong>Aucune demande reçue pour le moment.</div>
  <?php else: ?>
    <div class="ui-scroll">
      <table class="ui-table">
        <thead><tr><th>Objet</th><th>Période</th><th>Limite</th><th>État</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="main" data-label="Objet"><?= e($r['titre']) ?></td>
              <td data-label="Période"><?= e(date('d/m/Y', strtotime($r['periode_debut']))) ?> – <?= e(date('d/m/Y', strtotime($r['periode_fin']))) ?></td>
              <td data-label="Limite"><?= e(date('d/m/Y', strtotime($r['date_limite']))) ?></td>
              <td data-label="État">
                <?php if ($r['date_reponse']): ?><span class="ui-pill ok">Répondu</span><?php else: ?><span class="ui-pill wait">À traiter</span><?php endif; ?>
              </td>
              <td class="actions">
                <a href="<?= e(url('enseignant/demandes/' . (int) $r['id_demande'])) ?>" class="ui-icobtn"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>Ouvrir</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
