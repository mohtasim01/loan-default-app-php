# ---------------------------------------------------------------------------
# PHP backend image: Apache + PHP 8.3, Composer dependencies baked in.
# Build context = ./backend-php      docker build -t loan-default-backend:v1.0.0 ./backend-php
# ---------------------------------------------------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.loc[k] ./
# --no-dev: PHPUnit/PHPStan are CI-only, not shipped in the runtime image
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts

FROM php:8.3-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    DB_PATH=/var/www/html/data/app.sqlite
RUN sed -ri "s!/var/www/html!${APACHE_DOCUMENT_ROOT}!g" /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!' /etc/apache2/apache2.conf \
 && a2enmod rewrite headers \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf && a2enconf servername
WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY composer.json ./
COPY src ./src
COPY public ./public
COPY config ./config
# SQLite lives in a volume-backed folder writable by the Apache user
RUN mkdir -p data && chown -R www-data:www-data data
VOLUME ["/var/www/html/data"]
EXPOSE 80
HEALTHCHECK --interval=10s --timeout=3s --retries=6 --start-period=10s \
  CMD php -r 'exit(@file_get_contents("http://127.0.0.1/health") === false ? 1 : 0);'
