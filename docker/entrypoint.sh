#!/bin/sh
set -e

cd /app

mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    tests/k6/data

chown -R www-data:www-data storage bootstrap/cache tests/k6/data

echo "Menunggu MySQL (${DB_HOST:-db}:${DB_PORT:-3306}) siap..."
until nc -z "${DB_HOST:-db}" "${DB_PORT:-3306}"; do
    sleep 1
done

echo "Menunggu Redis (${REDIS_HOST:-redis}:${REDIS_PORT:-6379}) siap..."
until nc -z "${REDIS_HOST:-redis}" "${REDIS_PORT:-6379}"; do
    sleep 1
done

if [ ! -f .env ]; then
    if [ -f .env.example ]; then
        cp .env.example .env
    else
        touch .env
    fi
fi

if [ -z "${APP_KEY}" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

rm -f bootstrap/cache/*.php
php artisan package:discover --ansi --no-interaction || true
php artisan migrate --force --no-interaction
php artisan storage:link --force || true
php artisan optimize

exec "$@"
