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

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    export CACHE_STORE=file
    export SESSION_DRIVER=file
    export QUEUE_CONNECTION=sync
    echo "WARNING: SQLite writes are enabled, but container storage is ephemeral; data may be lost when this container is replaced or restarted." >&2
fi

php artisan config:clear

sed -i "s/^Listen [0-9][0-9]*$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9][0-9]*>/<VirtualHost *:$port>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force

if [ -n "${INITIAL_ADMIN_EMAIL:-}" ] && [ -n "${INITIAL_ADMIN_PASSWORD:-}" ]; then
    php artisan db:seed --class=DatabaseSeeder --force
fi

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    sqlite_database="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    if [ -f "$sqlite_database" ]; then
        chown www-data:www-data "$sqlite_database"
        chmod 0660 "$sqlite_database"
    fi
fi

exec "$@"
