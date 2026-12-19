#!/bin/sh
# Starts one process of the API: web, worker or scheduler. Configuration comes from the container environment
# (in compose, env_file loads .env next to docker-compose.yml).
set -e

case "$1" in
    web)
        php artisan optimize
        # Only the web service migrates, so a deploy runs migrations once.
        if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
            php artisan migrate --force
            php artisan auth:sync-roles
        fi
        exec frankenphp run --config /etc/frankenphp/Caddyfile
        ;;
    worker)
        php artisan optimize
        shift
        exec php artisan queue:work "$@"
        ;;
    scheduler)
        php artisan optimize
        # A deploy can stop the previous scheduler mid-task; its withoutOverlapping() lock would then skip
        # that task until the lock expires, so clear the locks (there is one scheduler) before starting.
        php artisan schedule:clear-cache
        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
