#!/bin/sh
# Вернуть локальное окружение в исходное состояние после make crawl:
# пересоздать web (основная БД, чистые сессии), восстановить kolhoz_test и kolhoz из дампа,
# вернуть tracked-файлы images/ и img/. Сносит только локальные Docker-БД kolhoz и kolhoz_test.
set -eu
cd "$(dirname "$0")/.."
# На изолированном стенде обхода нет дампа и основной БД для восстановления.
if [ "${RESET_TEST_ONLY:-}" = 1 ]; then
  test "${DB_NAME:-}" = kolhoz_test || { echo 'Для изолированного сброса нужна DB_NAME=kolhoz_test'; exit 1; }
  docker compose up -d --force-recreate web
  sh docker/reset-test.sh
  git checkout -- images img
  echo 'OK: сброшены только kolhoz_test, images, img и сессии'
  exit 0
fi
test -f legacy.sql || { echo "Нет legacy.sql в корне: основную БД восстановить нечем"; exit 1; }
# Пересоздание контейнера убирает сессии в /tmp и возвращает DB_NAME=kolhoz без PHP_LOG_ALL
env -u DB_NAME -u PHP_LOG_ALL docker compose up -d --force-recreate web
sh docker/reset-test.sh
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE IF EXISTS kolhoz; CREATE DATABASE kolhoz CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; GRANT ALL ON kolhoz.* TO '\''kolhoz'\''@'\''%'\'';"'
sh docker/import-dump.sh
git checkout -- images img
echo 'OK: окружение сброшено (kolhoz, kolhoz_test, images, img, сессии)'
