import json, urllib.request, urllib.parse, http.cookiejar
BASE = 'http://localhost:8000'
class Client:
    def __init__(self):
        self.cj = http.cookiejar.CookieJar()
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cj))
        self.req('GET', '/api/auth/me')
    def xsrf(self):
        for c in self.cj:
            if c.name == 'XSRF-TOKEN':
                return urllib.parse.unquote(c.value)
        return ''
    def req(self, method, path, body=None):
        data = json.dumps(body).encode() if body is not None else None
        r = urllib.request.Request(BASE + path, data=data, method=method)
        r.add_header('Accept', 'application/json'); r.add_header('Content-Type', 'application/json')
        r.add_header('X-XSRF-TOKEN', self.xsrf()); r.add_header('Origin', BASE); r.add_header('Referer', BASE + '/')
        try:
            with self.op.open(r, timeout=15) as resp:
                txt = resp.read().decode(); code = resp.status
        except urllib.error.HTTPError as e:
            txt = e.read().decode(); code = e.code
        try: js = json.loads(txt) if txt else None
        except Exception: js = txt[:200]
        return code, js
