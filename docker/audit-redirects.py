#!/usr/bin/env python3
"""Текстовые кандидаты для ручной проверки, не доказательство управления потоком.

Вход: JSON-массив путей из docker/include-graph.php --reached-json.
"""
import collections
import json
from pathlib import Path
import re
import sys

root = Path(__file__).resolve().parent.parent
files = json.load(sys.stdin)
header = re.compile(r'''header\s*\(\s*["']location:''', re.IGNORECASE)
stop = re.compile(r'\b(?:exit|die)\b')
counts = collections.Counter()
total = 0
for name in files:
    path = (root / name).resolve()
    if not path.is_relative_to(root) or not path.is_file():
        continue
    lines = path.read_text(encoding='utf-8').splitlines()
    for i, line in enumerate(lines):
        if header.search(line):
            total += 1
            if not stop.search(' '.join(lines[i:i + 3])):
                counts[name] += 1
print(f'Путей: {len(files)}; Location: {total}; кандидатов: {sum(counts.values())}')
for name, count in sorted(counts.items()):
    print(f'{name}: {count}')
