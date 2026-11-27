# Implementation Plan

Tasks are ordered by risk and prerequisites. Database work that could affect existing data is explicitly blocked until the database target and backup are confirmed.

| ID | Task | Reason | Files/modules | Expected outcome and acceptance criteria | Dependencies | Priority | Complexity | Status |
|---|---|---|---|---|---|---|---|---|
| AUD-01 | Complete initial discovery and audit package | Establish a verified baseline before code changes | `project-docs/*` | Overview, audit, roadmap, plan, progress, and architecture decisions are present; baseline commands and limitations are recorded | None | HIGH | Medium | Complete |
| SEC-01 | Replace fixed privileged-account credentials | Prevent shared/default passwords from granting privileged access | Admin seeder, checker provisioning, notifications, auth tests, setup guide | New checker and fresh seeded admin accounts use reset links; no fixed password is assigned or emailed; provisioning is covered by regression tests. Existing accounts created by the old seeder are reset before deployment. | None | CRITICAL | Medium | Complete for new accounts; legacy reset outstanding |
| DB-01 | Reconcile the connected database and migrations safely | Core migrations are pending against existing tables | Database schema, migrations, deployment runbook | Owner/retention are confirmed; reconciliation is tested on an isolated target; application-required fields and tables are present without data loss | Target confirmation and safe isolated database | CRITICAL | Large | Blocked — no database command run against the possibly shared MySQL environment |
| TX-01 | Make transaction decisions idempotent and atomic | Prevent duplicate or partial wallet effects | Livewire decision action, application workflow/listener, transaction tests | Only pending requests transition; duplicate/concurrent decisions apply effects once; status, balances, and activity stay consistent | None | HIGH | Large | Complete; 63-test suite passes |
| SEC-02 | Validate amounts/types and enforce wallet ownership | Prevent unsafe values and cross-account wallet creation | Form Request/controller, wallet policy/controller, feature tests | Unsupported types and non-positive/invalid amounts are rejected; maker wallet creation is bound to the authenticated user | None | HIGH | Medium | Complete |
| DB-02 | Enforce wallet and pool identity invariants | Remove magic wallet ID and protect one-wallet-per-user intent | Wallet model/migration, pool provisioning, tests | System pool has an explicit stable identity; wallet cardinality is enforced; no hidden ID-order assumption remains | DB-01 | HIGH | Large | Implemented and SQLite-tested; MySQL application pending DB-01 |
| TEST-01 | Add financial workflow regression coverage | Validate critical transaction outcomes | PHPUnit feature tests | Approval/rejection, balance limits, duplicate attempts, access control, and insufficient-funds paths have meaningful tests | TX-01, SEC-02 | HIGH | Medium | Complete; 63 tests, 207 assertions pass |
| DOC-01 | Correct setup, test, and deployment documentation | Existing instructions are incomplete and partly inconsistent | `README.md`, `doc/*` | Setup and test steps match actual configuration; credentials, pool funding, and migration requirements are explicit | DB-01, SEC-01 | MEDIUM | Small | In progress; setup/testing guides updated, README/deployment guidance remain |

## Sequencing notes

- `DB-01` must be verified against an isolated/disposable database before applying migrations to the configured MySQL target. No migration was run during this work because the current environment may be shared.
- `TX-01`, `SEC-02`, and the SQLite migration path were tested using the isolated PHPUnit database.
- `SEC-02` was completed ahead of `TX-01` because its validation and ownership safeguards do not require a decision about the system pool or a change to the connected database.
- The dedicated system pool, zero-balance provisioning, out-of-band funding, and transfer directions are confirmed decisions. `DB-02` code is implemented, but deployment/application to MySQL remains pending.
- Do not add a payment-provider integration or multi-tenant infrastructure before the core accounting invariants are dependable.

