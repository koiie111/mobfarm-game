#!/usr/bin/env python3
"""Сводка новых записей журналов без вывода их исходного содержимого."""

import argparse
import json
import os
import re
import sys
import tempfile
from pathlib import Path

LOGS = ("error.log", "access.log", "apache-error.log", "fpm.log", "mysql-slow.log")
ACCESS_STATUS = re.compile(rb'^"[^"]+" ".*" 5[0-9]{2} "[^"]*"$')
SAFE_SEVERITIES = {2: "warning", 512: "warning", 8: "notice", 1024: "notice",
                   8192: "deprecated", 16384: "deprecated"}


def php_category(raw: bytes) -> str:
    # PHP добавляет дату перед JSON из bootstrap_install_error_handlers().
    try:
        payload = json.loads(raw[raw.index(b"{"):])
    except ValueError:
        return "other"
    if not isinstance(payload, dict) or payload.get("kind") not in ("exception", "php_error"):
        return "other"
    severity = payload.get("severity")
    return SAFE_SEVERITIES.get(severity, "internal") if isinstance(severity, int) else "other"


def collect(log_dir: Path, state_path: Path) -> tuple[str, dict]:
    try:
        state = json.loads(state_path.read_text())
    except FileNotFoundError:
        state = {}

    lines = ["Mobfarm — новые строки с прошлого запуска"]
    severities: dict[str, int] = {}
    server_errors = 0
    next_state = {}
    for name in LOGS:
        path = log_dir / name
        previous = state.get(name, {})
        offset = previous.get("offset", 0)
        # При copytruncate inode рабочего файла сохраняется. Дочитываем хвост
        # из свежей несжатой копии, даже если рабочий файл успел вырасти.
        rotated = path.with_name(name + ".1")
        try:
            info = rotated.stat()
            generation = [info.st_ino, info.st_mtime_ns]
        except FileNotFoundError:
            generation = None
        sources = []
        if previous and generation and previous.get("rotation") != generation:
            sources.append((rotated, offset))
            offset = 0
        if not path.is_file():
            lines.append(f"{name}: файл отсутствует")
            next_state[name] = previous
            continue
        inode = path.stat().st_ino
        sources.append((path, offset if previous.get("inode") == inode else 0))
        count = 0
        for source, start in sources:
            with source.open("rb") as stream:
                if start <= os.fstat(stream.fileno()).st_size:
                    stream.seek(start)
                for raw in stream:
                    count += 1
                    if name == "error.log":
                        label = php_category(raw)
                        severities[label] = severities.get(label, 0) + 1
                    elif name == "access.log" and ACCESS_STATUS.fullmatch(raw.rstrip(b"\r\n")):
                        server_errors += 1
                offset = stream.tell()
        next_state[name] = {"inode": inode, "offset": offset, "rotation": generation}
        lines.append(f"{name}: {count}")
    if severities:
        lines.append("PHP: " + ", ".join(f"{key}={severities[key]}" for key in sorted(severities)))
    lines.append(f"HTTP 5xx: {server_errors}")
    return "\n".join(lines) + "\n", next_state


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--log-dir", type=Path, default=Path("/var/log/mobfarm"))
    parser.add_argument("--state", type=Path, default=Path("/var/lib/mobfarm/log-summary-state.json"))
    args = parser.parse_args()
    try:
        summary, state = collect(args.log_dir, args.state)
        args.state.parent.mkdir(mode=0o750, parents=True, exist_ok=True)
        with tempfile.NamedTemporaryFile(mode="w", dir=args.state.parent, delete=False) as stream:
            json.dump(state, stream)
            stream.write("\n")
        os.replace(stream.name, args.state)
        sys.stdout.write(summary)
    except (OSError, ValueError, TypeError, AttributeError) as error:
        print(f"Не удалось сформировать сводку журналов: {error}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
