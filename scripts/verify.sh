#!/usr/bin/env bash
set -euo pipefail

./vendor/bin/pint --test
php artisan test

if [ -f package.json ]; then
  npm run build
fi

if [ -f playwright.config.js ] || [ -f playwright.config.ts ]; then
  npx playwright test
fi
