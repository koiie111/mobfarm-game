"""Проверки ежедневного бэкапа без БД, сети и конфигурации установки."""
import os
from pathlib import Path
import shutil
import stat
import subprocess
import tempfile
import unittest


class BackupTest(unittest.TestCase):
    def setUp(self):
        temp = tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root = Path(temp.name)
        (self.root / 'ops').mkdir()
        shutil.copy(Path(__file__).resolve().parents[1] / 'ops/backup.sh', self.root / 'ops')
        (self.root / 'options').touch()
        for name, body in {
            'mysqldump': 'echo "-- Dump completed on test"\nexit "$DUMP_STATUS"',
            'date': 'if [ "$1" = +%u ]; then echo 7; else echo 20261227-040000; fi',
            'rsync': 'touch sent',
        }.items():
            (self.root / name).write_text('#!/bin/sh\n' + body + '\n')
            (self.root / name).chmod(0o700)

    def backup(self, status):
        return subprocess.run(['sh', 'ops/backup.sh'], cwd=self.root, capture_output=True,
                              env={'PATH': str(self.root) + os.pathsep + '/usr/bin:/bin',
                                   'BACKUP_DEFAULTS_FILE': str(self.root / 'options'),
                                   'BACKUP_REMOTE': 'stub', 'DUMP_STATUS': str(status)})

    def test_dump_failure_never_publishes_or_syncs(self):
        self.assertNotEqual(0, self.backup(1).returncode)
        self.assertFalse((self.root / 'sent').exists())
        self.assertFalse(list(self.root.rglob('*.gz*')))

    def test_private_directories_and_sunday_copy(self):
        result = self.backup(0)
        self.assertEqual(0, result.returncode, result.stderr)
        self.assertTrue((self.root / 'sent').exists())
        for name in ('daily', 'weekly'):
            directory = self.root / 'backups' / name
            self.assertEqual(0o700, stat.S_IMODE(directory.stat().st_mode))
            archive, = directory.glob('*.gz')
            self.assertEqual(0o600, stat.S_IMODE(archive.stat().st_mode))


if __name__ == '__main__':
    unittest.main()
