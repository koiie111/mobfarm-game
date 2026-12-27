#!/bin/sh
# DB-06.02: отдельное расписание включается владельцем после совместного выпуска.
set -eu
if [ "$#" -ne 1 ] || [ "${1#/}" = "$1" ] || [ ! -f "$1" ]; then
    echo 'DB-06: требуется абсолютный путь к защищённому файлу окружения' >&2
    exit 2
fi
unset DB06_LOCK_FILE DB_HOST DB_USER DB_PASSWORD DB_NAME
set -a
# Файл принадлежит оператору и содержит только доверенные shell-присваивания.
. "$1"
set +a
if [ -z "${DB_HOST:-}" ] || [ -z "${DB_USER:-}" ] || [ -z "${DB_NAME:-}" ] || [ "${DB_PASSWORD+x}" != x ]; then
    echo 'DB-06: требуется явно настроить DB_HOST, DB_USER, DB_PASSWORD и DB_NAME' >&2
    exit 2
fi
case "${DB06_LOCK_FILE:-}" in
    /*) ;;
    *) echo 'DB-06: требуется абсолютный путь DB06_LOCK_FILE' >&2; exit 2 ;;
esac
root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
if flock -n -E 75 "$DB06_LOCK_FILE" php "$root/ops/compact-collective-history.php"; then
    exit 0
else
    status=$?
    if [ "$status" -eq 75 ]; then echo 'DB-06: предыдущий запуск ещё выполняется' >&2; fi
    exit "$status"
fi
