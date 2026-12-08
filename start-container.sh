#!/bin/bash

set -eu

# Railpack may cache Laravel configuration during the build. Re-read Railway
# variables before validating the DB target or running any migrations.
php artisan config:clear
php scripts/railway-runtime-check.php

echo "Running database migrations..."
php artisan migrate --force

php artisan optimize

echo "Starting Laravel server..."
exec docker-php-entrypoint --config /Caddyfile --adapter caddyfile
