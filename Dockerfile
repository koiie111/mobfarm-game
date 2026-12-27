ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-apache AS base

RUN apt-get update && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-configure gd --with-jpeg \
 && docker-php-ext-install mysqli gd \
 && a2enmod rewrite headers access_compat \
 && sed -ri 's!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf \
 && mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Фиксируем версию расширения и проверяем скачанный архив перед сборкой.
RUN curl -fsSL https://pecl.php.net/get/apcu-5.1.27.tgz -o /tmp/apcu.tgz \
 && echo "1a2c37fcad2ae2a1aea779cd6ca9353d8b38d4e27dde2327c52ff3892dfadb3f  /tmp/apcu.tgz" | sha256sum -c - \
 && pecl install /tmp/apcu.tgz \
 && docker-php-ext-enable apcu \
 && rm -f /tmp/apcu.tgz \
 && a2enmod deflate expires

# Не записываем в Apache access log query string, cookies и адрес клиента.
COPY docker/apache-access-log.conf /etc/apache2/conf-enabled/mobfarm-access-log.conf
RUN sed -ri 's!^[[:space:]]*CustomLog[[:space:]].*!CustomLog ${APACHE_LOG_DIR}/access.log mobfarm_safe!' /etc/apache2/sites-available/000-default.conf

COPY docker/php.ini "$PHP_INI_DIR/conf.d/99-mobfarm.ini"
COPY docker/entrypoint.sh /usr/local/bin/mobfarm-entrypoint
RUN chmod +x /usr/local/bin/mobfarm-entrypoint

# Код монтируется томом (dev), но образ работает и без него, если сделать COPY
RUN sed -ri 's!^([[:space:]]*DocumentRoot)[[:space:]]+/var/www/html$!\1 /var/www/html/public!' /etc/apache2/sites-available/000-default.conf
COPY . /var/www/html

ENTRYPOINT ["mobfarm-entrypoint"]
CMD ["apache2-foreground"]

# Образ инструментов разработки: composer, vendor/ ставится в проект томом.
# Рантайм игры (stage base) от composer не зависит.
FROM base AS tools
RUN apt-get update && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN echo "apc.enable_cli=1" > "$PHP_INI_DIR/conf.d/zz-apcu-cli.ini"
