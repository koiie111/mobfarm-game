#!/bin/sh
# Ежедневный бэкап БД игры (OPS-03): sh ops/backup.sh [каталог бэкапов]
# Настройки — переменными окружения или файлом ops/backup.env (не коммитится):
#   BACKUP_DEFAULTS_FILE  my.cnf с [client] user/password/host (обязательно; пароль не в командной строке)
#   BACKUP_DB             имя БД (по умолчанию kolhoz)
#   BACKUP_DIR            каталог бэкапов (по умолчанию ./backups)
#   BACKUP_REMOTE         куда копировать вне сервера: rsync-приёмник user@host:/path (необязательно)
# Хранит 7 ежедневных (daily/) и 4 еженедельных (weekly/, копия воскресного бэкапа).
set -eu
cd "$(dirname "$0")/.."
[ -f ops/backup.env ] && . ./ops/backup.env
DB="${BACKUP_DB:-kolhoz}"
DIR="${1:-${BACKUP_DIR:-backups}}"
DEFAULTS="${BACKUP_DEFAULTS_FILE:-}"
[ -n "$DEFAULTS" ] && [ -f "$DEFAULTS" ] || { echo "Не задан BACKUP_DEFAULTS_FILE (my.cnf с доступом к БД)"; exit 1; }

umask 077
mkdir -p "$DIR/daily" "$DIR/weekly"
STAMP="$(date +%Y%m%d-%H%M%S)"
OUT="$DIR/daily/$DB-$STAMP.sql.gz"
WORK="$(mktemp -d "$DIR/daily/.backup.XXXXXXXX")"
trap 'rm -rf "$WORK"' EXIT
trap 'exit 1' HUP INT TERM
TMP="$WORK/dump.gz"

# POSIX sh возвращает только статус gzip. Отмечаем успешный выход mysqldump отдельно.
# --single-transaction даёт консистентный снимок InnoDB без блокировок (DB-02).
{
  mysqldump --defaults-extra-file="$DEFAULTS" --single-transaction --routines --triggers \
    --default-character-set=utf8mb4 "$DB" && touch "$WORK/complete"
} | gzip -9 > "$TMP"
[ -f "$WORK/complete" ] || { echo "Ошибка mysqldump" >&2; exit 1; }
# пустой или обрезанный архив бэкапом не считается
gzip -t "$TMP"
gzip -dc "$TMP" | tail -n 1 | grep -q '^-- Dump completed' || { echo "Дамп не завершён" >&2; exit 1; }
mv "$TMP" "$OUT"
rm -f "$WORK/complete"
rmdir "$WORK"
trap - EXIT HUP INT TERM

# по воскресеньям — копия в weekly/
[ "$(date +%u)" = "7" ] && cp "$OUT" "$DIR/weekly/"

# ротация: 7 ежедневных, 4 еженедельных
ls -1t "$DIR"/daily/*.sql.gz 2>/dev/null | tail -n +8 | while read -r f; do rm -f "$f"; done
ls -1t "$DIR"/weekly/*.sql.gz 2>/dev/null | tail -n +5 | while read -r f; do rm -f "$f"; done

# хранение вне сервера
if [ -n "${BACKUP_REMOTE:-}" ]; then
  rsync -a --delete "$DIR"/ "$BACKUP_REMOTE"
fi
echo "OK: $OUT"
