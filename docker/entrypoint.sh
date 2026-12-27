#!/bin/sh
set -e
cd /var/www/html

# В dev-контейнере шаблон — источник правил: обновляем при каждом запуске.
cp htaccess.txt public/.htaccess
cp images/htaccess.txt images/.htaccess
# файл-счётчик онлайна должен быть доступен на запись
touch session.txt
chown www-data:www-data session.txt 2>/dev/null || true

# Лог доступен PHP/Apache; пересоздание контейнера очищает его вместе с сессиями.
mkdir -p /var/log/php
touch /var/log/php/error.log
chown -R www-data:www-data /var/log/php
chmod 750 /var/log/php
chmod 640 /var/log/php/error.log

# Письма dev/test (sendmail_path → docker/dev-sendmail.sh); доступны и PHP, и тестам из tools
mkdir -p tests/var/mail
chmod -R 777 tests/var

# Режим краулера: Warning/Deprecated/Notice идут в лог (не на страницу), чтобы их собрать
if [ -n "$PHP_LOG_ALL" ]; then
  printf 'error_reporting = E_ALL\ndisplay_errors = Off\nlog_errors = On\n' > /usr/local/etc/php/conf.d/zz-log-all.ini
else
  rm -f /usr/local/etc/php/conf.d/zz-log-all.ini
fi

exec docker-php-entrypoint "$@"
