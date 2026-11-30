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
- **Migration considerations:** The original local MySQL schema was reset and seeded. The newer adjustment and movement migrations remain unapplied and require verification on MySQL.

## ADR-003 — Use a dedicated system pool wallet

- **Status:** Accepted and implemented; schema migration applied to the configured local MySQL database.
- **Decision:** Identify the system pool with the unique `system_key` value `system-pool`; the pool has a null `user_id` and starts at zero. Enforce one wallet per user and a unique system key.
- **Transfer rules:** Wallet credits debit the system pool and credit the maker. Wallet debits debit the maker and credit the pool. Legacy request types cannot be approved. Approval fails when the source wallet lacks sufficient funds or the destination would exceed the wallet balance limit.
- **Why:** A wallet ID is not a stable identity, and the system pool must not be conflated with an administrator's personal wallet.
- **Trade-offs:** External receipt verification and reconciliation require an operational process outside this application. Movement records are not an immutable accounting ledger.
- **Migration considerations:** A forward migration handles SQLite with a table rebuild and MySQL with explicit schema operations. The test suite validates SQLite, and the fresh MySQL migration succeeded on 2026-11-30. The database has since been seeded with one system pool row; its balance starts at zero and requires out-of-band funding.

## ADR-004 — Review externally received pool funding

- **Decision:** A checker records a unique external reference, amount and evidence notes after funds arrive externally. A different administrator approves or rejects the request. Approval atomically increases the pool and records the reviewer and a pool credit movement.
- **Limitations:** No bank connection, transfer, or automatic verification is provided. Paired wallet movements track internal transfers but do not constitute a complete double-entry ledger. Legacy requests remain visible but cannot be approved.
- **Migration considerations:** The new incremental migrations retain legacy transaction types and existing activity. Their SQLite path is tested; MySQL deployment and concurrency still need verification on a safe copy.

