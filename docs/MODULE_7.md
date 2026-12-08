# Module 7 — Notifications, documentation et tests finaux

**Aucune modification de la base de données** : la table `notification` du module 1 suffit. Copier l'archive par-dessus le projet.

## Fichiers

Nouveaux : `app/models/Notification.php`, `app/controllers/NotificationController.php`, `views/notifications/index.php`, `tests/e2e/{test_notifications.py,prepare_admin.py,run_all.sh}`, `docs/{GUIDE_INSTALLATION,DOCUMENTATION_TECHNIQUE,RAPPORT_TESTS,MODULE_7}.md`.

Modifiés (remplacer) : `routes/web.php`, `app/config/menu.php`, `views/layouts/app.php` (cloche), `public/assets/js/app.js` (compteur), `app/helpers/Session.php`, `app/models/Emploi.php` (notification des intervenants), `README.md`, `tests/e2e/{h.py,LISEZMOI.md,test_referentiels.py,test_comptes_cours_droits.py,test_planification.py}`.

## Fonctionnement

- **Cloche** dans la barre de navigation des quatre espaces, avec le nombre de notifications non lues, rafraîchi chaque minute tant que l'onglet est visible.
- **Historique** (`/etudiant|enseignant|responsable|admin/notifications`) : onglets Toutes / Non lues / Lues, 15 par page, mise en avant des nouvelles, « Marquer comme lue », « Tout marquer comme lu ».
- **Création** :
  - publication d'un emploi du temps : une notification **PUBLICATION** (ou **MODIFICATION** si une version précédente est remplacée) par étudiant concerné (module 4) ;
  - nouveau : une notification **INFO** à chaque **enseignant intervenant** dans l'emploi publié ;
  - pour les modules suivants : `Notification::notifier([ids utilisateurs], 'INFO', 'Titre', 'Message')`, seul point d'entrée à utiliser. Les comptes désactivés sont ignorés.

## Choix de sécurité

- Chaque lecture ou mise à jour est bornée à `Auth::id()` ; l'identifiant n'est jamais pris dans l'URL.
- Marquer la notification d'un autre utilisateur, ou une notification inexistante, renvoie la **même** réponse 404 (pas d'énumération).
- Les actions sont en POST avec jeton CSRF ; titres et messages sont échappés ; l'onglet conservé après une action est reconstruit côté serveur (aucune URL de retour n'est acceptée du client).
- L'interrogation du compteur **ne prolonge pas** la session : sans cela, un onglet ouvert l'empêcherait d'expirer. Une session expirée arrête l'interrogation.

## Limites

- Pas de lien direct de la notification vers l'emploi du temps : il viendra avec l'espace étudiant (module 6) et l'espace enseignant (module 5).
- Pas d'envoi par e-mail ou SMS : les notifications sont internes à l'application.
- Pas de purge automatique : prévoir, si besoin, `DELETE FROM notification WHERE est_lue = 1 AND date_lecture < NOW() - INTERVAL 1 YEAR` en tâche planifiée.
