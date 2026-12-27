#!/bin/sh
# Отчёт совместимости и ненулевой код при найденных ошибках или предупреждениях.
set -u
mkdir -p reports || exit 1
: > reports/phpcompat.txt
vendor/bin/phpcs --config-set installed_paths vendor/phpcompatibility/php-compatibility >/dev/null || exit 1
vendor/bin/phpcs --report=full --report-file=reports/phpcompat.txt \
    --standard=phpcompat.xml \
    --extensions=php --ignore=vendor public/index.php public/guest.php public/toponline.php inc _cron zags docker migrations tests "$@"
status=$?
# PHPCS может оставить только пустые строки; сохраняем понятный чистый отчёт.
php -r '$p="reports/phpcompat.txt"; $s=file_get_contents($p); if ($s === false) exit(1); $s=rtrim($s); if ($s === "" && $argv[1] === "0") $s="PHPCompatibility (PHP 8.3–8.5): ошибок и предупреждений нет."; file_put_contents($p, $s === "" ? "" : $s."\n");' "$status" || exit 1
exit "$status"
