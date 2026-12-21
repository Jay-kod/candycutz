# --- 1. PHP dependencies ---
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev

# --- 2. Runtime (FrankenPHP: PHP 8.5 + Caddy) ---
FROM dunglas/frankenphp:1-php8.5
RUN apt-get update \
 && apt-get install -y --no-install-recommends default-mysql-client \
 && rm -rf /var/lib/apt/lists/* \
 && install-php-extensions pdo_mysql pdo_pgsql bcmath intl zip gd opcache pcntl
WORKDIR /app
COPY --from=vendor /app /app
RUN mkdir -p /app/docker/seed-storage \
 && if [ -d /app/storage/app/public ]; then cp -rn /app/storage/app/public/. /app/docker/seed-storage/ 2>/dev/null || true; fi \
 && if [ -d /app/public/storage ] && [ ! -L /app/public/storage ]; then cp -rn /app/public/storage/. /app/docker/seed-storage/ 2>/dev/null || true; fi \
 && mkdir -p storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
 && chown -R www-data:www-data storage bootstrap/cache
COPY docker/php-prod.ini /usr/local/etc/php/conf.d/99-candycutz-prod.ini
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh
CMD ["/start.sh"]
