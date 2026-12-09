# Module 7 (suite) — demandes de disponibilité, e-mail et WhatsApp

## Ce qui change

| Événement | Cloche (application) | E-mail | WhatsApp |
|---|---|---|---|
| Le responsable lance une demande de disponibilité | enseignants choisis | oui | oui |
| Un enseignant envoie sa réponse | responsable | oui | oui |
| Publication / modification d'un emploi du temps | étudiants concernés + enseignants intervenants | oui | oui |
| Nouvelles lignes du journal d'activité | administrateurs | oui (résumé) | non |

Les canaux de chaque événement se règlent dans `app/config/app.php` (clé `notifications.canaux`).

## Parcours complet

1. **Le responsable** (Disponibilités) lance la demande : cloche + e-mail + WhatsApp chez chaque enseignant choisi.
2. **L'enseignant** clique sur la notification (ou le lien du message) : il arrive sur **sa page existante** « Mes disponibilités » et déclare ses créneaux.
3. Dès son premier créneau enregistré, un **déclencheur SQL** (`trg_dispo_ens_ai`) marque la demande « répondue » et crée la notification du responsable : *« X a déclaré sa disponibilité »*. Aucun code de ta page enseignant n'est modifié.
4. **Le responsable** voit le badge sur la cloche, ouvre ses notifications, clique sur celle-ci (ou sur « Consulter ») : la notification est marquée lue et il arrive sur la liste des disponibilités de cet enseignant. Il reçoit aussi un e-mail et un WhatsApp (dans la minute qui suit).
5. **Publication** : cloche + e-mail + WhatsApp pour les étudiants et enseignants concernés ; un clic sur la notification mène à `etudiant/emploi` ou `enseignant/emploi`.
6. **Administrateur** : cloche + e-mail récapitulatif des nouvelles lignes du journal ; un clic mène au journal.

Les pages web écrivent seulement dans la file `envoi_notification` ; `bin/envoyer_notifications.php` (chaque minute) envoie les messages, réessaie 3 fois en cas d'échec et prépare le résumé du journal.

## Installation et dépannage

Tout est dans **`docs/GUIDE_MAIL_WHATSAPP.md`** (étapes A à D, puis tableau de dépannage). Outil de diagnostic : `php bin/tester_envoi.php etat | email adresse | whatsapp numero`.

## Limites à connaître

- **WAHA n'est pas l'API officielle** : WhatsApp peut bloquer un numéro qui envoie en masse. Numéro dédié obligatoire, cadence limitée (4 à 6 s entre deux messages). Pour 300 étudiants, compter une vingtaine de minutes d'envoi.
- **Gmail** : environ 500 messages par jour. Une publication pour 300 étudiants + intervenants en consomme déjà une grande partie.
- Les numéros sont lus dans `personne.phone` ; un numéro à 9 chiffres commençant par 6 reçoit l'indicatif 237.
- Le résumé du journal inclut aussi les actions de l'administrateur lui-même ; `journal_exclure_actions` permet d'en retirer (ex. les connexions).
- Seules les lignes du journal **postérieures à la migration** sont envoyées.
- Une seule notification par demande et par enseignant (au premier créneau enregistré après la demande).

## Vérifications à faire après installation (non exécutées de mon côté : pas de PHP dans mon environnement)

1. `resp.demo` → Disponibilités → lancer une demande vers `ens.demo` → cloche chez `ens.demo` ; clic → page « Mes disponibilités ».
2. `ens.demo` enregistre un créneau → `resp.demo` voit la notification ; clic → liste filtrée sur `ens.demo` ; le tableau de suivi affiche 1/1.
3. `php bin/envoyer_notifications.php` → messages `ENVOYE` (voir le guide si `ECHEC`).
4. Publier l'emploi de démonstration → cloche chez `etu.demo` et `ens.demo`, clic → page de l'emploi du temps.
5. Connexion `admin` puis relance du script → notification « Journal » + e-mail.
