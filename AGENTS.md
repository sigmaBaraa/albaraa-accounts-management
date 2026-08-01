# AGENTS.md

## Project purpose

This repository contains Albaraa Accounts Management System, a single-user Arabic RTL web application for managing the receipts, expenses, personal payments, reimbursements, and optional contracts of one construction finishing project.

## Non-negotiable product rules

- This application supports one project only.
- This application supports one user account only.
- There is no public registration.
- Contracts are optional.
- Categories are never required when entering an expense.
- Descriptions such as "سمنت", "كهربائي", or "بترول" are sufficient.
- Invoices and invoice images are out of scope.
- Floor-level tracking is out of scope.
- Multi-project support is out of scope.
- A separate audio recorder is out of scope.
- The user may use iPhone keyboard dictation in the AI text field.
- AI results must never be written to the database before explicit user confirmation.
- Every financial operation must store an editable occurred_at date and time.
- All monetary amounts are positive integer Yemeni rials.
- Never use floating-point arithmetic for money.
- Deleted records must use soft deletion and must be restorable.
- All totals must exclude soft-deleted records.
- Any edit, deletion, restoration, contract link, or contract unlink must immediately recalculate all affected totals.

## Accounting safety

- A contract payment is one expense only.
- Linking an expense to a contract must not duplicate it in total expenses.
- Personal-funded expenses count toward total project expenses but do not reduce available project funds.
- Reimbursements do not count as new project expenses.
- Reimbursements reduce both available project funds and the amount due to the user.
- Father's expenses always use project funds.
- Never infer an ambiguous monetary amount silently.
- Written summary lines such as "الإجمالي" or "المتبقي" are not transactions.
- AI output is untrusted input and must be schema validated.

## Engineering rules

- Keep domain calculations in dedicated services, not in controllers or Blade views.
- Use Form Request validation.
- Use database transactions for multi-record accounting operations.
- Add tests for every financial rule.
- Keep controllers small.
- Do not expose Gemini API keys to the browser.
- Do not commit .env files, credentials, database files, or secrets.
- Use CSRF protection, authentication middleware, login rate limiting, and secure session handling.
- Run Laravel Pint, PHPUnit, frontend build, and available end-to-end tests before completion.
- Do not claim completion while tests are failing.
- Do not add unrelated features.
