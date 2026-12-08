"""Prépare la base fraîche pour test_comptes_cours_droits.py : l'administrateur change son mot de passe provisoire
et la filière « Cybersécurité » (rattachée à aucune formation) est créée."""
from h import *

a = Client()
a.login('admin', 'Demo@2026!')
a.post('/compte/mot-de-passe', {'actuel': 'Demo@2026!', 'nouveau': 'AdminSecure2026', 'confirmation': 'AdminSecure2026'})
a.post('/admin/filieres', [('libelle_filiere', 'Cybersécurité'), ('id_depart', '1'), ('niveaux[]', '3')])
