# Compte rendu des tests — module 4

Environnement : PHP 8.3, MariaDB 10.11. **98 vérifications** (`tests/e2e/test_planification.py`) + **100 de non-régression** des modules 1 à 3, toutes réussies.

- Pages : éditeur, aperçu (une semaine / toutes), génération, séances, consultation (disponibilités, cours, salles, structure).
- Format de l'exemple : code, intitulé, intervenant « grade NOM Prénom », cumul « (04H/45H) » puis « (08H/45H) », salle, PAUSE, créneaux 07H30-11H30 / 12H00-16H00 ; en-tête et pied de l'aperçu.
- Conflits refusés sans rien écrire : étudiants, enseignant, salle (autre filière), indisponibilité déclarée, capacité, hors période, hors semestre, heure de fin avant début, sans intervenant, cours d'un autre semestre ou d'une autre filière, volume dépassé (16 h pour 15 h).
- Séance commune acceptée sans faux conflit et comptée une fois ; avertissement « non titulaire » ; modification d'une séance sans conflit avec elle-même.
- Verrou : requête retardée puis message clair quand un autre planificateur écrit.
- Publication refusée en présence de conflit (même introduit hors application) ; publication : statut, date, notification individuelle par étudiant **actif** de la bonne filière ; emploi publié non modifiable ; republication et suppression refusées.
- Révision : copie fidèle, aucun faux conflit avec l'original, publication → ancienne version archivée, un seul publié, notification de type MODIFICATION ; archivage ; suppression d'un brouillon avec ses séances.
- Génération : séances créées, aucun conflit, aucun double usage de salle ou d'enseignant, volumes respectés, intervenants = titulaires, cours sans titulaire signalés, relance idempotente.
- Droits : étudiant, enseignant et administrateur reçoivent 403 sur tout l'espace responsable (et réciproquement) ; anonyme redirigé ; POST sans jeton CSRF : 419 ; identifiants non numériques ou inexistants : 404 ; paramètre `semaine` piégé ignoré.
- Journal : création, séance créée/refusée/modifiée, publication, révision, archivage, génération, suppression, accès refusé.

## Non vérifié
Rendu visuel et impression papier (CDN inaccessibles depuis le bac à sable) ; MySQL 8 natif (testé sur MariaDB 10.11).
