#!/usr/bin/env python3
"""Чтение и группировка отдельного лога PHP в контейнере web."""
import argparse
import json
from collections import Counter
from datetime import datetime
import re
import subprocess
import sys
from zoneinfo import ZoneInfo

LOG_PATH = '/var/log/php/error.log'
LIMITATION = 'Лог охватывает только выполненные запросы.'
ERROR_RE = re.compile(
    r'(?:PHP )?(Warning|Deprecated|Notice|Fatal error|Parse error):\s+'
    r'(.*?) in (.+?) on line (\d+)$')
STAMP_RE = re.compile(r'^\[([^\]]+)\]')
# E_WARNING, E_CORE_WARNING, E_COMPILE_WARNING, E_USER_WARNING и аналоги.
LEVELS = {2: 'Warning', 32: 'Warning', 128: 'Warning', 512: 'Warning',
          8: 'Notice', 1024: 'Notice', 8192: 'Deprecated', 16384: 'Deprecated'}


def log_command(command):
    result = subprocess.run(
        ['docker', 'compose', 'exec', '-T', 'web', *command],
        capture_output=True, text=True, check=True)
    return result.stdout


def read_log():
    return log_command(['cat', LOG_PATH])


def log_time(line):
    match = STAMP_RE.match(line)
    if not match:
        return None
    try:
        date, zone = match[1].rsplit(' ', 1)
        return datetime.strptime(date, '%d-%b-%Y %H:%M:%S').replace(tzinfo=ZoneInfo(zone))
    except (ValueError, KeyError):
        return None


def grouped_warnings(log, since=None):
    """Одинаковые сообщения с одного места объединяются, разные сохраняются."""
    counts = Counter()
    for line in log.splitlines():
        if since is not None:
            stamp = log_time(line)
            if stamp is not None and stamp < since:
                continue
        # Bootstrap пишет только безопасные метаданные без текста и параметров.
        payload = STAMP_RE.sub('', line).lstrip()
        if payload.startswith('{'):
            try:
                entry = json.loads(payload)
            except json.JSONDecodeError:
                continue
            severity, path, number = entry.get('severity'), entry.get('file'), entry.get('line')
            if (entry.get('kind') == 'php_error' and isinstance(severity, int) and severity in LEVELS
                    and isinstance(path, str) and isinstance(number, int)):
                counts[(LEVELS[severity], path, number, '')] += 1
            continue
        match = ERROR_RE.search(line)
        if not match or match[1] not in ('Warning', 'Deprecated', 'Notice'):
            continue
        level, message, path, number = match.groups()
        path = path.removeprefix('/var/www/html/')
        counts[(level, path, int(number), message)] += 1
    return counts


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--clear', action='store_true', help='очистить лог web')
    args = parser.parse_args()
    try:
        if args.clear:
            log_command(['truncate', '-s', '0', LOG_PATH])
            print('OK: лог PHP очищен')
        else:
            counts = grouped_warnings(read_log())
            print(LIMITATION)
            print('Предупреждения PHP (число, уровень, файл:строка — сообщение):')
            for (level, path, number, message), count in sorted(
                    counts.items(), key=lambda item: (-item[1], item[0])):
                print(f'{count:6} {level:10} {path}:{number} — {message}')
            print(f'Всего: {sum(counts.values())}; уникальных: {len(counts)}')
    except (OSError, subprocess.CalledProcessError) as error:
        print(f'Не удалось прочитать/очистить лог PHP: {error}', file=sys.stderr)
        return 1
    return 0


if __name__ == '__main__':
    sys.exit(main())
