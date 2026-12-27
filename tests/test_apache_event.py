"""Проверка правил релиза под Apache без mod_php, как на сервере с FPM."""
import os
from pathlib import Path
import shutil
import subprocess
import unittest


class ApacheEventTest(unittest.TestCase):
    def test_static_file_without_mod_php(self):
        image = os.environ.get('MOBFARM_HTTP_TEST_IMAGE')
        if not image or not shutil.which('docker'):
            self.skipTest('Укажите MOBFARM_HTTP_TEST_IMAGE с локальным Apache-образом')
        rules = Path(__file__).resolve().parents[1] / 'htaccess.txt'
        result = subprocess.run([
            'docker', 'run', '--rm', '--network', 'none', '--entrypoint', 'sh',
            '--mount', f'type=bind,source={rules},target=/var/www/html/public/.htaccess,readonly',
            image, '-ec', '''
                a2dismod php mpm_prefork
                a2enmod mpm_event proxy_fcgi
                echo ok > /var/www/html/public/probe.css
                apache2ctl start
                curl --retry 2 --retry-connrefused -fsS http://127.0.0.1/probe.css
            '''], capture_output=True, text=True, timeout=30)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertTrue(result.stdout.endswith('ok\n'))


if __name__ == '__main__':
    unittest.main()
