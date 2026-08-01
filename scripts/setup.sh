#!/usr/bin/env bash
set -euo pipefail

command -v php >/dev/null || { echo "PHP is required"; exit 1; }
command -v composer >/dev/null || { echo "Composer is required"; exit 1; }
command -v node >/dev/null || { echo "Node.js is required"; exit 1; }
command -v npm >/dev/null || { echo "npm is required"; exit 1; }

composer install
npm install

if [ ! -f .env ]; then
  cp .env.example .env
fi

if grep -q '^DB_CONNECTION=sqlite' .env; then
  mkdir -p database
  touch database/database.sqlite
fi

php artisan key:generate --force
php artisan migrate --force
npm run build

echo "Run: php artisan serve"
echo "Then open the shown local URL and create the first user."
