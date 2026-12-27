#!/usr/bin/env python3
"""Собирает указатели на потенциальные записи без вывода SQL и игровых данных."""
import argparse
import json
from pathlib import Path
import re
import subprocess

root = Path(__file__).resolve().parent.parent
parser = argparse.ArgumentParser()
parser.add_argument('--graph', required=True, help='JSON из include-graph.php --reached-json')
args = parser.parse_args()
reached = set(json.loads(Path(args.graph).read_text(encoding='utf-8')))
paths = subprocess.check_output(['git', '-C', str(root), 'ls-files', '-z', '--', 'inc', '_cron', 'zags']).decode().split('\0')
wallet = re.compile(r'\b(?:wallet_(?:add|spend|adjust)|ct_wallet_(?:add|spend)|(?:plus|minus)[a-z_]*)\s*\(', re.I)
sql_write = re.compile(r'\b(?:UPDATE|INSERT|REPLACE|DELETE)\b', re.I)
resource = re.compile(r'\b(?:money|rubies|euro|zkl|almaz|rating|count|energi|med|gaz|food|water)\b|\$(?:cur|currency|column|field|table)\b', re.I)
print('граф\tпуть\tстрока\tпризнак')
for path in sorted(paths):
    if not path.endswith('.php') or re.match(r'^config(?:[._-].*)?\.php$', Path(path).name, re.I) or Path(path).name == 'cron_key.php':
        continue
    file = root / path
    if not file.is_file() or file.is_symlink() or not file.resolve().is_relative_to(root):
        continue
    for number, line in enumerate(file.read_text(encoding='utf-8', errors='replace').splitlines(), 1):
        if line.lstrip().startswith(('//', '#', '*', '/*')):
            continue
        kind = 'wallet' if wallet.search(line) else 'sql-кандидат' if sql_write.search(line) and resource.search(line) else None
        if kind:
            print(f"{'reached' if path in reached else 'unknown'}\t{path}\t{number}\t{kind}")
