#!/bin/sh
# Загрузить дамп в БД контейнера: sh docker/import-dump.sh [путь к дампу]
set -eu
cd "$(dirname "$0")/.."
DUMP="${1:-legacy.sql}"
[ -f "$DUMP" ] || { echo "Нет файла $DUMP"; exit 1; }
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE IF EXISTS kolhoz; CREATE DATABASE kolhoz CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; GRANT ALL ON kolhoz.* TO '\''kolhoz'\''@'\''%'\'';"'
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 --init-command="SET SESSION sql_mode=\"\"" kolhoz' < "$DUMP"
docker compose run --rm tools php docker/migrate.php
