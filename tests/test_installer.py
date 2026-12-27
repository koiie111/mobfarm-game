"""Проверка браузерной установки на одноразовых MySQL и Apache из готового архива."""
import http.cookiejar
import json
import os
from pathlib import Path
import re
import secrets
import ssl
import subprocess
import tarfile
import time
import unittest
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, HTTPSHandler


ROOT = Path(__file__).resolve().parents[1]
BUNDLE = os.environ.get('MOBFARM_INSTALLER')
IMAGE = os.environ.get('MOBFARM_HTTP_TEST_IMAGE')


def docker(*args, env=None):
    return subprocess.run(['docker', *args], env=env, text=True, capture_output=True,
                          timeout=90, check=True).stdout.strip()


@unittest.skipUnless(BUNDLE and IMAGE, 'Нужны MOBFARM_INSTALLER и MOBFARM_HTTP_TEST_IMAGE')
class InstallationTest(unittest.TestCase):
    def setUp(self):
        uid = secrets.token_hex(6)
        self.network = 'mf-install-' + uid
        self.db = self.network + '-mysql'
        self.web = self.network + '-apache'
        self.password = secrets.token_urlsafe(21)
        self.secret = secrets.token_urlsafe(23) + '$'
        self.form = dict(host=self.db, database='kolhoz_test', username='owner', secret=self.secret,
                         nick='OwnerTest', email='owner@example.test', password=self.password, repeat=self.password)
        docker('network', 'create', self.network)
        self.addCleanup(docker, 'network', 'rm', self.network)
        docker('run', '-d', '--rm', '--name', self.db, '--network', self.network, '--tmpfs', '/var/lib/mysql',
               '-e', 'MYSQL_ROOT_PASSWORD', '-e', 'MYSQL_DATABASE=kolhoz_test', '-e', 'MYSQL_USER=owner',
               '-e', 'MYSQL_PASSWORD', 'mysql:8.0',
               env=dict(os.environ, MYSQL_PASSWORD=self.secret, MYSQL_ROOT_PASSWORD=secrets.token_urlsafe()))
        self.addCleanup(docker, 'rm', '-f', self.db)
        docker('run', '-d', '--rm', '--name', self.web, '--network', self.network, '--tmpfs', '/var/www/html',
               '-p', '127.0.0.1::443', '-v', str(Path(BUNDLE).resolve()) + ':/bundle.tar.gz:ro',
               '--entrypoint', 'sh', IMAGE, '-ec', '''
            cd /var/www/html
            tar -xzf /bundle.tar.gz --strip-components=1
            chown -R www-data:www-data inc installer images session.txt
            mkdir -p /var/log/php
            chown www-data:www-data /var/log/php
            openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj /CN=localhost -out /tmp/cert -keyout /tmp/key 2>/dev/null
            a2enmod ssl
            printf '%s\\n' '<VirtualHost *:443>' 'SSLEngine on' 'SSLCertificateFile /tmp/cert' \
              'SSLCertificateKeyFile /tmp/key' 'DocumentRoot /var/www/html/public' '</VirtualHost>' \
              > /etc/apache2/sites-enabled/install.conf
            exec apache2-foreground
        ''')
        self.addCleanup(docker, 'rm', '-f', self.web)
        self.url = 'https://' + docker('port', self.web, '443/tcp')
        self.form['url'] = self.url
        # Одноразовый локальный сертификат, без внешнего трафика.
        self.client = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()),
                                   HTTPSHandler(context=ssl._create_unverified_context()))
        for _ in range(70):
            try:
                if self.sql('SELECT 1') == '1':
                    break
            except subprocess.CalledProcessError:
                time.sleep(1)
        else:
            self.fail('Тестовый MySQL не запустился')

    def sql(self, query):
        return docker('exec', self.db, 'sh', '-ec',
                      'MYSQL_PWD="$MYSQL_PASSWORD" mysql --default-character-set=utf8mb4 -h127.0.0.1 -uowner -N -B kolhoz_test -e "$1"', 'sh', query)

    def visit(self, path, data=None):
        body = urlencode(data).encode() if data is not None else None
        try:
            response = self.client.open(self.url + '/' + path, body, timeout=60)
        except HTTPError as exc:
            response = exc
        with response:
            result = response.read().decode()
            for value in (self.secret, self.password):
                self.assertFalse(value in result)
            return response.status, result

    def test_browser_installation(self):
        with tarfile.open(BUNDLE) as tar:
            paths = set(tar.getnames())
            self.assertFalse(any('/tests/' in p or '/vendor/' in p or 'config.local.php' in p for p in paths))
            base = tar.extractfile('mobfarm/installer/base.sql').read()
            self.assertNotRegex(base, rb'(?i)INSERT INTO .?kolhoz_user|t_admin|t_novice')
        code, page = self.visit('install.php')
        self.assertEqual(code, 200)
        self.assertTrue('id="wizard"' in page)
        self.form['t'] = re.search('name="t" value="([a-f0-9]+)"', page)[1]
        key = re.search('id="key">([a-f0-9]+)<', page)[1]
        self.assertEqual(self.visit('install.php', self.form)[0], 422)
        docker('exec', self.web, 'sh', '-ec', 'echo "$1" > installer/key.txt', 'sh', key)
        for field in [dict(t=''), dict(repeat='different'), dict(url='http://invalid.test'), dict(secret='wrong')]:
            self.assertEqual(self.visit('install.php', dict(self.form, **field))[0], 422)
        self.assertEqual(self.sql('SHOW TABLES'), '')
        self.sql('CREATE TABLE guard (id INT PRIMARY KEY)')
        self.assertEqual(self.visit('install.php', self.form)[0], 422)
        self.assertEqual(self.sql('SHOW TABLES'), 'guard')
        self.sql('DROP TABLE guard')
        versions = sorted(p.name for p in (ROOT / 'migrations').glob('[0-9]*.*') if p.suffix in ('.sql', '.php'))
        previous = 0
        for _ in range(len(versions)):
            code, body = self.visit('install.php', self.form)
            self.assertEqual(code, 200, body[:160])
            result = json.loads(body)
            self.assertGreater(result['done'], previous)
            self.assertEqual(result['total'], len(versions))
            previous = result['done']
            if previous == len(versions):
                break
            self.assertEqual(self.sql('SELECT COUNT(*) FROM kolhoz_user'), '0')
            if previous == 6:
                self.assertEqual(self.visit('install.php')[0], 200)
                # Чужая метка не даёт прав продолжить даже в базе с журналом версий.
                docker('exec', self.web, 'mv', 'installer/state.json', 'installer/saved')
                self.assertEqual(self.visit('install.php', self.form)[0], 422)
                docker('exec', self.web, 'mv', 'installer/saved', 'installer/state.json')
                self.assertEqual(self.sql('SELECT COUNT(*) FROM schema_migrations'), str(previous+1))
        self.assertEqual(self.sql('SELECT version FROM schema_migrations ORDER BY version').splitlines(), versions)
        self.assertEqual(self.sql('SELECT id,nick,status,dostup FROM kolhoz_user'), '1\tOwnerTest\t3\t1')
        self.assertEqual(self.visit('install.php')[0], 404)
        self.assertEqual(self.visit('install.php', self.form)[0], 404)
        self.assertEqual(self.visit('installer/base.sql')[0], 404)
        docker('exec', self.web, 'sh', '-ec',
               'test -f installer/installed && test ! -f installer/key.txt && test -f inc/config.local.php')
        # Проверяем работу сайта уже после удаления файлов одноразового мастера.
        docker('exec', self.web, 'rm', '-r', 'installer', 'public/install.php', 'public/install.js')
        page = self.visit('?auth')[1]
        token = re.search('name="t" value="([a-f0-9]+)"', page)[1]
        self.assertTrue('Грядки' in self.visit('?ok', dict(nick='OwnerTest', password=self.password, t=token))[1])
        self.assertTrue('teh_on' in self.visit('?admin')[1])
        self.sql("INSERT INTO kolhoz_action_claim SELECT UNHEX(SHA2(CONCAT(a.id,'-',b.id),256)),1,'test',1 "
                 "FROM kolhoz_plant a CROSS JOIN kolhoz_plant b LIMIT 2201")
        self.sql("INSERT INTO kolhoz_action_claim VALUES(UNHEX(SHA2('keep',256)),1,'test',UNIX_TIMESTAMP()+600)")
        for deleted in (2201, 0):
            report = docker('exec','-u','www-data', self.web,'php','_cron/action_retention.php')
            self.assertIn(f'deleted={deleted} remaining=0',report)
        self.assertEqual(self.sql("SELECT COUNT(*) FROM kolhoz_action_claim WHERE scope='test'"),'1')
        tables = ','.join(self.sql('SHOW TABLES').splitlines())
        before = self.sql('CHECKSUM TABLE '+tables+' EXTENDED')
        docker('exec', self.web, 'touch', 'public/.maintenance')
        for path in ['?reG','?ok','?pass','?myfarm&new_ground','?admin']:
            for client in (self.client,build_opener(HTTPSHandler(context=ssl._create_unverified_context()))):
                with self.assertRaises(HTTPError) as caught:
                    client.open(self.url+'/'+path, b'nick=Visitor', timeout=10)
                self.assertEqual(caught.exception.code,503)
                self.assertEqual(caught.exception.headers.get('Retry-After'),'60')
                self.assertEqual(caught.exception.headers.get('X-Mobfarm-Maintenance'),'1')
                caught.exception.close()
        self.assertTrue(self.sql('CHECKSUM TABLE '+tables+' EXTENDED') == before)
        docker('exec', self.web, 'rm', 'public/.maintenance')
        self.assertEqual(self.sql('SELECT COUNT(*) FROM kolhoz_user'), '1')

        # Новый посетитель после установки получает обычного персонажа.
        self.client = build_opener(HTTPCookieProcessor(http.cookiejar.CookieJar()),
                                   HTTPSHandler(context=ssl._create_unverified_context()))
        page = self.visit('?reG')[1]
        token = re.search('name="t" value="([a-f0-9]+)"', page)[1]
        password = secrets.token_urlsafe(16)
        status, page = self.visit('?reG', dict(nick='Фермер', email='player@example.test', pol='1',
                                               password=password, password2=password, t=token))
        self.assertEqual(status, 200)
        self.assertTrue('Грядки' in page)
        self.assertEqual(self.sql('SELECT status FROM kolhoz_user ORDER BY id').splitlines(), ['3', '0'])

    def root_sql(self, sql):
        return subprocess.run(['docker','exec','-i',self.db,'sh','-ec',
            'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -NB --default-character-set=utf8mb4'],
            input=sql, text=True, capture_output=True, timeout=90, check=True).stdout.strip()

    def test_browser_upgrade(self):
        # У пользователя мастера только SELECT на старую схему.
        self.root_sql('CREATE DATABASE legacy; GRANT SELECT ON legacy.* TO owner@\'%\'; USE legacy;\n'
                      + (ROOT / 'tests/fixtures/seed.sql').read_text() + """
          ALTER TABLE kolhoz_user AUTO_INCREMENT=87;
          UPDATE kolhoz_user SET nick='Фермер',money='123456789012345.123456' WHERE id=2;
          INSERT INTO kolhoz_warehouse(id_user,id_plant,count,arena) VALUES(2,5,100,0);
        """)
        before = self.sql('CHECKSUM TABLE legacy.kolhoz_user, legacy.kolhoz_ground, legacy.kolhoz_warehouse EXTENDED')
        path = 'install.php?upgrade'
        code, page = self.visit(path)
        self.assertEqual(code, 200)
        self.assertTrue('name="source"' in page and 'name="nick"' not in page)
        key = re.search('id="key">([a-f0-9]+)<', page)[1]
        docker('exec', self.web, 'sh', '-ec', 'echo "$1" > installer/key.txt', 'sh', key)
        form = dict(self.form, source='legacy', stopped='yes', backup='yes', uploads='yes',
                    t=re.search('name="t" value="([a-f0-9]+)"', page)[1])
        for bad in [dict(backup=''),dict(stopped=''),dict(uploads=''),dict(source='kolhoz_test'),dict(encoding='wrong')]:
            self.assertEqual(self.visit(path, dict(form, **bad))[0],422)
        self.assertEqual(self.sql('SHOW TABLES'),'')
        self.sql('CREATE TABLE guard(id INT)')
        self.assertEqual(self.visit(path, form)[0],422)
        self.assertEqual(self.sql('SHOW TABLES'),'guard')
        self.sql('DROP TABLE guard')
        previous = 0
        changed = False
        rejected = False
        for step in range(60):
            status, body = self.visit(path, form)
            if status == 422 and changed and not rejected:
                self.assertIn('Старая база изменилась', body)
                docker('exec',self.web,'test','!','-e','inc/config.local.php')
                self.root_sql("UPDATE legacy.kolhoz_user SET nick='Фермер' WHERE id=2;")
                rejected = True
                continue
            self.assertEqual(status, 200, (step, body[:160]))
            result = json.loads(body)
            self.assertGreater(result['done'], previous)
            previous = result['done']
            if step == 0:
                self.assertEqual(self.visit('install.php',form)[0],422)
            if not changed and result['message'].startswith('Обновления базы'):
                # Моделируем случайную запись на старом сайте до переключения.
                self.root_sql("UPDATE legacy.kolhoz_user SET nick='Другой' WHERE id=2;")
                changed = True
            if previous == result['total']:
                break
        self.assertTrue(rejected)
        self.assertEqual(previous, result['total'])
        self.assertEqual(self.visit(path)[0],404)
        self.assertEqual(self.sql('SELECT COUNT(*) FROM schema_migrations'),str(len(list((ROOT/'migrations').glob('[0-9]*.*')))))
        self.assertEqual(self.sql('SELECT COUNT(*) FROM kolhoz_user'),'4')
        self.assertEqual(self.sql('SELECT nick,money FROM kolhoz_user WHERE id=2'),'Фермер\t123456789012345.123456')
        self.assertEqual(self.sql('SELECT count FROM kolhoz_warehouse WHERE id_user=2'),'100')
        self.assertEqual(self.sql('SELECT COUNT(*) FROM kolhoz_ground WHERE id_user=2'),'2')
        self.assertEqual(self.sql('SELECT COUNT(*) FROM kolhoz_collective_user'),'2')
        self.assertEqual(self.sql('CHECKSUM TABLE legacy.kolhoz_user, legacy.kolhoz_ground, legacy.kolhoz_warehouse EXTENDED'),before)
        self.root_sql("REVOKE SELECT ON legacy.* FROM owner@'%';")
        token = re.search('name="t" value="([a-f0-9]+)"', self.visit('?auth')[1])[1]
        self.assertTrue('Грядки' in self.visit('?ok',dict(nick='Фермер',password='test',t=token))[1])

        # Следующий выпуск ставится рядом, с отдельной конфигурацией и прежним журналом.
        self.root_sql(f"CREATE DATABASE next_game; CREATE USER next_owner@'%' IDENTIFIED BY '{self.secret}';"
                      "GRANT ALL ON next_game.* TO next_owner@'%'; GRANT SELECT ON kolhoz_test.* TO next_owner@'%';"
                      "GRANT SELECT ON next_game.* TO owner@'%';")
        docker('exec',self.web,'sh','-ec',
               'mv inc/config.local.php /tmp/previous.php; mv installer/installed /tmp/previous-state')
        page = self.visit(path)[1]
        key = re.search('id="key">([a-f0-9]+)<', page)[1]
        docker('exec', self.web, 'sh', '-ec', 'echo "$1" > installer/key.txt', 'sh', key)
        form.update(username='next_owner',database='next_game',source='kolhoz_test',t=re.search('name="t" value="([a-f0-9]+)"',page)[1])
        for step in range(60):
            status, body = self.visit(path, form)
            self.assertEqual(status, 200, (step,body[:160]))
            result=json.loads(body)
            if result['done']==result['total']:
                break
        self.assertEqual(result['done'],result['total'])
        self.assertEqual(self.sql('SELECT version,applied_at FROM next_game.schema_migrations ORDER BY version'),
                         self.sql('SELECT version,applied_at FROM kolhoz_test.schema_migrations ORDER BY version'))
        self.assertEqual(self.sql('SELECT COUNT(*) FROM next_game.kolhoz_user'),'4')
        self.assertEqual(self.sql('SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS '
                                  "WHERE CONSTRAINT_SCHEMA='next_game' AND TABLE_NAME='kolhoz_forum_visit'"),'1')
