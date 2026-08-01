#!/usr/bin/env bash
set -euo pipefail

if [ ! -f artisan ]; then
  echo "Run this script from the Laravel project root."
  exit 1
fi

php artisan down --retry=60 || true

if [ -n "${RELEASE_ARCHIVE:-}" ]; then
  tmp_dir="$(mktemp -d)"
  tar -xzf "$RELEASE_ARCHIVE" -C "$tmp_dir"
  find . -mindepth 1 -maxdepth 1 \
    ! -name .env \
    ! -name database \
    ! -name storage \
    ! -name vendor \
    ! -name node_modules \
    -exec rm -rf {} +
  cp -a "$tmp_dir"/. .
  rm -rf "$tmp_dir"
else
  git fetch origin main
  git reset --hard origin/main
fi

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci
npm run build

php artisan migrate --force
php artisan storage:link || true
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

find . -type d -exec chmod 755 {} +
find . -type f -exec chmod 644 {} +
chmod +x scripts/*.sh
chown -R www-data:www-data storage bootstrap/cache database

php artisan up
