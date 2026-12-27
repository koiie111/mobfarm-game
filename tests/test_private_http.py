"""Реальный Apache: служебные PHP закрыты в корне и подкаталоге, без БД/сети."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import time
import unittest
import uuid


class PrivateHttpTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        image = os.environ.get('MOBFARM_HTTP_TEST_IMAGE')
        if not image or not shutil.which('docker'):
            raise unittest.SkipTest('Укажите MOBFARM_HTTP_TEST_IMAGE с локальным Apache-образом проекта')
        cls.directory = tempfile.TemporaryDirectory(prefix='mobfarm-private-http-')
        cls.addClassCleanup(cls.directory.cleanup)
        root = Path(cls.directory.name)
        root.chmod(0o755)
        rules = (Path(__file__).resolve().parents[1] / 'htaccess.txt').read_text()
        cls.private = ('docs', 'docker', 'tests', 'vendor', 'migrations', 'attic', 'inc')
        for base in (root, root / 'game'):
            base.mkdir(exist_ok=True)
            (base / '.htaccess').write_text(rules)
            (base / 'index.php').write_text('<?php echo "PUBLIC_PROBE";')
            for name in cls.private:
                (base / name).mkdir()
                (base / name / 'probe.php').write_text('<?php echo "PRIVATE_EXECUTED";')
        cls.container = 'mobfarm-private-http-' + uuid.uuid4().hex[:12]
        cls.addClassCleanup(lambda: subprocess.run(
            ['docker', 'rm', '-f', cls.container], capture_output=True, timeout=20))
        subprocess.run(['docker', 'run', '--rm', '-d', '--name', cls.container,
                        '--network', 'none', '--entrypoint', 'docker-php-entrypoint',
                        '--mount', f'type=bind,source={root},target=/var/www/html/public,readonly',
                        image, 'apache2-foreground'], check=True, capture_output=True, timeout=30)
        for attempt in range(40):
            result = cls.request('/')
            if result['status'] == 200:
                break
            time.sleep(0.1)
        else:
            raise AssertionError('Тестовый Apache не запустился')

    @classmethod
    def request(cls, path):
        # HTTP только внутри loopback контейнера; приложение и реальные конфиги не загружаются.
        code = '''$ctx=stream_context_create(["http"=>["ignore_errors"=>true,"timeout"=>1]]);
$b=@file_get_contents("http://127.0.0.1".$argv[1],false,$ctx);
$headers=$http_response_header ?? [];
preg_match("~^HTTP/[^ ]+ ([0-9]+)~",$headers[0] ?? "",$m);
echo json_encode(["status"=>(int)($m[1] ?? 0),"public"=>str_contains((string)$b,"PUBLIC_PROBE"),"private"=>str_contains((string)$b,"PRIVATE_EXECUTED")]);'''
        result = subprocess.run(['docker', 'exec', cls.container, 'php', '-r', code, path],
                                check=True, capture_output=True, text=True, timeout=10)
        return json.loads(result.stdout)

    def test_private_directories_at_both_installation_paths(self):
        for prefix in ('', '/game'):
            with self.subTest(public=prefix):
                result = self.request(prefix + '/index.php')
                self.assertEqual(200, result['status'])
                self.assertTrue(result['public'])
            for name in self.private:
                with self.subTest(prefix=prefix, directory=name):
                    result = self.request(f'{prefix}/{name}/probe.php')
                    self.assertEqual(404, result['status'])
                    self.assertFalse(result['private'])


if __name__ == '__main__':
    unittest.main()
