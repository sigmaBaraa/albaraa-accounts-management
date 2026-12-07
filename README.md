# Albaraa Accounts Management System

An Arabic RTL **Laravel 12** financial and contract-accounting web application designed for single-owner construction-finishing project tracking, featuring strict transaction validation, an immutable change audit log, Excel/CSV export, and optional AI-assisted smart transaction parsing (`Groq` with local deterministic fallback).

## Stack & Key Features

- **Backend & UI:** Laravel 12 (`PHP 8.2+`), Blade, Tailwind CSS 4, Alpine.js, Vite 7, SQLite / MySQL
- **Exports & Parsing:** `phpoffice/phpspreadsheet` for spreadsheet exports; optional `Groq` API integration (`AiTransactionParserService`) with deterministic local fallback
- **Accounting Integrity & Auditability:**
  - Single-owner initial setup (`SetupController`) that locks setup registration once the primary account is created
  - Transactional database writes (`DB::transaction`) and explicit `Rule::in` enum validation (`SmartInputController`, `StoreTransactionRequest`)
  - Dedicated `AuditLog` tracking before/after amounts across contract, transaction, and trash/restore operations
  - Session regeneration on login/logout (`AuthController`)
- **Automated Test Suite:** Feature and unit tests covering authentication, contracts, transactions, search/trash/exports, audit logs, and smart input parsing (`tests/Feature/*`, `tests/Unit/*`)

## Local Setup

1. **Install dependencies and initialize environment:**

   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. **Prepare SQLite database and run migrations:**

   ```bash
   touch database/database.sqlite
   php artisan migrate
   npm run build
   php artisan serve
   ```

   Open the app in your browser to create the initial single-owner account (setup closes automatically afterward).

3. **Run the test suite:**

   ```bash
   php artisan test
   ```

## License

Licensed under the [MIT License](LICENSE).
