#!/bin/sh
set -eu

port="${PORT:-10000}"
case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a numeric TCP port." >&2
        exit 1
        ;;
esac
if [ "$port" -lt 1024 ] || [ "$port" -gt 65535 ]; then
    echo "PORT must be between 1024 and 65535." >&2
    exit 1
fi

if [ -n "${RAILWAY_ENVIRONMENT:-}" ] && [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    export CACHE_STORE=file
    export SESSION_DRIVER=file
    export QUEUE_CONNECTION=sync
    echo "WARNING: Railway is using SQLite. Configure Neon PostgreSQL before relying on database writes; SQLite data in this container is not durable." >&2
fi

sed -i "s/^Listen [0-9][0-9]*$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9][0-9]*>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force

if [ -n "${INITIAL_ADMIN_EMAIL:-}" ] && [ -n "${INITIAL_ADMIN_PASSWORD:-}" ]; then
    php artisan db:seed --class=DatabaseSeeder --force
fi

exec "$@"
