"""Проверка закрытого по умолчанию запуска расписания без подключения к БД."""
import os
from pathlib import Path
import subprocess
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
RUNNER = ROOT / 'ops/run-collective-archive.sh'


class CollectiveArchiveScheduleTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.directory = Path(self.tmp.name)
        self.config = self.directory / 'config'
        self.marker = self.directory / 'called'
        flock = self.directory / 'flock'
        flock.write_text('#!/bin/sh\nprintf "%s\\n" "$@" > "$TEST_MARKER"\nexit "${TEST_EXIT:-0}"\n')
        flock.chmod(0o755)
        self.env = {'PATH': str(self.directory) + ':/usr/bin:/bin', 'TEST_MARKER': str(self.marker)}

    def run_job(self, config=None):
        return subprocess.run([str(RUNNER), str(config or self.config)], env=self.env,
                              text=True, capture_output=True, check=False)

    def write_config(self, extra=''):
        self.config.write_text("DB_HOST=db\nDB_USER=user\nDB_PASSWORD=''\nDB_NAME=test\n"
                               f"DB06_LOCK_FILE='{self.directory}/lock'\n" + extra)

    def test_incomplete_configs_do_not_start(self):
        self.config.write_text('DB_HOST=db\n')
        self.assertEqual(2, self.run_job().returncode)
        self.assertFalse(self.marker.exists())
        self.assertEqual(2, self.run_job(Path('relative')).returncode)

    def test_verified_schedule_uses_lock_and_propagates_failure(self):
        self.write_config()
        self.env['TEST_EXIT'] = '75'
        result = self.run_job()
        self.assertEqual(75, result.returncode)
        self.assertEqual(['-n', '-E', '75', str(self.directory / 'lock'), 'php',
                          str(ROOT / 'ops/compact-collective-history.php')],
                         self.marker.read_text().splitlines())

    def test_relative_lock_is_rejected(self):
        self.write_config('DB06_LOCK_FILE=relative\n')
        self.assertEqual(2, self.run_job().returncode)
        self.assertFalse(self.marker.exists())


if __name__ == '__main__':
    unittest.main()
