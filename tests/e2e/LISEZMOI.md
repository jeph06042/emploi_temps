# Tests de bout en bout (module 3)

Scripts Python 3 (bibliothèque standard uniquement) qui pilotent l'application par HTTP, comme un navigateur
(cookies, jeton CSRF), puis vérifient aussi l'état de la base avec le client `mysql`.

Prérequis : application lancée sur http://127.0.0.1:8080, base fraîche (`schema.sql` + `seed.sql`), client `mysql`
accessible en `root` sans mot de passe (adaptez la fonction `sql()` sinon).

```bash
export PYTHONIOENCODING=utf-8
# 1. Préparer : changer le mot de passe de l'admin et créer la filière utilisée par les tests
python3 - <<'PY'
from h import *
a = Client(); a.login('admin', 'Demo@2026!')
a.post('/compte/mot-de-passe', {'actuel': 'Demo@2026!', 'nouveau': 'AdminSecure2026', 'confirmation': 'AdminSecure2026'})
a.post('/admin/filieres', [('libelle_filiere', 'Cybersécurité'), ('id_depart', '1'), ('niveaux[]', '3')])
PY
# 2. Lancer (réimportez schema.sql + seed.sql et refaites l'étape 1 entre deux scripts)
python3 test_referentiels.py
python3 test_comptes_cours_droits.py
```
