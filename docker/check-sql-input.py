#!/usr/bin/env python3
"""Проверяет добавленные строки PHP на прямую подстановку ввода в старые SQL-хелперы."""

import argparse
import re
import subprocess
import sys


QUERY = re.compile(r"\b(?:db_query|db_querll)\s*\(")
INPUT = re.compile(r"\$_(?:GET|POST|COOKIE|REQUEST|SERVER)\s*\[")
HUNK = re.compile(r"^@@ -\d+(?:,\d+)? \+(\d+)(?:,\d+)? @@")


def violations(diff):
    path = None
    line_number = 0
    for line in diff.splitlines():
        if line.startswith("+++ b/"):
            path = line[6:]
        elif match := HUNK.match(line):
            line_number = int(match.group(1))
        elif line.startswith("+") and not line.startswith("+++"):
            source = line[1:]
            if path and path.endswith(".php") and QUERY.search(source) and INPUT.search(source):
                yield f"{path}:{line_number}: ввод подставлен напрямую в SQL-хелпер"
            line_number += 1
        elif line.startswith(" "):
            line_number += 1


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--base", default="origin/main", help="базовый коммит для сравнения")
    parser.add_argument("--diff-file", help="готовый diff для проверки сканера")
    args = parser.parse_args()
    if args.diff_file:
        with open(args.diff_file, encoding="utf-8") as source:
            diff = source.read()
    else:
        result = subprocess.run(
            ["git", "diff", "--no-ext-diff", "--unified=0", args.base, "--", "*.php"],
            capture_output=True, text=True, check=False,
        )
        if result.returncode:
            print(result.stderr.strip(), file=sys.stderr)
            return result.returncode
        diff = result.stdout
    found = list(violations(diff))
    for item in found:
        print(item, file=sys.stderr)
    if found:
        return 1
    print("Прямой подстановки ввода в новых строках SQL-хелперов нет")
    return 0


if __name__ == "__main__":
    sys.exit(main())
