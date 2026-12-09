import json, subprocess, time, datetime
from api import Client
REPO = str(__import__('pathlib').Path(__file__).resolve().parents[2])  # koreň repozitára
def reset():
    subprocess.run(['docker', 'compose', 'exec', '-T', 'app', 'php', 'artisan', 'migrate:fresh', '--force', '--seed'],
                   cwd=REPO, check=True, capture_output=True)
    subprocess.run(['docker', 'compose', 'exec', '-T', 'app', 'php', 'artisan', 'cache:clear'], cwd=REPO, check=True, capture_output=True)
def sql(q):
    return subprocess.run(['docker', 'compose', 'exec', '-T', 'db', 'mariadb', '-ucitatelsky', '-pcitatelsky-dev', 'citatelsky', '-N', '-e', q],
                          cwd=REPO, check=True, capture_output=True, text=True).stdout.strip()
def user(email='jana.novakova@example.com', pw='Kniha123'):
    c = Client(); code, _ = c.req('POST', '/api/auth/register', {'email': email, 'password': pw}); assert code == 201; return c
def lib(c, name):
    code, js = c.req('POST', '/api/libraries', {'name': name}); assert code == 201, js; return js['id']
B = {
 'princ': dict(title='Malý princ', author='Antoine de Saint-Exupéry', publish_year=1943, genre='detská literatúra', pages=96, isbn='9788055601134'),
 'hobit': dict(title='Hobit', author='J. R. R. Tolkien', publish_year=1937, genre='fantasy', pages=310, isbn='9780261102217'),
 'dune': dict(title='Dune', author='Frank Herbert', publish_year=1965, genre='sci-fi', pages=688),
}
def book(c, lid, key, **kw):
    code, js = c.req('POST', f'/api/libraries/{lid}/books', {**B[key], **kw}); assert code == 201, js; return D(js)
R = {}
SK = {'unread': 'neprečítaná', 'to_read': 'na zozname', 'reading': 'čítam', 'read': 'prečítaná'}
def D(x):
    return x['data'] if isinstance(x, dict) and 'data' in x else x
def tc(fn):
    reset(); t = time.time()
    try:
        notes = fn(); R[fn.__name__] = ('úspešný', notes)
    except (AssertionError, KeyError, TypeError, AttributeError) as e:
        R[fn.__name__] = ('neúspešný', str(e))
    print(fn.__name__, R[fn.__name__], f'{time.time()-t:.1f}s', flush=True)

def TC_01_1():
    c = Client(); code, js = c.req('POST', '/api/auth/register', {'email': 'jana.novakova@example.com', 'password': 'Kniha123'})
    assert code == 201, (code, js)
    c2 = Client(); code2, js2 = c2.req('POST', '/api/auth/login', {'email': 'jana.novakova@example.com', 'password': 'Kniha123'})
    assert code2 == 200, (code2, js2); code3, libs = c2.req('GET', '/api/libraries'); assert code3 == 200
    return 'registrácia 201, prihlásenie 200, zoznam knižníc dostupný'
def TC_01_2():
    c = Client(); code, js = c.req('POST', '/api/auth/register', {'email': 'peter.horvath@example.com', 'password': 'Kniha12'})
    assert code == 422, (code, js); msg = json.dumps(js, ensure_ascii=False)
    c2 = Client(); code2, _ = c2.req('POST', '/api/auth/login', {'email': 'peter.horvath@example.com', 'password': 'Kniha12'}); assert code2 in (401, 422), code2
    code3, _ = c.req('POST', '/api/auth/register', {'email': 'peter.horvath@example.com', 'password': 'Kniha123'}); assert code3 == 201
    c3 = Client(); code4, _ = c3.req('POST', '/api/auth/login', {'email': 'peter.horvath@example.com', 'password': 'Kniha123'}); assert code4 == 200
    return f'7 znakov → 422 „{js["errors"]["password"][0]}“; prihlásenie zlyhá ({code2}); 8 znakov → 201, prihlásenie 200'
def TC_03_1():
    c = user(); osob = lib(c, 'Osobné knihy'); book(c, osob, 'princ')
    st = lib(c, 'Študijné materiály'); lib(c, 'A' * 100)
    _, libs = c.req('GET', '/api/libraries'); names = [l['name'] for l in libs]
    assert 'Študijné materiály' in names and 'A' * 100 in names, names
    _, b1 = c.req('GET', f'/api/libraries/{osob}/books'); _, b2 = c.req('GET', f'/api/libraries/{st}/books')
    b1 = D(b1); b2 = D(b2)
    assert [b['title'] for b in b1] == ['Malý princ'] and b2 == [], (b1, b2)
    return 'obe knižnice uložené (100 znakov prijatých), „Osobné knihy“ = iba Malý princ, „Študijné materiály“ prázdna'
def TC_03_2():
    c = user(); lib(c, 'Osobné knihy'); msgs = []
    for n in ['', 'A' * 101, 'Osobné knihy']:
        code, js = c.req('POST', '/api/libraries', {'name': n}); assert code == 422, (n[:5], code); msgs.append(js['errors']['name'][0])
    _, libs = c.req('GET', '/api/libraries'); assert [l['name'] for l in libs] == ['Osobné knihy']
    return '422: ' + ' / '.join(f'„{m}“' for m in msgs) + '; ostala iba „Osobné knihy“'
def TC_04_1():
    c = user(); o = lib(c, 'Osobné knihy')
    book(c, o, 'dune', status='to_read'); book(c, o, 'hobit', status='to_read')
    p = book(c, o, 'princ', status='to_read'); assert p['status'] == 'to_read' and p['priority'] == 3, p
    _, rl = c.req('GET', '/api/reading-list'); rl = D(rl)
    assert [(b['priority'], b['title']) for b in rl] == [(1, 'Dune'), (2, 'Hobit'), (3, 'Malý princ')], rl
    return 'uložená so stavom „na zozname na prečítanie“; zoznam: 1 Dune, 2 Hobit, 3 Malý princ'
def TC_04_2():
    c = user('limit.test@example.com'); h = lib(c, 'Hromadný test')
    sql(f"INSERT INTO kniha (id_kniznica,id_zaner,id_stav,nazov,autor,rok_vydania,pocet_stran,precitane_strany) "
        f"SELECT {h},1,1,CONCAT('Test ',seq),'Skript',2000,100,0 FROM seq_1_to_9999")
    assert sql(f'SELECT COUNT(*) FROM kniha WHERE id_kniznica={h}') == '9999'
    p = book(c, h, 'princ', isbn=None); assert p['status'] == 'unread'
    assert sql(f'SELECT COUNT(*) FROM kniha WHERE id_kniznica={h}') == '10000'
    code, js = c.req('POST', f'/api/libraries/{h}/books', {**B['hobit']}); assert code == 422, code
    assert sql(f'SELECT COUNT(*) FROM kniha WHERE id_kniznica={h}') == '10000'
    return f'kniha č. 10 000 uložená (neprečítaná); ďalšia → 422 „{js["message"]}“; počet ostal 10 000'
def TC_05_1():
    c = user(); o = lib(c, 'Osobné knihy'); b = book(c, o, 'hobit')
    assert (b['title'], b['author'], b['status'], b['percent'], b['isbn']) == ('Hobit', 'J. R. R. Tolkien', 'unread', 0, '9780261102217'), b
    return 'Hobit uložený s ISBN, stav neprečítaná, 0 %'
def TC_05_2():
    c = user(); o = lib(c, 'Osobné knihy'); d = {k: v for k, v in B['dune'].items() if k != 'pages'}
    code, js = c.req('POST', f'/api/libraries/{o}/books', d); assert code == 422 and 'pages' in js['errors'], js
    _, bs = c.req('GET', f'/api/libraries/{o}/books'); assert (D(bs)) == []
    b = book(c, o, 'dune'); assert b['pages'] == 688 and b['isbn'] is None and b['genre'] == 'sci-fi' and b['status'] == 'unread'
    return f'bez strán → 422 „{js["errors"]["pages"][0]}“, kniha neuložená; s 688 stranami uložená bez ISBN'
def reading40(c):
    o = lib(c, 'Osobné knihy'); b = book(c, o, 'princ'); code, b2 = c.req('POST', f'/api/books/{b["id"]}/pages', {'pages_read': 40})
    b2 = D(b2); assert b2['status'] == 'reading' and b2['percent'] == 41, b2; return b['id']
def TC_08_1():
    c = user(); i = reading40(c); code, b = c.req('PUT', f'/api/books/{i}', {'genre': 'beletria', 'pages': 104}); b = D(b)
    assert code == 200 and (b['genre'], b['pages'], b['status'], b['pages_read'], b['percent']) == ('beletria', 104, 'reading', 40, 38), b
    return 'žáner beletria, 104 strán, čítam, 40 strán, 38 %'
def TC_08_2():
    c = user(); i = reading40(c); code, js = c.req('PUT', f'/api/books/{i}', {'pages': 39}); assert code == 422, code
    msg = js['errors']['pages'][0]; assert '40' in msg, msg
    _, b = c.req('GET', f'/api/books/{i}'); b = D(b); assert b['pages'] == 96
    code, b = c.req('PUT', f'/api/books/{i}', {'pages': 40}); b = D(b)
    today = datetime.date.today().isoformat()
    assert (b['pages'], b['pages_read'], b['status'], b['percent'], b['completed_at']) == (40, 40, 'read', 100, today), b
    return f'39 → 422 „{msg}“, ostalo 96; 40 prijaté → prečítaná, 40/40 strán, 100 %, dátum dokončenia {today}'
def TC_09_1():
    c = user(); o = lib(c, 'Osobné knihy'); s = lib(c, 'Študijné materiály')
    book(c, o, 'dune', status='to_read'); book(c, s, 'hobit', status='to_read'); p = book(c, o, 'princ')
    code, b = c.req('POST', f'/api/books/{p["id"]}/status', {'status': 'to_read'}); b = D(b); assert b['priority'] == 3, b
    _, rl = c.req('GET', '/api/reading-list'); rl = D(rl)
    assert [(x['priority'], x['title'], x['library']) for x in rl] == [(1, 'Dune', 'Osobné knihy'), (2, 'Hobit', 'Študijné materiály'), (3, 'Malý princ', 'Osobné knihy')], rl
    code, _ = c.req('POST', f'/api/books/{p["id"]}/priority', {'priority': 1}); assert code == 200, code
    _, rl = c.req('GET', '/api/reading-list'); rl = D(rl)
    assert [(x['priority'], x['title']) for x in rl] == [(1, 'Malý princ'), (2, 'Dune'), (3, 'Hobit')], rl
    return 'zaradená s prioritou 3 (zoznam cez 2 knižnice), po presune 1 Malý princ, 2 Dune, 3 Hobit; poradie trvalé'
def TC_09_2():
    c = user('eva.kralova@example.com'); o = lib(c, 'Osobné knihy'); d = book(c, o, 'dune'); book(c, o, 'hobit')
    _, rl = c.req('GET', '/api/reading-list'); assert (D(rl)) == [], rl
    c.req('POST', f'/api/books/{d["id"]}/status', {'status': 'to_read'})
    _, rl = c.req('GET', '/api/reading-list'); rl = D(rl); assert [(x['priority'], x['title']) for x in rl] == [(1, 'Dune')]
    return 'prázdny zoznam (UI zobrazí správu), po zmene stavu Dune: 1 Dune'
def TC_10_1():
    c = user(); o = lib(c, 'Osobné knihy'); i = book(c, o, 'princ')['id']; out = []
    for n, st, pc in [(1, 'reading', 1), (95, 'reading', 98), (96, 'read', 100)]:
        _, b = c.req('POST', f'/api/books/{i}/pages', {'pages_read': n}); b = D(b)
        assert (b['status'], b['percent']) == (st, pc), (n, b); out.append(f'{n} → {SK[st]} {pc} %')
    today = datetime.date.today().isoformat(); assert b['completed_at'] == today, b
    _, b = c.req('POST', f'/api/books/{i}/status', {'status': 'unread'}); b = D(b)
    assert (b['pages_read'], b['completed_at'], b['percent']) == (0, None, 0), b
    return '; '.join(out) + f', dátum dokončenia {today}; späť na neprečítaná → 0 strán, bez dátumu, 0 %'
def TC_10_2():
    c = user(); i = reading40(c); msgs = []
    for v in [97, -1, 40.5]:
        code, js = c.req('POST', f'/api/books/{i}/pages', {'pages_read': v}); assert code == 422, (v, code); msgs.append(js['errors']['pages_read'][0])
    _, b = c.req('GET', f'/api/books/{i}'); b = D(b); assert (b['pages_read'], b['status'], b['percent']) == (40, 'reading', 41)
    return '422: ' + ' / '.join(f'„{m}“' for m in msgs) + '; ostalo 40 strán, čítam, 41 %'
def TC_11_1():
    c = user(); o = lib(c, 'Osobné knihy'); i = book(c, o, 'dune', status='reading')['id']; today = datetime.date.today().isoformat()
    for dt in ['2026-12-31', today]:
        code, b = c.req('PUT', f'/api/books/{i}', {'target_date': dt}); b = D(b); assert code == 200 and b['target_date'] == dt, b
    code, b = c.req('PUT', f'/api/books/{i}', {'target_date': None}); b = D(b); assert b['target_date'] is None, b
    return f'2026-12-31 a {today} (dnes) prijaté, zrušenie → bez cieľového dátumu'
def TC_11_2():
    c = user(); o = lib(c, 'Osobné knihy'); i = book(c, o, 'dune', status='reading')['id']
    y = (datetime.date.today() - datetime.timedelta(days=1)).isoformat(); t = (datetime.date.today() + datetime.timedelta(days=1)).isoformat()
    code, js = c.req('PUT', f'/api/books/{i}', {'target_date': y}); assert code == 422, code; m = js['errors']['target_date'][0]
    _, b = c.req('GET', f'/api/books/{i}'); assert D(b)['target_date'] is None
    code, b = c.req('PUT', f'/api/books/{i}', {'target_date': t}); assert D(b)['target_date'] == t
    return f'{y} → 422 „{m}“, neuložené; {t} prijatý'
if __name__ == '__main__':
    for f in [TC_01_1, TC_01_2, TC_03_1, TC_03_2, TC_04_1, TC_04_2, TC_05_1, TC_05_2, TC_08_1, TC_08_2, TC_09_1, TC_09_2, TC_10_1, TC_10_2, TC_11_1, TC_11_2]:
        tc(f)
    json.dump({'datum': datetime.datetime.now().isoformat(timespec='minutes'), 'vysledky': R}, open('vysledky.json', 'w'), ensure_ascii=False, indent=1)
