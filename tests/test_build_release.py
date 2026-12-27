"""OPS-02: только вымышленные файлы во временном Git-репозитории."""
import os
from pathlib import Path
import subprocess
import tarfile
import tempfile
import unittest

SCRIPT = Path(__file__).resolve().parents[1] / 'docker/build-release.sh'


class ReleaseArchiveTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory(prefix='mobfarm-release-test-')
        self.root = Path(self.tmp.name) / 'repo'
        self.root.mkdir()
        subprocess.run(['git', 'init', '-q', str(self.root)], check=True)
        samples = {
            'public/index.php': 'committed', 'htaccess.txt': 'rules', 'inc/main.php': 'code',
            'inc/config.php': 'defaults', 'public/extra.php': 'private',
            'public/inc/Pet/1.png': 'catalog', 'public/inc/bad.php': 'private',
            'images/plants/1.png': 'catalog', 'images/htaccess.txt': 'images rules',
            'images/avatars/1.png': 'synthetic avatar', 'images/photos/1.jpg': 'synthetic photo',
            'images/PetPhoto/1.png': 'synthetic pet photo', 'images/ava_pet/1.png': 'synthetic pet photo',
            'images/kollxoz/1.png': 'synthetic collective image', 'images/icons/123.png': 'synthetic user icon',
            'images/icons/soil.png': 'catalog icon', 'inc/config.local.php': 'synthetic secret',
            '_cron/cron_key.php': 'synthetic secret', 'session.txt': 'synthetic session',
            'docs/info.md': 'docs', 'docker/debug.php': 'dev', 'tests/fixture.php': 'test',
            'vendor/code.php': 'vendor', 'migrations/1.php': 'migration', 'attic/old.php': 'old',
            'inc/config.prod.php': 'synthetic secret', 'inc/leak.sql': 'synthetic dump', 'inc/leak.zip': 'synthetic archive',
            'inc/error.log': 'synthetic log', '.hidden': 'synthetic hidden',
        }
        for name, value in samples.items():
            path = self.root / name
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(value)
        for folder in ('images', 'img', 'zver'):
            os.symlink('../' + folder, self.root / 'public' / folder)
        subprocess.run(['git', 'add', '-A'], cwd=self.root, check=True)
        subprocess.run(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.test', 'commit', '-qm', 'fixture'], cwd=self.root, check=True)
        self.archive = Path(self.tmp.name) / 'release.tar.gz'

    def tearDown(self):
        self.tmp.cleanup()

    def build(self):
        return subprocess.run(['sh', str(SCRIPT), str(self.archive)], cwd=self.root, text=True, capture_output=True)

    def test_archive_contains_only_allowed_committed_files(self):
        (self.root / 'public/index.php').write_text('uncommitted')
        (self.root / 'inc/new.php').write_text('untracked')
        self.assertEqual(0, self.build().returncode)
        with tarfile.open(self.archive, 'r:gz') as archive:
            files = {m.name for m in archive.getmembers() if m.isfile()}
            self.assertEqual({'mobfarm/public/index.php', 'mobfarm/htaccess.txt', 'mobfarm/inc/main.php',
                              'mobfarm/images/plants/1.png', 'mobfarm/images/htaccess.txt',
                              'mobfarm/images/icons/soil.png', 'mobfarm/inc/config.php',
                              'mobfarm/public/inc/Pet/1.png'}, files)
            self.assertEqual({'mobfarm/public/'+n: '../'+n for n in ('images', 'img', 'zver')},
                             {m.name: m.linkname for m in archive.getmembers() if m.issym()})
            self.assertEqual(b'committed', archive.extractfile('mobfarm/public/index.php').read())
        before = self.archive.read_bytes()
        self.assertNotEqual(0, self.build().returncode)
        self.assertEqual(before, self.archive.read_bytes())

    def test_public_link_cannot_expose_private_directory(self):
        link = self.root / 'public/images'
        link.unlink()
        os.symlink('../inc', link)
        subprocess.run(['git', 'add', 'public/images'], cwd=self.root, check=True)
        subprocess.run(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.test', 'commit', '-qm', 'link'], cwd=self.root, check=True)
        self.assertNotEqual(0, self.build().returncode)
        self.assertFalse(self.archive.exists())

    def test_symlink_in_allowed_tree_fails_without_output(self):
        os.symlink('/etc/passwd', self.root / 'inc/link.php')
        subprocess.run(['git', 'add', 'inc/link.php'], cwd=self.root, check=True)
        subprocess.run(['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.test', 'commit', '-qm', 'link'], cwd=self.root, check=True)
        self.assertNotEqual(0, self.build().returncode)
        self.assertFalse(self.archive.exists())


if __name__ == '__main__':
    unittest.main()
