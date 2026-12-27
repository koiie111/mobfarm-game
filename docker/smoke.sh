#!/bin/sh
# Дымовой тест: главная работает, служебные пути закрыты. Запуск с хоста.
URL="${1:-http://localhost:${WEB_PORT:-8088}/}"
body=$(curl -s -w '\n%{http_code}' "$URL") || { echo "FAIL: нет ответа от $URL"; exit 1; }
code=$(echo "$body" | tail -n1)
echo "$body" | grep -qiE 'Fatal error|Parse error|Uncaught' && { echo "FAIL: ошибка PHP на странице"; exit 1; }
[ "$code" = 200 ] || { echo "FAIL: HTTP $code"; exit 1; }
echo "OK: HTTP $code"

# Проверяем только статус, чтобы содержимое служебных файлов не попало в вывод.
base=${URL%%\?*}
base=${base%/}
for path in \
  /_cron/g1.php /inc/bootstrap.php /inc/db.php /zags/index.php /session.txt /public/main.css \
  /.git/config /.git/HEAD /.env /.hidden/file \
  /docs/ops/deploy.md /docker/crawl.py \
  /tests/fixtures/seed.sql /vendor/autoload.php /migrations/ /attic/ \
  /Makefile /Dockerfile /installer/upgrade.php /installer/base.sql /composer.json /composer.lock \
  /phpstan.neon /docker-compose.yml /config.yaml /phpunit.xml.dist \
  /script.sh /script.py /inc/config.local.php.example \
  /.well-known/.hidden /images/.hidden/file
do
  code=$(curl --path-as-is -s -o /dev/null -w '%{http_code}' "$base$path") || {
    echo "FAIL: нет ответа от $path"; exit 1;
  }
  case "$code" in
    403|404) ;;
    *) echo "FAIL: служебный путь $path отдаёт HTTP $code"; exit 1 ;;
  esac
done
echo "OK: служебные пути закрыты"
