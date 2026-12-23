<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Vérification</title><?php require __DIR__ . '/style.php'; ?></head><body><header><h1>Vérification de document</h1></header><main><section>
<?php if (!$v || !$v['authentique']): ?><h2>Document non reconnu</h2>
<?php else: ?><h2>Signature authentique</h2>
<?php $em = \App\Models\Emploi::trouver((int) $v['id_emploi']); $l0 = json_decode($v['contenu'], true)[0] ?? null; ?>
<?php if ($em && $l0): ?><p><strong><?= e($em['libelle_filiere']) ?>, <?= e($em['libelle_semestre']) ?></strong>, du <?= e(date_courte($l0['date_debut'])) ?> au <?= e(date_courte($l0['date_fin'])) ?>.</p><?php endif; ?>
<p>Comparez le tableau ci-dessous avec votre document : ils doivent être identiques.</p>
<p>Signé le <?= e(date('d/m/Y à H:i', strtotime($v['signe_le']))) ?>. <?= $v['statut_emploi'] === 'PUBLIE' ? 'Version en vigueur.' : 'Attention : cette version n’est plus en vigueur.' ?></p>
<div class="table"><table><tr><th>Date</th><th>Horaire</th><th>Cours</th><th>Salle</th><th>Enseignants</th></tr>
<?php foreach (json_decode($v['contenu'], true) as $l): ?><tr><td><?= e($l['date_seance']) ?></td><td><?= e(substr($l['heure_debut'],0,5) . '-' . substr($l['heure_fin'],0,5)) ?></td><td><?= e($l['code_cours'] . ' ' . $l['libelle_cours']) ?></td><td><?= e($l['libelle_salle']) ?></td><td><?= e((string) $l['enseignants']) ?></td></tr><?php endforeach; ?>
</table></div><?php endif; ?></section></main></body></html>
