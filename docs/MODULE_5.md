# Module 5 — Espace enseignant

Le module 5 complète les modules 1 à 4 sans modifier les fichiers métier des modules précédents, à l'exception du tableau de bord enseignant, du menu et du routeur.

## Fonctionnalités

1. **Mon emploi du temps** : consultation des seules séances auxquelles l'enseignant connecté est affecté et appartenant à un emploi du temps publié. Filtrage par période, affichage chronologique et impression.
2. **Mes cours** : liste des cours dont l'enseignant est titulaire dans l'association `dispenser`.
3. **Mes disponibilités** : déclaration de plages `DISPONIBLE` ou `INDISPONIBLE`, par jour et par plage horaire ; suppression de ses propres plages. Les plages qui se chevauchent sont refusées.
4. **Signaler un conflit** : enregistrement d'un signalement facultativement rattaché à une séance publiée de l'enseignant ; historique personnel des signalements.

## Sécurité et règles

- Routes protégées par les rôles `ENSEIGNANT` et `RESPONSABLE` ; l'accès du responsable à l'espace enseignant est cohérent avec le modèle de rôles.
- Toutes les consultations et mutations sont filtrées par `Auth::persId()` côté serveur.
- Un enseignant ne peut ni consulter les séances d'un autre enseignant, ni supprimer les disponibilités d'un autre profil, ni rattacher un signalement à une séance qui ne lui est pas affectée.
- Les emplois en brouillon ou archivés ne sont pas exposés dans le planning personnel.
- Les formulaires POST utilisent le jeton CSRF global ; les opérations importantes sont inscrites au journal.

## Installation

1. Copier les fichiers de cette archive à la racine du projet existant en conservant l'arborescence.
2. Exécuter une seule fois `database/module_5.sql` sur la base existante pour créer la table des signalements.
3. Se connecter avec un compte ayant le rôle `ENSEIGNANT` (ou `RESPONSABLE`) et un profil enseignant.

Aucune réinitialisation de la base et aucune réexécution des scripts `schema.sql` ou `seed.sql` ne sont nécessaires.
