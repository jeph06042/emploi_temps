# Compte rendu des tests — module 3

Environnement : PHP 8.3 (serveur intégré), MariaDB 10.11. 100 vérifications automatisées (`tests/e2e/`), toutes réussies.

## Référentiels (38)
Accès à toutes les pages ; création, doublon, champ obligatoire, suppression ; échappement HTML d'un libellé piégé ;
filière avec niveaux (synchronisation différentielle) ; formation : retrait d'une filière utilisée par des étudiants refusé **sans rien modifier** ;
année : format, ordre des dates, une seule courante ; semestre hors année ou rang en double refusé ; créneau et salle invalides refusés ;
département utilisé non supprimable ; 404 sur route ou identifiant inconnu.

## Comptes, enseignants, étudiants, cours (62)
- Enseignant avec compte et rôle Responsable : identifiants affichés une fois, mot de passe haché, changement imposé à la première connexion.
- Retrait du rôle Responsable : effet immédiat (403 à la requête suivante) sans reconnexion.
- Étudiant : filière hors formation et semestre hors parcours refusés ; login déduit de l'e-mail.
- Rôle Responsable refusé pour un étudiant et pour une personne sans profil ; identifiant en double ou mal formé refusé.
- Désactivation : l'utilisateur ne peut plus se connecter et est déconnecté ; impossible de se désactiver soi-même ou de retirer son rôle admin.
- Réinitialisation du mot de passe, second administrateur, cours (filières, titulaires, code unique, semestre, suppression refusée si programmé).
- Séances : suppression autorisée pour un brouillon, refusée pour un emploi publié.
- Droits : étudiant et enseignant reçoivent 403 sur toutes les pages et actions admin ; anonyme redirigé ; POST sans jeton CSRF ou avec un jeton faux : 419.
- Journal : actions tracées, filtres, aucun mot de passe enregistré.

## Non vérifié
Rendu visuel (CDN inaccessibles depuis le bac à sable) ; comportement sur MySQL 8 natif (testé sur MariaDB 10.11).
