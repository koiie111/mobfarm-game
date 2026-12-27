#!/bin/sh
# Полностью одноразовый профиль коммита HEAD. Вывод содержит только обезличенные шаблоны.
set -eu
root=$(git rev-parse --show-toplevel)
test -f "$root/vendor/autoload.php" || { echo 'Сначала установите vendor через Composer.' >&2; exit 1; }
tmp=$(mktemp -d "${TMPDIR:-/tmp}/mobfarm-db05.XXXXXXXX")
checkout=$tmp/worktree
export COMPOSE_PROJECT_NAME="mobfarm-db05-$$" COMPOSE_FILE=docker-compose.yml:db05-isolated.yml
export WEB_PORT="${DB05_WEB_PORT:-18962}" WEB_TEST_PORT="${DB05_WEB_TEST_PORT:-18963}" DB_NAME=kolhoz_test
needs_reset=0
cleanup() {
    result=$?
    trap - EXIT HUP INT TERM
    if [ -d "$checkout" ]; then
        cd "$checkout"
        if [ "$needs_reset" = 1 ]; then make reset > "$tmp/reset.log" 2>&1 || result=1; fi
        docker compose --profile test down -v --remove-orphans > "$tmp/down.log" 2>&1 || result=1
        cd "$root"
        git worktree remove --force "$checkout" > "$tmp/worktree.log" 2>&1 || result=1
    fi
    if [ "$result" -eq 0 ]; then
        python3 -c 'import shutil,sys; shutil.rmtree(sys.argv[1])' "$tmp"
    else
        echo "Ошибка: служебные журналы остались в $tmp" >&2
    fi
    exit "$result"
}
trap cleanup EXIT HUP INT TERM
git -C "$root" worktree add --detach "$checkout" HEAD > "$tmp/worktree.log" 2>&1
cd "$checkout"
# Compose не подключает обычный том и каталог initdb; MySQL исчезает при остановке.
cat > db05-isolated.yml <<EOF
services:
  db:
    volumes: !reset []
    tmpfs:
      - /var/lib/mysql
    ports: !reset []
  web:
    volumes:
      - $root/vendor:/var/www/html/vendor:ro
  tools:
    volumes:
      - $root/vendor:/var/www/html/vendor:ro
EOF
cat > docker/reset.sh <<'EOF'
#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
case "${COMPOSE_PROJECT_NAME:-}" in mobfarm-db05-*) ;; *) exit 1 ;; esac
sh docker/reset-test.sh
git checkout -- images img
EOF
docker compose build web tools > "$tmp/build.log" 2>&1
docker compose up -d web > "$tmp/up.log" 2>&1
sh docker/reset-test.sh > "$tmp/fixture.log" 2>&1
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot kolhoz_test -e "CREATE TABLE db05_ephemeral_marker (id INT)"'
docker compose run --rm --no-deps -e DB05_ISOLATED=1 -e DB_NAME=kolhoz_test tools php docker/db05-seed.php
# Новые подключения приложения наследуют нулевой порог логирования.
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' <<'SQL'
SET GLOBAL slow_query_log=OFF;
SET GLOBAL log_output='TABLE';
TRUNCATE TABLE mysql.slow_log;
SET GLOBAL long_query_time=0;
SET GLOBAL log_queries_not_using_indexes=ON;
SET GLOBAL slow_query_log=ON;
SQL
needs_reset=1
python3 docker/crawl.py --user 4 --limit 300 > "$tmp/crawl.log" 2>&1
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "SET GLOBAL slow_query_log=OFF"'
cat "$tmp/crawl.log"
# Даже при провале EXPLAIN ловушка выполнит make reset до удаления контейнеров.
docker compose run --rm --no-deps -e DB05_ISOLATED=1 -e DB_NAME=kolhoz_test tools php docker/db05-analyse.php
make reset > "$tmp/reset.log" 2>&1
needs_reset=0
echo 'Анонимная БД сброшена; временный проект удаляется.'
