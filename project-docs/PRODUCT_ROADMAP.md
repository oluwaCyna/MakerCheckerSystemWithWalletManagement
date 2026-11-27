# Product Roadmap

The roadmap prioritizes trustworthy approvals and data integrity over adding more screens or integrations.

## Essential improvements

1. **Secure privileged account provisioning.** Remove fixed shared passwords and emailed passwords; use an account setup or password-reset flow. This prevents a known credential from becoming an administrative access path.
2. **Reconcile the current database safely.** Confirm the database's owner and retention needs, then align its schema with the migrations without losing existing data. The application cannot be reliably assessed or deployed while core migrations are pending.
3. **Make decisions safe and idempotent.** Require a pending state, prevent duplicate approval/rejection, and handle concurrent checkers safely.
4. **Protect wallet ownership and amounts.** Bind wallet creation to the authenticated maker and validate supported transaction types, positive amounts, and sufficient funds.
5. **Make wallet accounting auditable.** Identify the system pool explicitly and ensure all balance/status/activity changes commit together. Define a durable, append-only transaction record before treating the app as a financial system.
6. **Test business outcomes.** Verify approvals, rejections, balances, invalid inputs, access control, and retry/concurrency behavior with automated feature tests.

## Important product features

- Show a clear decision history with actor, timestamp, outcome, and reason.
- Let a maker correct and resubmit a rejected request while preserving the original decision history.
- Provide searchable/paginated review queues and actionable empty/error states.
- Give each user a transaction statement and a clear distinction between available and pending balances.
- Improve operational feedback when notification delivery fails, without undoing a committed approval.

## Advanced features

- Queue notification delivery with retries and observability after the core approval transaction commits.
- Add configurable approval limits or a second approval for high-value requests if the organisation's policy requires it.
- Export reconciled activity for finance operations, with authorization and audit logging.
- Add operational alerts and reconciliation reports for balance discrepancies.

## Future possibilities

- Multi-organisation tenancy and organisation-specific roles, limits, and approval policies.
- Integration with a real payment or bill-provider service, only after the ledger, idempotency, reconciliation, and compliance requirements are defined.
- Mobile or external API clients after a versioned API and token lifecycle are designed.

These are proposals, not commitments to add complexity. Each should be prioritized against real users' approval and accounting needs.

