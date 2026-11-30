# Testing

The PHPUnit configuration uses an in-memory SQLite database, array mail/cache/session drivers, and a synchronous queue. You do not need to start the web server or configure a separate test database to run the suite.

Ensure the testing environment has an application encryption key configured. Do not copy a production key into test configuration.

The feature suite covers wallet credit/debit approvals, pool-funding roles and decisions, movement records, replay protection, validation, insufficient funds, and SQLite migration preservation. SQLite tests do not establish MySQL concurrency behavior or verify external payments.

Company tests cover company registration, team invitation permissions, company-scoped balances and references, and cross-company access to reviews and attachments. They run in SQLite and do not replace production security or MySQL concurrency testing.

Attachment tests cover uploads, file limits, private viewing, and unauthorized access using fake local storage.

Run the test suite with:

```bash
php artisan test
```