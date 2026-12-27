#!/bin/sh
# Dev/test: вместо отправки складывает письмо файлом в tests/var/mail (читается тестами SEC-03).
dir=/var/www/html/tests/var/mail
mkdir -p "$dir"
cat > "$dir/$(date +%s)-$$.eml"
