import urllib.request, urllib.parse, http.cookiejar, re, html, os, shlex, subprocess

class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None

class Client:
    base = os.environ.get('EDT_URL', 'http://127.0.0.1:8080')
    def __init__(self):
        self.jar = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect)
    def _do(self, req):
        try:
            r = self.op.open(req, timeout=40); return r.status, r.read().decode('utf-8','replace'), r.headers
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode('utf-8','replace'), e.headers
    def get(self, path, follow=True):
        st, body, h = self._do(urllib.request.Request(self.base + path))
        if follow and st in (301,302,303):
            return self.get(urllib.parse.urlparse(h['Location']).path + ('?' + urllib.parse.urlparse(h['Location']).query if urllib.parse.urlparse(h['Location']).query else ''))
        return st, body
    def token(self):
        for p in ('/login', '/compte/mot-de-passe', '/admin/dashboard'):
            st, b = self.get(p)
            m = re.search(r'name="_csrf" value="([a-f0-9]+)"', b)
            if m: return m.group(1)
        raise Exception('no csrf')
    def post(self, path, data=None, csrf=True, follow=True):
        d = list((data or {}).items()) if not isinstance(data, list) else data
        if csrf: d = [('_csrf', self.token())] + d
        body = urllib.parse.urlencode(d, doseq=True).encode()
        st, b, h = self._do(urllib.request.Request(self.base + path, data=body))
        if follow and st in (301,302,303):
            return self.get(urllib.parse.urlparse(h['Location']).path)
        return st, b
    def login(self, u, p):
        return self.post('/login', {'identifiant': u, 'mot_de_passe': p})

def flash(body):
    return [html.unescape(re.sub(r'<[^>]+>','',m)).strip() for m in re.findall(r'data-flash="[a-z]+".*?<p class="flex-1">(.*?)</p>', body, re.S)]
def errs(body):
    return [html.unescape(m) for m in re.findall(r'role="alert">(.*?)</p>', body)]
def creds(body):
    return re.findall(r'<dd class="font-mono[^>]*>(.*?)</dd>', body)

ok = fail = 0
def check(name, cond, extra=''):
    global ok, fail
    if cond: ok += 1; print('  OK  ', name)
    else: fail += 1; print('  FAIL', name, extra)


def sql(q):
    """Interroge la base de test. EDT_MYSQL = commande client (défaut « mysql -uroot »), EDT_DB = nom de la base."""
    cmd = shlex.split(os.environ.get('EDT_MYSQL', 'mysql -uroot')) + ['-N', '--default-character-set=utf8mb4', os.environ.get('EDT_DB', 'emploi_temps'), '-e', q]
    return subprocess.run(cmd, capture_output=True, text=True).stdout.strip()
