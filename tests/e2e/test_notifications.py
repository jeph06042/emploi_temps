from h import *
import h, os, time, json, re, shutil, urllib.request

def badge(body):
    m = re.search(r'id="notif-badge"[^>]*class="([^"]*)"[^>]*>([^<]*)<', body)
    return (m.group(2).strip(), 'hidden' in m.group(1).split()) if m else None
def items(body): return body.count('<li class="flex items-start gap-4')
def compteur(c):
    st, b, hd = c._do(urllib.request.Request(c.base + '/notifications/compteur'))
    try: return st, json.loads(b), hd.get('Content-Type','')
    except Exception: return st, None, hd.get('Content-Type','')

r = Client(); r.login('resp.demo', 'Demo@2026!')
et = Client(); et.login('etu.demo', 'Demo@2026!')
en = Client(); en.login('ens.demo', 'Demo@2026!')
adm = Client(); adm.login('admin', 'Demo@2026!'); adm.post('/compte/mot-de-passe', {'actuel':'Demo@2026!','nouveau':'AdminSecure2026','confirmation':'AdminSecure2026'})

print('-- état initial')
st, b = et.get('/etudiant/notifications'); check('page notifications étudiant', st == 200 and 'Bienvenue' in b, st)
check('cloche : 1 non lue', badge(b) == ('1', False), badge(b))
st, b = et.get('/etudiant/dashboard'); check('cloche présente sur les autres pages', badge(b) == ('1', False), badge(b))

print('-- publication → notifications')
st, b = r.post('/responsable/emplois/1/publier'); check('publication de l\'emploi GL', 'publié' in ' '.join(flash(b)), flash(b))
check('étudiant actif concerné : notification PUBLICATION', sql("SELECT COUNT(*) FROM notification WHERE id_emploi=1 AND id_utilisateur=4 AND type_notif='PUBLICATION'") == '1')
check('étudiant au compte désactivé : rien', sql("SELECT COUNT(*) FROM notification WHERE id_utilisateur=5") == '0')
check('étudiant d\'une autre filière : rien', sql("SELECT COUNT(*) FROM notification WHERE id_emploi=1 AND id_utilisateur=6") == '0')
check('enseignant intervenant (compte actif) : notification INFO', sql("SELECT COUNT(*) FROM notification WHERE id_emploi=1 AND id_utilisateur=3 AND type_notif='INFO'") == '1')
check('enseignant non intervenant : rien', sql("SELECT COUNT(*) FROM notification WHERE id_emploi=1 AND id_utilisateur=2") == '0')
check('intervenant sans compte : aucune erreur, aucune notification orpheline', sql("SELECT COUNT(*) FROM notification WHERE id_emploi=1") == '2')

print('-- lecture et marquage')
st, b = et.get('/etudiant/notifications')
check('2 non lues, la nouvelle est mise en avant', badge(b) == ('2', False) and 'Nouveau' in b and 'Emploi du temps publié' in b, badge(b))
st, b = et.get('/etudiant/notifications?etat=non_lues'); check('onglet « non lues »', items(b) == 2, items(b))
st, b = et.get('/etudiant/notifications?etat=lues'); check('onglet « lues » vide : message adapté', items(b) == 0 and 'Aucune notification' in b)
st, b = et.get('/etudiant/notifications?etat=pirate&type=x'); check('filtres invalides ignorés', st == 200 and items(b) == 2)
nid = sql("SELECT id_notification FROM notification WHERE id_utilisateur=4 AND type_notif='PUBLICATION'")
st, b = et.post(f'/etudiant/notifications/{nid}/lue', {'etat': ''}); check('marquer comme lue', badge(b) == ('1', False) and sql(f"SELECT est_lue AND date_lecture IS NOT NULL FROM notification WHERE id_notification={nid}") == '1', badge(b))
st, b = et.post(f'/etudiant/notifications/{nid}/lue'); check('   idempotent (déjà lue)', st == 200 and badge(b) == ('1', False))
st, b = et.get('/etudiant/notifications?etat=lues'); check('   elle apparaît dans « lues » avec sa date de lecture', items(b) == 1 and 'lue le' in b)
tid = sql("SELECT id_notification FROM notification WHERE id_utilisateur=3 AND type_notif='INFO'")
st, b = et.post(f'/etudiant/notifications/{tid}/lue'); check('notification d\'un autre utilisateur : 404, rien modifié', st == 404 and sql(f"SELECT est_lue FROM notification WHERE id_notification={tid}") == '0', st)
st, b = et.post('/etudiant/notifications/999999/lue'); check('notification inexistante : même réponse 404', st == 404)
st, b = et.post('/etudiant/notifications/toutes-lues'); check('tout marquer comme lu', 'marquée' in ' '.join(flash(b)) and badge(b)[1] is True and sql("SELECT COUNT(*) FROM notification WHERE id_utilisateur=4 AND est_lue=0") == '0', (flash(b), badge(b)))
check('   les notifications des autres utilisateurs ne sont pas touchées', sql(f"SELECT est_lue FROM notification WHERE id_notification={tid}") == '0')
st, b = et.post('/etudiant/notifications/toutes-lues'); check('   rien à marquer : message adapté', 'Aucune notification non lue' in ' '.join(flash(b)))

print('-- espaces et cloisonnement')
st, b = en.get('/enseignant/notifications')
check('enseignant : voit SES notifications uniquement', st == 200 and 'Nouvel emploi du temps publié' in b and 'Génie Logiciel' in b and 'Bienvenue' not in b, st)
check('étudiant : 403 sur l\'espace enseignant', et.get('/enseignant/notifications')[0] == 403)
check('enseignant simple : 403 sur l\'espace étudiant et responsable', en.get('/etudiant/notifications')[0] == 403 and en.get('/responsable/notifications')[0] == 403)
check('responsable : accède aux espaces responsable et enseignant', r.get('/responsable/notifications')[0] == 200 and r.get('/enseignant/notifications')[0] == 200)
check('administrateur : espace admin', adm.get('/admin/notifications')[0] == 200)
check('anonyme : redirigé vers la connexion', 'Connexion' in Client().get('/etudiant/notifications')[1])
check('cloche : le lien suit l\'espace courant', 'href="' in en.get('/enseignant/dashboard')[1] and '/enseignant/notifications' in en.get('/enseignant/dashboard')[1])

print('-- sécurité')
st, _ = et.post('/etudiant/notifications/toutes-lues', csrf=False); check('POST sans jeton CSRF : 419 (tout marquer)', st == 419)
st, _ = et.post(f'/etudiant/notifications/{tid}/lue', csrf=False); check('POST sans jeton CSRF : 419 (marquer une)', st == 419)
sql("INSERT INTO notification (id_utilisateur,type_notif,titre,message) VALUES (4,'INFO','<img src=x onerror=alert(1)>','<script>alert(2)</script>')")
st, b = et.get('/etudiant/notifications'); check('XSS : titre et message échappés', '<img src=x' not in b and '<script>alert(2)' not in b and '&lt;img' in b)
st, b = et.get('/etudiant/notifications/abc/lue'); check('GET sur une action d\'écriture : refusé (405/404)', st in (404, 405))

print('-- compteur JSON')
st, j, ct = compteur(et); check('compteur : JSON et valeur exacte', st == 200 and 'json' in ct and j == {'non_lues': 1}, (st, j, ct))
st, j, ct = compteur(Client()); check('compteur sans session : aucune donnée', j is None)

print('-- pagination')
sql("INSERT INTO notification (id_utilisateur,type_notif,titre,message) " + " UNION ALL ".join(["SELECT 4,'INFO','Lot','Message de masse'"] * 40).replace("SELECT 4","SELECT 4",1))
st, b = et.get('/etudiant/notifications'); check('15 notifications par page', items(b) == 15 and 'aria-label="Pagination"' in b, items(b))
st, b = et.get('/etudiant/notifications?page=3'); check('page 3 accessible', st == 200 and items(b) >= 1 and 'aria-current="page"' in b, items(b))
st, b = et.get('/etudiant/notifications?page=999'); check('page hors limites : vide sans erreur', st == 200 and items(b) == 0)
st, b = et.get('/etudiant/notifications?page=abc'); check('page invalide : retombe sur la page 1', st == 200 and items(b) == 15)
st, b = et.post(f'/etudiant/notifications/toutes-lues', {'etat': 'non_lues', 'page': '2'}); check('action : retour sur l\'onglet demandé', st == 200)

print('-- révision : notification de modification')
r.post('/responsable/emplois/1/reviser'); R = sql("SELECT MAX(id_emploi) FROM emploi_temps")
st, b = r.post(f'/responsable/emplois/{R}/publier'); check('publication de la révision', 'publié' in ' '.join(flash(b)), flash(b))
check('étudiant : notification de type MODIFICATION', sql(f"SELECT COUNT(*) FROM notification WHERE id_emploi={R} AND id_utilisateur=4 AND type_notif='MODIFICATION'") == '1')
check('enseignant : « mis à jour »', sql(f"SELECT COUNT(*) FROM notification WHERE id_emploi={R} AND id_utilisateur=3 AND message LIKE '%mis à jour%'") == '1')

print('-- la cloche ne maintient pas la session ouverte')
loc = os.environ.get('EDT_LOCAL_PHP')
if not loc:
    print('  (ignoré : définir EDT_LOCAL_PHP=chemin de app/config/local.php pour exécuter ce contrôle)')
else:
    orig = open(loc).read() if os.path.exists(loc) else None
    shutil.copy(loc, loc + '.orig') if orig is not None else None
    base_inc = "require __DIR__ . '/local.php.orig'" if orig is not None else "[]"
    open(loc, 'w').write(f"<?php\nreturn array_replace_recursive({base_inc}, ['app' => ['session' => ['idle_timeout' => 5]]]);\n")
    try:
        a = Client(); a.login('etu.demo', 'Demo@2026!'); time.sleep(3)
        st, j, _ = compteur(a); check('à 3 s : compteur valide', j is not None, (st, j))
        time.sleep(3)
        st, j, _ = compteur(a); check('à 6 s : la session a expiré malgré l\'interrogation à 3 s', j is None, (st, j))
        c = Client(); c.login('etu.demo', 'Demo@2026!'); time.sleep(3); c.get('/etudiant/dashboard'); time.sleep(3)
        st, j, _ = compteur(c); check('témoin : une vraie navigation à 3 s prolonge bien la session', j is not None, (st, j))
    finally:
        if orig is not None:
            os.replace(loc + '.orig', loc)
            open(loc, 'w').write(orig)
        else:
            os.remove(loc)
print(f'\nRESULTAT {h.ok} OK / {h.fail} KO')
