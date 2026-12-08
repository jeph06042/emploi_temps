# Compte rendu des tests — modules 1 et 2

Environnement : PHP 8.3 (serveur intégré), MariaDB 10.11, requêtes `curl` avec cookies de session.
À rejouer sur MySQL 8 avant mise en production (le schéma n'utilise que des fonctions communes aux deux).

| # | Test | Résultat attendu | Résultat |
|---|---|---|---|
| 1 | Import de `schema.sql` puis `seed.sql` | Aucune erreur | OK |
| 2 | Page `/login` | 200 | OK |
| 3 | Accès à `/admin/dashboard` sans session | Redirection vers `/login` | OK |
| 4 | POST de connexion sans jeton CSRF | 419 | OK |
| 5 | Mauvais mot de passe | Message générique, échec journalisé | OK |
| 6 | Compte désactivé, bon mot de passe | « Votre compte est désactivé » | OK |
| 7 | Compte désactivé pendant qu'il est connecté | Déconnecté à la requête suivante | OK |
| 8 | 5 échecs consécutifs | Verrouillage 15 min, même avec le bon mot de passe | OK |
| 9 | Étudiant → `/admin/dashboard` | 403 | OK |
| 10 | Enseignant simple → `/responsable/dashboard` | 403 | OK |
| 11 | Responsable → espaces responsable et enseignant / admin | 200 / 200 / 403 | OK |
| 12 | Compte à mot de passe provisoire | Redirigé vers le changement de mot de passe | OK |
| 13 | Nouveau mot de passe trop court | Refusé avec message | OK |
| 14 | Nouveau mot de passe valide | Enregistré, accès rétabli | OK |
| 15 | Rôle RESPONSABLE ou ENSEIGNANT pour un étudiant (SQL direct) | Refusé par trigger | OK |
| 16 | Étudiant devenant aussi enseignant | Refusé par trigger | OK |
| 17 | Suppression d'un enseignant responsable | Refusée par trigger | OK |
| 18 | Séance avec `heure_fin <= heure_debut` | Refusée par `CHECK` | OK |
| 19 | Deux emplois `PUBLIE` pour la même formation/filière/semestre | Refusé (index unique) | OK |
| 20 | Étudiant rattaché à une filière hors de sa formation | Refusé (FK composite) | OK |

## Non vérifié

- Rendu visuel dans un navigateur : le bac à sable n'a pas accès aux CDN (Tailwind, Google Fonts, Font Awesome). Les liens sont présents dans le HTML ; ouvrez la page avec une connexion internet pour juger le rendu.
- Conflits de programmation et publication : modules 4 et suivants.
