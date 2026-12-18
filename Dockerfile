# One image for every process of the API: web (FrankenPHP serving public/), the queue worker and the scheduler.
# docker-compose.yml picks the process per service through docker/entrypoint.sh.
# FrankenPHP runs PHP in classic mode (like PHP-FPM, one request at a time per thread); the app does not use Octane.
FROM dunglas/frankenphp:1-php8.4-bookworm

COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer

# `composer check-platform-reqs --no-dev` needs only extensions the base image ships; these are for the runtime:
# opcache, pcntl (queue:work enforces --timeout), pdo_mysql (DB_CONNECTION=mysql), redis (REDIS_CLIENT=phpredis), zip.
RUN install-php-extensions opcache pcntl pdo_mysql redis zip \
    && apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/Caddyfile /etc/frankenphp/Caddyfile

WORKDIR /var/www/html

# Dependencies first, so a code-only change reuses this layer.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/app/private storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache /data/caddy /config/caddy \
    && chmod +x docker/entrypoint.sh

USER www-data

EXPOSE 8000

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["web"]
