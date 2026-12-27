#!/bin/sh
# Проверка восстановления из бэкапа (OPS-03): дамп kolhoz_test → gzip → восстановление в kolhoz_restore → сверка таблиц и строк.
# Запускать на локальном Docker: make backup-check. Сносит только kolhoz_restore.
set -eu
cd "$(dirname "$0")/.."
SRC="${1:-kolhoz_test}"
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --routines --triggers --default-character-set=utf8mb4 '"$SRC"' | gzip -9' > /tmp/mobfarm-backup-check.sql.gz
gzip -t /tmp/mobfarm-backup-check.sql.gz
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE IF EXISTS kolhoz_restore; CREATE DATABASE kolhoz_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"'
gzip -dc /tmp/mobfarm-backup-check.sql.gz | docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 kolhoz_restore'
# table_rows в information_schema — оценка, поэтому считаем точное COUNT(*) по каждой таблице
sig() {
  T="$(docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -e "SELECT table_name FROM information_schema.tables WHERE table_schema='"'$1'"' ORDER BY 1"')"
  SQL="$(echo "$T" | awk -v db="$1" 'NF{printf "%sSELECT \"%s\", COUNT(*) FROM `%s`.`%s`", (n++?" UNION ALL ":""), $1, db, $1}')"
  docker compose exec -T db sh -c "MYSQL_PWD=\"\$MYSQL_ROOT_PASSWORD\" mysql -uroot -N -e '$SQL'"
}
A="$(sig "$SRC")"
B="$(sig kolhoz_restore)"
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE kolhoz_restore"'
rm -f /tmp/mobfarm-backup-check.sql.gz
[ "$A" = "$B" ] || { echo "Расхождение: исходная [$A], восстановленная [$B]"; exit 1; }
echo "OK: восстановление совпало (таблиц: $(echo "$A" | wc -l | tr -d " "))"
