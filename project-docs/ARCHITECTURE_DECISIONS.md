# Architecture Decisions

## ADR-001 — Retain the Laravel monolith and current web UI

- **Status:** Accepted for the current scope
- **Original approach:** Laravel 10 with Breeze authentication, server-rendered Blade pages, Livewire interactions, and a relational database.
- **Decision:** Keep the existing Laravel application and its Blade/Livewire user experience. Organize transaction and wallet behavior around clear application operations and existing framework conventions rather than introducing a new framework or service architecture.
- **Why:** The current product is a focused internal approval workflow, and the existing stack already supports its users, routes, forms, and persistence. A rewrite or microservice split would add operational cost without solving the immediate security and data-integrity defects.
- **Trade-offs:** Core workflow code still needs clearer boundaries and tests. Retaining the stack does not imply the current implementation is safe or production-ready.
- **Migration considerations:** No framework or dependency migration is proposed. Changes should be incremental and preserve existing routes/UI where feasible.

## ADR-002 — Treat wallet decisions as a consistency boundary

- **Status:** Accepted and implemented
- **Original approach:** A post-update listener performs user/pool balance changes and activity/notification side effects after a transaction status change.
- **Decision:** Approval/rejection reloads and locks the transaction, requires it to remain pending, and applies status, balance changes, and activity creation in one database transaction. Notifications are sent only after the transaction commits.
- **Why:** Status changes and wallet balances represent one business decision; partial or repeated effects would corrupt the financial state.
- **Trade-offs:** A stricter operation needs explicit concurrency behavior and additional tests. Notifications may arrive after the database commit rather than being part of the database transaction.
- **Migration considerations:** The implementation is covered by the isolated PHPUnit SQLite database. The connected MySQL schema remains unreconciled and unchanged.

## ADR-003 — Use a dedicated system pool wallet

- **Status:** Accepted and implemented; schema migration applied to the configured local MySQL database.
- **Decision:** Identify the system pool with the unique `system_key` value `system-pool`; the pool has a null `user_id` and starts at zero. Enforce one wallet per user and a unique system key. Fund the pool out of band.
- **Transfer rules:** Deposits debit the system pool and credit the maker. All other supported transaction types debit the maker and credit the pool. Approval fails when the source wallet lacks sufficient funds or the destination would exceed the wallet balance limit.
- **Why:** A wallet ID is not a stable identity, and the system pool must not be conflated with an administrator's personal wallet.
- **Trade-offs:** Pool funding and reconciliation require an operational process outside this application. The current schema still has no immutable transaction ledger.
- **Migration considerations:** A forward migration handles SQLite with a table rebuild and MySQL with explicit schema operations. The test suite validates SQLite, and the fresh MySQL migration succeeded on 2026-11-30. The database has since been seeded with one system pool row; its balance starts at zero and requires out-of-band funding.

