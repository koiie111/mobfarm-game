#!/bin/sh
set -eu
# Имя БД фиксировано: эта команда никогда не удаляет основную kolhoz.
cd "$(dirname "$0")/.."
test -s tests/fixtures/seed.sql
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE IF EXISTS kolhoz_test; CREATE DATABASE kolhoz_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; GRANT ALL ON kolhoz_test.* TO '\''kolhoz'\''@'\''%'\'';"'
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 kolhoz_test' < tests/fixtures/seed.sql
docker compose run --rm -e DB_NAME=kolhoz_test -e MIGRATION_CHARSET_BACKUP_VERIFIED=1 -e 'MIGRATION_CHARSET_ENCODING_MAP={}' -e MIGRATION_FORUM_WRITES_STOPPED=1 -e MIGRATION_NUMERIC_WRITES_STOPPED=1 -e MIGRATION_NUMERIC_BACKUP_VERIFIED=1 tools php docker/migrate.php
echo 'OK: kolhoz_test восстановлена из анонимной фикстуры'
