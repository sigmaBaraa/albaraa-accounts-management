#!/usr/bin/env bash
set -euo pipefail

if [ ! -f artisan ]; then
  echo "Run this script from the Laravel project root."
  exit 1
fi

php artisan down --retry=60 || true

git fetch origin main
git reset --hard origin/main

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan storage:link || true
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan up
