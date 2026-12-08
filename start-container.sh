#!/bin/bash

set -e

# Railpack builds Laravel config caches before Railway runtime variables are
# available. Clear them here so migrations and web requests use live variables.
php artisan optimize:clear

if [ "$RAILPACK_SKIP_MIGRATIONS" != "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force
fi

php artisan storage:link
php artisan optimize

echo "Starting Laravel server..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
