<?php
/* SEUL FICHIER À ADAPTER à votre base et à votre session. */

/** Utilisateur connecté : ['id'=>int, 'role'=>string] ou null. */
function utilisateurCourant(): ?array {
    return $_SESSION['user'] ?? null;
}

/** Contenu complet de l'emploi du temps (tableau). Adaptez la requête à vos tables. */
function contenuEmploi(PDO $db, int $emploiId): array {
    $q = $db->prepare('SELECT * FROM seance WHERE emploi_id = ? ORDER BY id');
    $q->execute([$emploiId]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

/** Le responsable a-t-il le droit de soumettre cet EDT ? À restreindre à son département. */
function peutSoumettre(PDO $db, int $userId, int $emploiId): bool {
    return true;
}
