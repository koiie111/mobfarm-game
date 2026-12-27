#!/bin/sh
# Проверка синтаксиса всех *.php. Файлы из docker/lint-known-broken.txt
# были нерабочими ещё до портирования и в проверке пропускаются.
cd /var/www/html || exit 1
fail=0
for f in $(find . -name '*.php' -not -path './.git/*' -not -path './vendor/*' -not -path './attic/*' | sort); do
  grep -qxF "$f" docker/lint-known-broken.txt && continue
  out=$(php -l "$f" 2>&1) || { echo "$out"; fail=1; }
done
[ $fail = 0 ] && echo "OK: синтаксических ошибок нет"
exit $fail
