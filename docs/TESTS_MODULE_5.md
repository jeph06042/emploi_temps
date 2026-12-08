# Vérifications du module 5

Contrôles à effectuer sur une base issue des modules 1 à 4 :

- [ ] Un enseignant voit uniquement les séances publiées auxquelles il est affecté.
- [ ] Un emploi en brouillon ou archivé n'apparaît pas dans son planning.
- [ ] Les filtres de dates acceptent une période valide et rejettent une période incohérente.
- [ ] « Mes cours » ne retourne que les cours dont l'enseignant est titulaire.
- [ ] Une plage de disponibilité valide est enregistrée.
- [ ] Une heure de fin antérieure ou égale à l'heure de début est refusée.
- [ ] Une plage chevauchant une autre plage du même jour est refusée.
- [ ] Un enseignant ne peut supprimer que ses propres plages.
- [ ] Un signalement peut être lié à une séance publiée à laquelle l'enseignant est affecté.
- [ ] Le rattachement à une séance étrangère ou non publiée est refusé.
- [ ] Un enseignant ne peut lire que ses propres signalements.
- [ ] Les POST sans jeton CSRF sont refusés.
- [ ] Un étudiant et un compte non authentifié ne peuvent accéder aux routes de l'espace enseignant.
- [ ] Les accès et mutations autorisés sont journalisés.

Le module fournit le parcours fonctionnel et ses contrôles côté serveur. L'exécution de ces scénarios doit être réalisée dans l'environnement MySQL/MariaDB de déploiement.
