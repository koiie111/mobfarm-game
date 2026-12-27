#!/bin/sh
# Только в изолированном проекте CI с анонимным MySQL.
set -eu
test "${DB_NAME:-}" = kolhoz_test
case "${COMPOSE_PROJECT_NAME:-}" in
  mobfarm_php_matrix|mobfarm_catalog_*) ;;
  *) echo "Нужен отдельный проект проверки" >&2; exit 1 ;;
esac
export COMPOSE_FILE="${COMPOSE_FILE}:tests/compose-catalog.yml"
export CATALOG_CACHE_DIR=/var/lib/mobfarm-test CATALOG_INSTALLATION=catalog-check
docker compose --profile test up -d --force-recreate web-test
docker compose exec -T web-test sh -ec '
    for path in /var/lib/mobfarm-test images/fish images/gifts images/smiles; do
        mountpoint -q "$path" || exit 1
        chown -R www-data:www-data "$path"
    done
    chmod 700 /var/lib/mobfarm-test
'
for mode in 1 0; do
    docker compose exec -T web-test sh -ec '
        echo "apc.enabled=$1" > /usr/local/etc/php/conf.d/zzz-test-apcu.ini
        php -d apc.enable_cli=1 -r "exit((int)apcu_enabled() === $1 ? 0 : 1);"
        apache2ctl graceful
    ' sh "$mode"
    docker compose run --rm --user www-data -e TEST_WEB_APCU="$mode" -e RUN_CATALOG_QUERY_TEST=1 \
        -e RUN_ISOLATED_FISH_UPLOAD=1 -e RUN_ISOLATED_GIFT_UPLOAD=1 -e RUN_ISOLATED_SMILE_UPLOAD=1 \
        tools vendor/bin/phpunit --log-junit "tests/var/cache-$mode.xml" --do-not-cache-result --fail-on-skipped --filter 'Catalog.*CacheTest|MessageRenderPerfTest'
done
