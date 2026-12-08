#!/bin/bash

set -e

# Railpack may build Laravel config caches before Railway runtime variables
# are available. Clear them before any database operation.
php artisan optimize:clear

php scripts/railway-runtime-check.php

echo "Running database migrations..."
php artisan migrate --force

php artisan storage:link
php artisan optimize

echo "Starting Laravel server..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
