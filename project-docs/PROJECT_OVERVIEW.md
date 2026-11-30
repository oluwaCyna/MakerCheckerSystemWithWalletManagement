# Project Overview

## What the application does

MakerCheckerSystem is a small internal approval application for wallet-backed transactions. Makers create a transaction request, and a checker or administrator can approve or reject it. Approval updates wallet balances and transaction activity; the application also sends email notifications for transaction decisions.

The workflow is for internal wallet adjustments, not consumer deposits or service purchases. This is a technical-test implementation, not a payment processor or complete accounting platform.

## Intended audience and real-world use

The workflow targets organisations that need a second person to review internal disbursement or wallet adjustments. Multiple companies can register separate workspaces.

For real financial use, the application would first need reliable account provisioning, explicit wallet ownership and pool identity, atomic/idempotent balance changes, a durable transaction ledger, operational monitoring, and a verified deployment/database migration process.

## Current functionality

- Public registration creates a company and its administrator; Breeze supplies authentication and profile flows. Each user belongs to one company.
- Makers can create a wallet and submit wallet credit or debit requests, including an internal reference and reason.
- Makers can view their own paginated transaction history.
- Checker and administrator accounts share an administration dashboard and can review transaction activity.
- Administrators can create makers and checkers; checkers can create makers. New team members receive password setup links.
- Each company has a separate pool, team, requests, funding, activity and attachments.
- Checkers record funding already received externally; administrators independently review it. The application does not transfer or verify external funds.
- Wallet adjustment and pool funding requests can include one optional private PDF or image attachment for review.
- Approved adjustments record two wallet movements; approved pool funding records a pool credit.
- Approval/rejection activity is recorded, and decision emails are sent by application notifications.
- The application has a small `/api/user` endpoint; the main product workflows are server-rendered web pages and Livewire components.

## Technology stack

- PHP 8.2.4; Laravel 10.50.5.
- Laravel Breeze authentication, Livewire 3.5.4, Blade, Alpine.js, and Tailwind CSS 3.
- MySQL is the currently reported default database engine; PHPUnit 10 and Vite are used for testing and frontend assets.
- Composer and npm manage PHP and frontend dependencies.

Versions above were reported by the local Laravel application tooling during this audit; `composer.json` declares compatible version ranges rather than these exact installed versions.

## Architecture and major components

- `routes/web.php` defines authentication, maker, checker, and administrator web routes.
- Controllers handle registration, transaction creation, wallet creation, and checker-account creation.
- Eloquent models represent users, wallets, transactions, and transaction activity.
- Blade dashboards and Livewire components display and operate the maker and checker workflows.
- An application event listener handles post-transaction side effects, including balance updates, activity records, and notifications.
- Migrations define the intended schema; company registration provisions the initial administrator and pool.

## Current limitations

- The new company schema assumes an empty database. Existing installations need a separately designed data migration; MySQL deployment and concurrency are unverified.
- Newly provisioned privileged accounts receive a password setup link; administrator records created by the old seeder must still be reset before deployment.
- Wallet movements are not an immutable, complete double-entry accounting ledger. Existing transactions do not gain historical movements.
- External receipt verification, reconciliation, monitoring, notification delivery, and concurrent MySQL behavior require operational validation.
- The README and deployment guidance still need a documentation pass.

## Potential

The application can grow into a focused internal maker-checker workflow for controlled approvals and account adjustments. It should not be presented as production-ready money movement until the critical security, data-integrity, database-state, and operational gaps in the audit are resolved.

