# Module 1 — Analyse du MCD / MLD et corrections justifiées

Le MCD et le MLD fournis ont été lus entité par entité. Aucune entité métier n'est supprimée.
Les écarts ci-dessous bloquent soit une règle du cahier des charges, soit la détection de conflits ; chacun est corrigé dans `database/schema.sql`.

| # | Constat dans le MCD/MLD | Conséquence si on ne corrige pas | Correction appliquée |
|---|---|---|---|
| 1 | `ETUDIANT` porte `ID_emploi` (FK vers `EMPLOI_TEMPS`) et n'a ni filière ni semestre | Un étudiant serait lié à **un** emploi figé ; impossible de garantir « sa formation, sa filière, son semestre » ni de suivre les nouvelles publications | `ID_emploi` retiré. Ajout de `id_filiere` et `numero_semestre`, plus une FK composite `(id_formation, id_filiere)` vers `appartenir`. L'emploi visible se déduit : formation + filière + semestre + statut `PUBLIE` |
| 2 | `EMPLOI_TEMPS` n'a ni filière, ni statut, ni date de publication | Pas de brouillon/publié/archivé ; deux filières d'une même formation se confondent | Ajout de `id_filiere`, `statut`, `date_publication`, `cree_par`. Index unique calculé : **un seul emploi `PUBLIE`** par formation + filière + semestre |
| 3 | `SEANCE` ne contient que `libelle_seance` et `ID_semestre` | Aucune date, heure, salle, cours : les chevauchements ne peuvent pas être détectés | Ajout de `id_emploi`, `id_cours`, `id_salle`, `date_seance`, `heure_debut`, `heure_fin`, `type_seance`, avec `CHECK (heure_fin > heure_debut)` |
| 4 | Association `PROGRAMMER` (cours–séance) avec `heure_fait` | Redondance : la durée est déjà donnée par les heures de la séance | Remplacée par `seance.id_cours`. `heure_fait` devient la vue `v_cours_heures_programmees` (calculée, donc toujours exacte) |
| 5 | Association ternaire `Dispenser` (enseignant, salle, cours, `Heure_eff`) | La salle est liée à l'enseignant et au cours, pas à la séance : deux séances du même cours ne peuvent pas avoir deux salles | `dispenser(id_pers, id_cours, heure_eff)` = affectation titulaire. La salle est portée par la séance ; les intervenants par `seance_enseignant` (plusieurs intervenants possibles, comme « Dr MAKA MAKA / M. NKENFANG » dans l'exemple ENSPD) |
| 6 | `COURS` sans code, formation ni semestre | « Cours hors de son semestre » non vérifiable ; l'exemple utilise des codes (EPD-GIT-3021) | Ajout de `code_cours` (unique), `id_formation`, `numero_semestre`. Ajout de `cours_filiere` (n,n) pour les cours de tronc commun (ex. Recherche opérationnelle, Réseaux LAN) |
| 7 | `SEMESTRE` sans rang | Impossible de relier un cours de « Semestre 5 » aux semestres de chaque année académique | Ajout de `numero`, unique par année |
| 8 | `DEPARTEMENT.Chef_depart` est un champ libre | Pas d'intégrité : le chef peut être une personne inexistante | FK vers `enseignant(id_pers)` |
| 9 | `DISPO_ENS` n'a qu'un champ `heure` | Une plage horaire (07H30–11H30) ne s'exprime pas ; pas d'indisponibilité | `heure_debut`, `heure_fin`, `type_dispo` (DISPONIBLE / INDISPONIBLE) |
| 10 | Héritage `XT` (exclusif **total**) : toute personne est enseignant ou étudiant | Le compte administrateur est une personne qui n'est ni l'un ni l'autre | L'**exclusion** est conservée (triggers). La **totalité** est assouplie : une personne peut n'avoir aucun profil (administrateur) |
| 11 | `UTILISATEUR`, rôles, `NOTIFICATION`, `JOURNAL_ACTION` absents | Ni authentification, ni autorisations, ni notifications | Tables `utilisateur`, `role`, `utilisateur_role`, `notification`, `journal_action` |
| 12 | `FORMATION.cycle_` (MLD) | Faute de frappe | `cycle` |

## Règle « le responsable est un enseignant »

Garantie à trois niveaux :

1. **Modèle** : un compte appartient à une personne (`utilisateur.id_pers`), jamais à un type « responsable ». RESPONSABLE est un rôle, pas une entité.
2. **Base** : le trigger `trg_utilisateur_role_bi` refuse ENSEIGNANT/RESPONSABLE sans ligne dans `enseignant`, et le trigger `trg_enseignant_bd` empêche de supprimer un enseignant qui est responsable.
3. **PHP** : `Utilisateur::rolesValides()` ne retient un rôle que si le profil existe, à chaque requête.

## Ce qui reste volontairement dans l'application (modules 4 et suivants)

Les conflits (enseignant, salle, indisponibilité, capacité, semestre, période, volume horaire) se calculent par requêtes sur `seance`, `seance_enseignant` et `dispo_ens` dans une transaction avec verrouillage (`SELECT … FOR UPDATE`). Les index nécessaires sont déjà créés.
