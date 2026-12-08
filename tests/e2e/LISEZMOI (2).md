# Tests de bout en bout

Scripts Python 3 (bibliothèque standard uniquement) qui pilotent l'application par HTTP, comme un navigateur (cookies, jeton CSRF),
puis vérifient aussi l'état de la base avec le client `mysql`.

```bash
tests/e2e/run_all.sh
```

**Attention : la base est écrasée** (`schema.sql` et `seed.sql` sont réimportés avant chaque suite). À utiliser sur une base de test.

Prérequis : application lancée (défaut http://127.0.0.1:8080) avec un utilisateur MySQL applicatif configuré dans `app/config/local.php`,
client `mysql` utilisable en root sans mot de passe.

| Variable | Rôle | Défaut |
|---|---|---|
| `EDT_URL` | adresse de l'application | `http://127.0.0.1:8080` |
| `EDT_MYSQL` | commande client MySQL | `mysql -uroot` |
| `EDT_DB` | nom de la base | `emploi_temps` |
| `EDT_LOCAL_PHP` | chemin de `app/config/local.php` ; active le test « la cloche ne prolonge pas la session » (le fichier est modifié puis restauré) | non défini : test ignoré |

Suites : `test_referentiels.py`, `test_comptes_cours_droits.py` (précédée de `prepare_admin.py`), `test_planification.py`, `test_notifications.py`.
Une suite seule : réimporter la base, puis `python3 test_xxx.py`.
