#!/usr/bin/env python3
"""Обход сайта залогиненным пользователем: переходит по ссылкам и отправляет формы
(варианты значений: "test"/1, "", 0, -1), собирает Fatal error (HTTP 5xx) и Warning/Deprecated/Notice
из лога PHP с группировкой по файлу и строке.

Запуск: make crawl            (фикстурная БД, игрок t_mid, потом ОБЯЗАТЕЛЬНО make reset)
        python3 docker/crawl.py [--user ID] [--limit N] [--admin] [--any-db]

Безопасность: по умолчанию пропускаются админские страницы и ссылки/формы с del/delete/clean/ban/out,
игрок — не админ (id 3 = t_mid из tests/fixtures/users.sql). Обход меняет БД, поэтому без --any-db
скрипт работает только если web подключён к kolhoz_test. Админский обход — только с --admin."""
import argparse, collections, datetime, os, re, subprocess, sys, time
import urllib.error, urllib.parse, urllib.request
from html.parser import HTMLParser
from php_errors import read_log, grouped_warnings, LIMITATION

CWD = os.getcwd()  # запускать из корня проекта
BASE = 'http://localhost:' + os.environ.get('WEB_PORT', '8088')
TEST_DB = 'kolhoz_test'
DEFAULT_USER = '3'  # t_mid
ADMIN_USER = '1'

ap = argparse.ArgumentParser(description=__doc__.split('\n')[0])
ap.add_argument('--user', default=DEFAULT_USER, help='id игрока (по умолчанию 3 = t_mid)')
ap.add_argument('--limit', type=int, default=3000, help='лимит запросов')
ap.add_argument('--admin', action='store_true', help='обход под админом (id 1), без пропуска admin*-страниц')
ap.add_argument('--any-db', action='store_true', help='не требовать, чтобы web работал на kolhoz_test')
args = ap.parse_args()
uid = ADMIN_USER if args.admin else args.user
LIMIT = args.limit
sid = 'crawl%s' % uid

# Токены URL/полей формы, которые нельзя трогать. Сравниваются по началу токена,
# кроме "out" (слишком много слов начинается с out) — оно только целиком.
SKIP_PREFIX = ('del', 'clean', 'ban', 'exit', 'logout', 'quit', 'mail_al', 'deluser')
SKIP_ADMIN_PREFIX = ('admin',)  # admin, adminka, admin_mod, admin.*


def skipped(text):
    for word in re.split(r'[?&=/.\-\s]+', text.lower()):
        # целиком (mail_al, admin_mod) и по частям через "_" (pet_del, clean_all)
        for tok in (word, *word.split('_')):
            if not tok:
                continue
            if tok == 'out' or tok.startswith(SKIP_PREFIX):
                return True
            if not args.admin and tok.startswith(SKIP_ADMIN_PREFIX):
                return True
    return False


def compose(*a, **kw):
    return subprocess.run(['docker', 'compose', *a], cwd=CWD, capture_output=True, text=True, **kw)


def web_db():
    return compose('exec', '-T', 'web', 'printenv', 'DB_NAME').stdout.strip()


def seed():
    subprocess.run(['docker', 'compose', 'exec', '-T', 'web', 'sh', '-c',
                    f'printf "id_user|i:{uid};" > /tmp/sess_{sid}; chown www-data /tmp/sess_{sid}'],
                   cwd=CWD, capture_output=True)


class P(HTMLParser):
    def __init__(s):
        super().__init__(); s.links = []; s.forms = []; s.cur = None

    def handle_starttag(s, t, a):
        a = dict(a)
        if t == 'a' and a.get('href'): s.links.append(a['href'])
        if t == 'form':
            s.cur = {'action': a.get('action', ''), 'method': a.get('method', 'get').lower(), 'fields': []}
            s.forms.append(s.cur)
        if s.cur is not None:
            if t == 'input': s.cur['fields'].append(('input', a.get('name'), a.get('type', 'text'), a.get('value', '')))
            if t == 'textarea': s.cur['fields'].append(('input', a.get('name'), 'textarea', ''))
            if t == 'select': s.cur['sel'] = a.get('name'); s.cur['fields'].append(('select', a.get('name'), 'select', ''))
            if t == 'option' and s.cur['fields'] and s.cur['fields'][-1][0] == 'select':
                f = s.cur['fields'][-1]
                if not f[3]: s.cur['fields'][-1] = (f[0], f[1], f[2], a.get('value', ''))

    def handle_endtag(s, t):
        if t == 'form': s.cur = None


def req(url, data=None):
    r = urllib.request.Request(url, data=data)
    r.add_header('Cookie', 'SessionMid=' + sid)
    try:
        with urllib.request.urlopen(r, timeout=30) as resp: return resp.status, resp.read().decode('utf8', 'replace')
    except urllib.error.HTTPError as e: return e.code, ''
    except Exception as e: return 0, str(e)


def lastfatal():
    o = read_log()
    m = [l for l in o.splitlines() if 'Fatal error:' in l or 'Parse error:' in l]
    return re.sub(r'.*(?:PHP )?(Fatal|Parse) error: *', '', m[-1])[:260].replace('\\n', ' ') if m else '?'


def values(f, variant):
    d = []
    for kind, name, typ, val in f['fields']:
        if not name: continue
        if typ in ('submit', 'button', 'image', 'hidden'): d.append((name, val)); continue
        if typ in ('checkbox', 'radio'): d.append((name, val or 'on')); continue
        if typ == 'file': continue
        if kind == 'select': d.append((name, val)); continue
        d.append((name, {'a': '1' if 'num' in name or typ == 'number' else 'test', 'b': '', 'c': '0', 'd': '-1'}[variant]))
    return d


def form_skipped(act, f):
    if skipped(act): return True
    return any(skipped((x[1] or '') + ' ' + (x[3] or '') if x[2] in ('submit', 'button', 'image') else (x[1] or ''))
               for x in f['fields'])


def php_warnings(since):
    """Предупреждения из отдельного лога web только за время обхода."""
    return grouped_warnings(read_log(), datetime.datetime.fromisoformat(since))


# --- проверки перед запуском ---
if args.admin:
    print('ВНИМАНИЕ: --admin — обход под админом (id 1): админские страницы доступны, данные в БД будут меняться.')
    print('После прогона обязательно make reset. Продолжение через 5 секунд (Ctrl+C — отмена).')
    time.sleep(5)
db = web_db()
if not db:
    sys.exit('Контейнер web не запущен (make up).')
if db != TEST_DB and not args.any_db:
    sys.exit(f'web работает на БД "{db}", а не на {TEST_DB}. Запускайте через make crawl '
             f'или добавьте --any-db (изменит данные в БД, потом make reset).')

since = datetime.datetime.now(datetime.timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')
seed()
seen = set(); queue = collections.deque(['/']); formseen = set(); errs = {}; n = 0; t0 = time.time()


def shape(u):
    p = urllib.parse.urlsplit(u); q = urllib.parse.parse_qsl(p.query, keep_blank_values=True)
    return p.path + '?' + '&'.join(sorted(k + '=' + re.sub(r'\d+', '#', v) for k, v in q))


def norm(u): return re.sub(r'#.*', '', u)


while queue and n < LIMIT:
    u = queue.popleft()
    sh = shape(u)
    if sh in seen: continue
    seen.add(sh)
    st, body = req(BASE + u); n += 1
    if st == 0: print('ERR', u, body); continue
    if 'Добро пожаловать в хитовую' in body and n > 1: seed()
    if st >= 500:
        e = lastfatal(); errs.setdefault(e, []).append('GET ' + u)
    p = P()
    try: p.feed(body)
    except Exception: pass
    for h in p.links:
        h = norm(h)
        if not h or h.startswith(('http', 'mailto', 'javascript', '#')) or skipped(h): continue
        full = urllib.parse.urljoin('http://x' + u, h)[len('http://x'):]
        if shape(full) not in seen: queue.append(full)
    for f in p.forms:
        act = urllib.parse.urljoin('http://x' + u, f['action'] or u)[len('http://x'):]
        if form_skipped(act, f): continue
        key = (act.split('&')[0] if f['method'] == 'get' else act, f['method'], tuple(sorted(x[1] or '' for x in f['fields'])))
        if key in formseen: continue
        formseen.add(key)
        for var in 'abcd':
            vals = values(f, var); qs = urllib.parse.urlencode(vals)
            if f['method'] == 'post': st2, b2 = req(BASE + act, qs.encode())
            else: st2, b2 = req(BASE + act + ('&' if '?' in act else '?') + qs)
            n += 1
            if st2 >= 500: errs.setdefault(lastfatal(), []).append(f"{f['method'].upper()} {act} [{var}] {qs[:80]}")
            if 'Добро пожаловать в хитовую' in b2: seed()

print('requests', n, 'time', int(time.time() - t0), 'queue left', len(queue), 'user', uid, 'db', db)
for e, us in errs.items(): print('\nFatal:', e, '\n   ', us[:3], len(us))
warns = php_warnings(since)
if warns:
    print('\nПредупреждения PHP (уровень, файл:строка — сообщение, число):')
    for (lvl, f, ln, msg), c in sorted(warns.items(), key=lambda x: (-x[1], x[0])):
        print(f'  {lvl:10} {f}:{ln} — {msg} ×{c}')
else:
    print('\nПредупреждений за время обхода в логе нет.')
print(LIMITATION)
print('\nГотово. Обход менял БД: выполните make reset.')
