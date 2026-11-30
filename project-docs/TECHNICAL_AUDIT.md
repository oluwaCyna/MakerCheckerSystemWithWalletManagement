# Technical Audit

## Scope and evidence

This initial audit covered repository documentation, application routes and primary workflows, database migrations/schema, seeders, tests, and build/test configuration. Vendor code, generated assets, and secret values in local environment files were excluded.

The findings below retain the original audit context. Subsequent wallet-adjustment and pool-funding changes are summarized in the progress and architecture decision records; the newest migrations have not yet been applied to the connected MySQL database.

Findings combine source inspection with local tooling. The currently connected database was inspected read-only; its environment and production status are unknown. No migrations or database writes were run.

## Findings

### AUD-01 — Connected database is out of sync with application migrations

- **Priority:** CRITICAL
- **Affected areas:** `database/migrations/2024_07_15_162153_create_transactions_table.php`, `database/migrations/2024_07_15_162203_create_wallets_table.php`, `database/migrations/2024_07_15_165525_create_transaction_activities_table.php`
- **Description:** `php artisan migrate:status` reports the transaction, wallet, and activity migrations as pending. The read-only schema inspection nevertheless finds existing transaction and wallet tables with only a subset of the fields defined by the migrations. The current schema therefore cannot be assumed to match what the application expects.
- **Why it matters:** Running the pending create-table migrations against a database that already has these tables may fail or require a carefully reviewed reconciliation. The app can also fail when code reads fields or relations absent from the connected schema.
- **Recommended solution:** Confirm which database this is and whether its data must be retained. Take a verified backup, compare the actual schema to migration intent, then create a reviewed forward-only reconciliation plan and test it on a copy first. Do not run migrations against this database until the target and backup are confirmed.
- **Status:** Resolved for the confirmed disposable local database on 2026-11-30. `migrate:fresh` dropped and rebuilt it from the migration chain; migration status and the resulting wallet indexes/foreign key were verified. No seeders were run.

### AUD-02 — Fixed credentials are used for privileged accounts

- **Priority:** CRITICAL
- **Affected files:** `database/seeders/AdminSeeder.php`; `app/Http/Controllers/Admin/UserController.php`; `app/Notifications/NewCheckerAccountCreated.php`
- **Description:** The admin seeder assigns a literal default password. Checker creation also assigns a fixed password and includes it in an email. No forced password change was established in the inspected flows.
- **Why it matters:** Anyone who knows or obtains these shared credentials may gain privileged access when the seeder or account-creation workflow is used outside a disposable local environment.
- **Recommended solution:** Replace shared passwords with a secure setup/reset flow. Make any development-only seeded administrator explicit and non-production-safe, and cover provisioning with tests.
- **Status:** Partially resolved on 2026-11-27. Newly created checkers and administrators receive Laravel password-reset links, and the seeder is idempotent. Existing administrator records from the old seeder are not rotated automatically; issue a reset link before deployment.

### AUD-03 — Approval can be replayed and apply balance effects repeatedly

- **Priority:** HIGH
- **Affected files:** `app/Livewire/Admin/TransactionHistory.php`; `app/Providers/PerformPostTransactionUpdatedTasks.php`
- **Description:** The server-side decision action authorizes and changes status but does not require the current status to be pending. The post-update listener applies balance changes whenever it receives an approved event. The UI hiding controls for completed requests is not a server-side state guard.
- **Why it matters:** Repeated or concurrent decisions can apply the same financial effect more than once.
- **Recommended solution:** Make the state transition conditional and idempotent, serialize concurrent updates, and add tests for repeated and concurrent approval/rejection attempts.
- **Status:** Resolved in the application workflow. The listener locks and reloads the transaction, rejects decisions unless it is pending, and covers sequential duplicate approval with a feature test. Concurrent MySQL behavior has not been stress-tested.

### AUD-04 — Transaction input is not constrained to safe business values

- **Priority:** HIGH
- **Affected file:** `app/Http/Controllers/User/TransactionController.php`
- **Description:** The controller validates `type` as a required string and `amount` as required numeric input. The inspected validation does not restrict type to supported values or require a positive amount. The transaction migration uses a constrained type column and decimal amount.
- **Why it matters:** Invalid, zero, or negative amounts and unsupported types can reach the persistence/business-logic boundary or cause inconsistent behavior across database engines.
- **Recommended solution:** Validate supported transaction types and a positive amount with the intended precision/limits; reject malformed values before persistence. Add boundary tests.
- **Status:** Resolved on 2026-11-27 for request validation. Supported types, positive amounts, decimal precision, and the schema's numeric ceiling are enforced by a Form Request with feature tests.

### AUD-05 — Wallet creation accepts a client-selected user ID

- **Priority:** HIGH
- **Affected files:** `app/Http/Controllers/User/WalletController.php`; `app/Policies/WalletPolicy.php`
- **Description:** The wallet-creation controller selects the user from a submitted ID. The policy's create permission checks the maker role but does not bind the operation to the authenticated user. The normal form submits the current user's ID, but that is not a server-side ownership guarantee.
- **Why it matters:** A crafted request may target another account or create wallets with unintended ownership.
- **Recommended solution:** Derive the wallet owner from the authenticated user or authorize an explicit owner against the current user. Add a test proving a maker cannot create a wallet for another user.
- **Status:** Resolved on 2026-11-27. Wallet creation now uses the authenticated maker; the submitted owner ID was removed from the form and a forged-ID feature test was added.

### AUD-06 — System pool identity depends on wallet ID 1

- **Priority:** HIGH
- **Affected files:** `app/Providers/PerformPostTransactionUpdatedTasks.php`; `app/Livewire/Admin/Balance.php`; `database/seeders/AdminSeeder.php`
- **Description:** Balance updates and the administration dashboard look up wallet ID `1`. The admin seeder creates an administrator wallet but does not guarantee that it is always ID 1 or establish it as a distinct system wallet.
- **Why it matters:** The wrong wallet may be treated as the pool, or the lookup may fail after data changes or on a fresh/nonstandard database.
- **Recommended solution:** Define an explicit, validated system-wallet identity and provision it deterministically. Keep this identity separate from assumptions about user-created wallet ordering.
- **Status:** Resolved in code and schema with a dedicated `system_key` identity, idempotent zero-balance seeding, and a dashboard lookup by key. The migration is applied, and read-only verification confirmed one system pool row; out-of-band funding remains necessary.

### AUD-07 — Financial side effects are not demonstrated to be atomic

- **Priority:** HIGH
- **Affected files:** `app/Providers/PerformPostTransactionUpdatedTasks.php`
- **Description:** Approval updates user and pool balances and records activity in the same post-update workflow, but the inspected listener does not establish an explicit transaction/locking boundary covering these writes.
- **Why it matters:** A failure between writes can leave transaction status, balances, and activity inconsistent; concurrent approvals can race.
- **Recommended solution:** Put the decision and balance mutations behind a single transaction-safe application operation, lock the relevant records, and ensure notifications are only sent after successful commit.
- **Status:** Resolved in code. The transaction state, wallet balances, and activity are written atomically; notifications are sent after the transaction commits. The MySQL schema is migrated, but transaction contention has not been stress-tested there.

### AUD-08 — Debit processing has no visible sufficient-funds guard

- **Priority:** MEDIUM
- **Affected file:** `app/Providers/PerformPostTransactionUpdatedTasks.php`
- **Description:** Non-deposit transaction types subtract from the user and pool balances. No sufficient-balance check is visible in the inspected listener.
- **Why it matters:** A user or pool may become negative unless another verified layer prevents it.
- **Recommended solution:** Define and enforce balance invariants within the same locked transaction as the debit. Add insufficient-funds tests.
- **Status:** Resolved in code and covered for insufficient pool deposits and insufficient maker service-transaction balances. The resulting validation message is now rendered in the Livewire approval modal.

### AUD-09 — One-wallet-per-user is not enforced by the schema

- **Priority:** MEDIUM
- **Affected file:** `database/migrations/2024_07_15_162203_create_wallets_table.php`
- **Description:** The wallet migration has a user foreign key but no unique constraint on `user_id`.
- **Why it matters:** Concurrent or repeated creation may produce multiple wallets for one user if application-level checks are bypassed or race.
- **Recommended solution:** Confirm the intended cardinality, clean up duplicates if any, then add a unique constraint through a reviewed migration.
- **Status:** The migration checks for duplicate owners and adds unique wallet-owner and system-key constraints. The fresh MySQL migration succeeded, and both unique indexes were verified.

### AUD-10 — Important business outcomes are under-tested

- **Priority:** MEDIUM
- **Affected areas:** `tests/Feature/Admin/TransactionTest.php`; `tests/Feature/Checker/TransactionTest.php`; transaction workflow tests
- **Description:** Existing transaction tests cover access and dashboard/button visibility, but the inspected checker/admin tests do not verify resulting user/pool balances, atomicity, rejection behavior, duplicate approval, or insufficient funds.
- **Why it matters:** The highest-risk business behavior can regress without the suite detecting it.
- **Recommended solution:** Add focused feature tests for valid approval, rejection, duplicate/concurrent decisions, invalid amounts/types, ownership, and balance boundaries.
- **Status:** Approval/rejection balance effects, sequential duplicate approval, and insufficient-funds paths are covered. Real concurrent database behavior remains untested.

### AUD-12 — Approval failures were not visible, and Alpine initialized twice

- **Priority:** MEDIUM
- **Affected areas:** `app/Livewire/Admin/TransactionHistory.php`; `resources/views/livewire/admin/transaction-history.blade.php`; `resources/js/app.js`; `resources/views/layouts/app.blade.php`
- **Description:** A read-only check found one pending deposit and a system-pool balance of `0.00`, so the approval listener correctly rejected the transaction for insufficient pool funds. The Livewire component accumulated the validation error, but its Blade view did not render the error bag. Browser logs also showed duplicate Alpine initialization: the application bundle started Alpine explicitly while Livewire 3 provides its own Alpine runtime.
- **Why it matters:** The checker could not distinguish a valid business-rule rejection from a broken action, while duplicate Alpine instances could interfere with modal interactions.
- **Resolution:** Render Livewire errors as an accessible alert in the confirmation modal, clear stale errors when starting/closing an action, and use Livewire's Alpine runtime instead of starting another copy. A feature test asserts the insufficient-funds message is visible.

### AUD-11 — Setup and test instructions do not fully match the repository

- **Priority:** LOW
- **Affected files:** `README.md`; `doc/local-setup.md`; `doc/testing.md`; `phpunit.xml`
- **Description:** The README is the original technical-test brief rather than an application guide. At audit time, the testing guide said the app must be running, while PHPUnit configures an in-memory SQLite database; the local setup guide also listed fixed admin credentials. The setup and test guides have since been updated for reset-link onboarding and the test configuration. The README and migration/deployment guidance still need a later documentation pass.
- **Why it matters:** Contributors can follow inaccurate steps or mistake a known development credential for a safe deployment practice.
- **Recommended solution:** Update setup/testing documentation after the database and credential workflows are resolved; remove or clearly constrain fixed credential examples.
- **Status:** Partially resolved on 2026-11-27; setup and testing guides now document the system pool behavior. The main README and deployment/migration guidance remain incomplete.

## Verification performed

- `php artisan test --compact` initially failed because the active test environment had no application encryption key. With an ephemeral `APP_KEY` supplied only to the command process, all **53 tests passed (144 assertions)**.
- After SEC-01, `tests/Feature/Admin/UserListTest.php` passed (**4 tests, 17 assertions**) and the full suite passed (**54 tests, 153 assertions**) with the same ephemeral test-only key.
- After SEC-02, the wallet/transaction feature files passed (**11 tests, 37 assertions**) and the full suite passed (**58 tests, 169 assertions**) with the same ephemeral test-only key.
- After the transaction/pool milestone, the targeted transaction and wallet feature files passed (**16 tests, 75 assertions**); the full PHPUnit suite passed (**63 tests, 210 assertions**) with an ephemeral `APP_KEY` supplied only to the test process.
- After the approval-error fix, `tests/Feature/Livewire/TransactionHistoryTest.php` passed (**8 tests, 53 assertions**). `vendor/bin/pint --dirty`, `npm run build`, and `git diff --check` passed. The SQLite schema migration path ran as part of the in-memory PHPUnit migrations.
- On 2026-11-30, `php artisan migrate:fresh --no-interaction` completed against the confirmed disposable local MySQL database. `migrate:status` reports every migration as applied; the `wallets` table has the unique `user_id` and `system_key` indexes and the expected cascading user foreign key.
- After the user seeded the database, a read-only count confirmed one administrator, two wallets, and exactly one system pool wallet. The configured mail delivery and receipt of the password setup link remain unverified.
- `npm run build` succeeded. Vite emitted a warning that `caniuse-lite` is outdated.
- `php artisan migrate:status --no-interaction` showed the three product migrations as pending. No migration was executed.
- The connected database schema and application routes were read without modifying data.

## Assessment limitations

This is an implementation audit, not a penetration test or production-readiness certification. Deployment status and actual mail delivery were not verified. The local `.env` and `.env.testing` contents were not inspected. Concurrent MySQL locking behavior remains untested. The database was reset only after the user confirmed it was disposable; never repeat that operation against persistent/shared data.

