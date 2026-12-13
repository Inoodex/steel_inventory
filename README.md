# Steel Inventory — Ship Steel Coils & Plates ERP

Industrial ERP and double-entry accounting system for steel mills, ship-breaking
re-rollers, plate stockists, and retail steel outlets. Built on **Laravel 11**
(PHP ^8.2) with MySQL, Blade + Bootstrap 5 frontend, mPDF reporting, and
Spatie RBAC (Super Admin / Employee / Sales Executive).

## Core modules

- **Procurement** — Mill lots (`LOT-YYYYMMDD-####`), batch purchases with
  proportional payment allocation, automatic coil registration, coil breakdown
  on edit with sold-weight protection.
- **Inventory** — Physical coil registry (`COIL-YYYYMMDD-####`) with fractional
  `remaining_weight` tracking, opening-stock onboarding, warehouse/yard stock.
- **Sales** — Lot/coil-picker sales builder with mandatory custom sizing,
  per-line profit vs acquisition rate, delivery/labour/scale charges billed to
  the invoice, vector PDF invoices.
- **Purchase returns** — Return-to-vendor debit notes with in-stock weight
  validation and `reduce_due` / `advance_credit` / cash / bank refund channels.
- **Payments & advances** — FIFO due settlement with discount support,
  customer/vendor advances, worker extra-charge payouts, balance transfers.
- **Retail shops** — POS sales, streamlined shop intake, shop returns and
  stock reports.
- **Accounts** — 5-class chart of accounts, journal vouchers (`JV-…`) with
  Storno reversal, general ledger, trial balance, P&L, balance sheet,
  cash flow, fiscal-year closing, party ledgers.
- **Reports** — All-in-one master transaction log, sales/purchase/lot/charges
  reports (HTML + PDF/CSV).

Full deep-dive: see **[ABOUT.md](ABOUT.md)**. Audit history: **[AUDIT.md](AUDIT.md)**.

## Setup

```bash
composer install
npm install
cp .env.example .env        # defaults: DB_DATABASE=steel_inventory (MySQL, root, no password)
php artisan key:generate
php artisan migrate         # see rules below before running
php artisan db:seed         # users, roles/permissions, chart of accounts
npm run build
php artisan serve           # http://127.0.0.1:8000 (or use Laragon)
```

Run tests (SQLite in-memory, does not touch your MySQL database):

```bash
php vendor/bin/phpunit      # 119 tests
```

## Project rules (`.agents/AGENTS.md`)

- **Never** run `migrate`, `migrate:fresh`, `migrate:rollback`, or `db:seed`
  against a real database without explicit permission.
- **Never** `git commit` / `git push` without explicit permission.
- PDFs go through `App\Services\PdfService` (mPDF standard in `AGENTS.md`).
- No breadcrumbs in views; table action dropdowns must use
  `data-bs-popper-config='{"strategy":"fixed"}'`; modals live outside tables.

## Access

Public registration is disabled. Roles are seeded (`Super Admin`, `Employee`,
`Sales Executive`); most routes are Super-Admin-only, Sales Executives land on
the sales module, Employees get the employee dashboard.
