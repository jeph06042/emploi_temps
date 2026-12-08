# Module 4 — Espace responsable pédagogique

**Aucune modification de la base de données** : le schéma du module 1 contenait déjà tout le nécessaire. Il suffit de copier les fichiers de cette archive par-dessus le projet (les fichiers modifiés remplacent les anciens).

## Fichiers

Nouveaux : `app/controllers/{EmploiTempsController,SeancePlanningController,ConsultationController}.php`, `app/models/{Emploi,Planning,Conflits,Generateur,Consultation}.php`, `app/helpers/{Grille,Duree,RegleMetierException}.php`, `views/responsable/{emploi,apercu}.php`, `views/responsable/partials/grille.php`, `tests/e2e/test_planification.py`.

Modifiés (remplacer) : `routes/web.php` (+ routes responsable), `app/config/menu.php` (menu responsable), `app/config/Database.php` (+ `avecVerrou`), `public/assets/js/app.js` (+ impression, pré-remplissage des heures), `views/responsable/dashboard.php` (accès rapides), `tests/e2e/h.py` (délai plus long).
Les vues génériques `views/admin/list.php` et `views/admin/form.php` du module 3 sont réutilisées telles quelles.

## Parcours du responsable

1. **Emplois du temps → Nouvel emploi du temps** : année + semestre, formation, filière, période (dans le semestre). Créé en **brouillon**, invisible des étudiants.
2. **Programmer une séance** (ou le « + » d'un jour de la grille) : cours (limités à la formation, au semestre et à la filière), date, heures (créneau type), salle, type, intervenant(s). **Chaque enregistrement est contrôlé côté serveur** ; en cas de conflit bloquant, rien n'est écrit et chaque conflit est expliqué.
3. **Génération automatique** : place les cours restants sans jamais créer de conflit ; le résultat reste modifiable séance par séance.
4. **Aperçu / impression** : mise en page de l'exemple ENSPD (en-tête bilingue, grille lundi–samedi, pause, « (04H/45H) » cumulé, pied « Nombre d'EC… », « Le Directeur »), une semaine ou toutes.
5. **Publier** : revalidation complète, statut PUBLIÉ, date de publication, notification individuelle à chaque étudiant concerné (compte actif).
6. **Modifier un emploi publié** : « Réviser » crée un brouillon copié ; à sa publication, l'ancienne version est archivée et les étudiants reçoivent une notification de **modification**.
7. **Archiver** un emploi publié ; **supprimer** un brouillon.

## Conflits détectés

| Règle | Niveau |
|---|---|
| Enseignant affecté à deux séances simultanées (chevauchements partiels inclus) | bloquant |
| Salle utilisée par deux séances au même moment | bloquant |
| Enseignant programmé pendant une indisponibilité déclarée | bloquant |
| Capacité de la salle inférieure à l'effectif prévu | bloquant |
| Cours hors de son semestre / séance hors du semestre | bloquant |
| Séance hors de la période de l'emploi du temps | bloquant |
| Volume horaire du cours dépassé | bloquant |
| Étudiants de l'emploi du temps avec deux séances en même temps (règle ajoutée) | bloquant |
| Séance sans intervenant, cours non rattaché à la filière | bloquant |
| Enseignant sans disponibilité déclarée sur ce créneau ; intervenant non titulaire | avertissement |

Conventions retenues (à valider avec votre établissement) :
- **Séance commune** : deux filières qui ont le même cours, aux mêmes date, heures et salle (tronc commun, comme « Recherche opérationnelle » dans votre exemple) ne sont **pas** un conflit et comptent **une seule fois** dans le volume horaire.
- **Effectif prévu** = étudiants inscrits (formation, semestre) dans les filières concernées par le cours.
- Les séances des autres emplois du temps (brouillons compris) **réservent** salles et enseignants ; les autres versions de la même cible (révisions) sont ignorées.

## Fiabilité

- « Vérifier puis écrire » s'exécute sous un **verrou applicatif** (`GET_LOCK`) : deux planificateurs ne peuvent pas valider en même temps des séances qui se chevauchent.
- Publication, révision et génération sont **transactionnelles** (tout ou rien).
- L'index unique du module 1 garantit **un seul emploi publié** par formation, filière et semestre.

## Limites actuelles

- La consultation par les étudiants (grille personnelle, historique de notifications) relève du module 6 ; la publication crée déjà leurs notifications.
- La génération est un algorithme glouton : elle ne garantit pas un placement optimal et signale ce qu'elle n'a pas pu placer (cours sans titulaire, volume restant). Elle ne déplace jamais de séances existantes.
- Les notifications ne sont créées que pour les étudiants **ayant un compte actif**.
