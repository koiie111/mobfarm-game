"""Проверки группировки лога без Docker и игровых данных."""
from datetime import datetime, timezone
import unittest

from php_errors import grouped_warnings


class PhpErrorsTest(unittest.TestCase):
    def test_bootstrap_groups_by_severity_without_request_data(self):
        log = '\n'.join([
            '[04-Oct-2026 12:00:00 Europe/Moscow] {"kind":"php_error","severity":2,"file":"a.php","line":9,"request_id":"a"}',
            '{"kind":"php_error","severity":2,"file":"a.php","line":9,"request_id":"b"}',
            '{"kind":"php_error","severity":8192,"file":"a.php","line":9}',
            '{"kind":"php_error","severity":1024,"file":"a.php","line":8}',
            '{"kind":"exception","severity":0,"file":"b.php","line":1}',
            '{"kind":"php_error","severity":2',
        ])
        self.assertEqual(dict(grouped_warnings(log)), {
            ('Warning', 'a.php', 9, ''): 2,
            ('Deprecated', 'a.php', 9, ''): 1,
            ('Notice', 'a.php', 8, ''): 1,
        })

    def test_messages_at_same_location_remain_separate(self):
        log = '\n'.join([
            'PHP Warning: first in /var/www/html/inc/a.php on line 9',
            'PHP Warning: first in /var/www/html/inc/a.php on line 9',
            'PHP Warning: second in /var/www/html/inc/a.php on line 9',
        ])
        self.assertEqual(dict(grouped_warnings(log)), {
            ('Warning', 'inc/a.php', 9, 'first'): 2,
            ('Warning', 'inc/a.php', 9, 'second'): 1,
        })

    def test_warning_levels_and_unrelated_lines(self):
        log = '\n'.join([
            'PHP Deprecated: old in /var/www/html/inc/a.php on line 1',
            'PHP Notice: missing in /var/www/html/inc/a.php on line 2',
            'PHP Fatal error: failure in /var/www/html/inc/a.php on line 3',
            'Apache startup message',
        ])
        self.assertEqual(len(grouped_warnings(log)), 2)
        self.assertFalse(grouped_warnings(''))

    def test_since_compares_timezones_and_includes_boundary(self):
        log = '\n'.join([
            '[04-Oct-2026 12:00:00 Europe/Moscow] PHP Warning: old in /var/www/html/inc/a.php on line 1',
            '[04-Oct-2026 12:00:01 Europe/Moscow] PHP Warning: new in /var/www/html/inc/a.php on line 2',
        ])
        since = datetime(2026, 10, 4, 9, 0, 1, tzinfo=timezone.utc)
        self.assertEqual(dict(grouped_warnings(log, since)), {
            ('Warning', 'inc/a.php', 2, 'new'): 1,
        })

    def test_paths_with_spaces(self):
        log = 'Warning: example in /var/www/html/inc/old file.php on line 12'
        self.assertEqual(dict(grouped_warnings(log)), {
            ('Warning', 'inc/old file.php', 12, 'example'): 1,
        })


if __name__ == '__main__':
    unittest.main()
