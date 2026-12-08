# Rapport de tests

Environnement : PHP 8.3 (serveur intégré), MariaDB 10.11. Les suites pilotent l'application par HTTP (cookies, jetons CSRF) comme un navigateur et vérifient aussi l'état de la base. Lancement : `tests/e2e/run_all.sh` (base réinitialisée avant chaque suite).

| Suite | Vérifications | Portée |
|---|---|---|
| `test_referentiels.py` | 38 | CRUD des référentiels, validations, XSS, associations, contraintes d'intégrité |
| `test_comptes_cours_droits.py` | 62 | comptes et rôles, enseignants, étudiants, cours, séances, droits, CSRF, journal |
| `test_planification.py` | 98 | création d'emploi, conflits, séances communes, verrou, publication, révision, archivage, génération, aperçu, droits |
| `test_notifications.py` | 46 | création, lecture, marquage, cloisonnement, IDOR, XSS, CSRF, pagination, compteur JSON, expiration de session |
| **Total** | **244** | **0 échec** |

## Correspondance avec les tests demandés
| Exigence | Couvert par |
|---|---|
| Un administrateur peut créer un compte | comptes (admin crée enseignant, étudiant, second administrateur) |
| Un enseignant ne peut pas accéder à l'espace administrateur | comptes, planification (403 sur toutes les pages admin et responsable) |
| Un responsable est obligatoirement un enseignant | comptes (RESPONSABLE refusé pour un étudiant ou une personne sans profil) ; trigger SQL (module 1) |
| Un responsable peut programmer un cours | planification |
| Conflit de salle / d'enseignant détecté | planification |
| Un étudiant ne voit que son propre emploi du temps | requête SQL de `Statistique::etudiant` (formation, filière, semestre) vérifiée ; **consultation complète : module 6** |
| Un étudiant reçoit une notification après publication | planification, notifications |
| Un brouillon reste inaccessible aux étudiants | requête restreinte à `statut = 'PUBLIE'` (planification, indicateur étudiant) ; **consultation complète : module 6** |
| Un utilisateur désactivé ne peut plus se connecter | comptes (connexion refusée, déconnexion à la requête suivante) |

## Non vérifié
- Rendu visuel et impression papier (CDN inaccessibles depuis l'environnement de test).
- MySQL 8 natif ; montée en charge.
- Espaces enseignant et étudiant (modules 5 et 6) : à tester à leur livraison.
