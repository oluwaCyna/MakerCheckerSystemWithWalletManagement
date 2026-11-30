# Local Setup

### Requirements
* PHP, MySQL, and Git

### Setup
clone the repository
```bash
$ git clone https://github.com/Dantown-Internship/backendtest.git
```

install dependencies
```bash
$ composer install
$ npm install
```

Then, create a `.env` file based on `.env.example`
```bash
$ cp .env.example .env
```

set up database
   - create a new database
   - fill the details in .env file

set up mail account
   - use mailtrap.io for local mailing
   - set up your smtp account
   - get the smtp info and fill the .env file

run migration and seeder
```bash
$ php artisan migrate
$ php artisan db:seed
```

On a fresh database, the seeder creates the administrator account and sends a one-time password setup link to its configured email address. Configure and verify mail delivery before seeding; use the link to choose the administrator password. Existing administrator accounts created by an earlier version should use the password-reset flow rather than a fixed seeded password.

The seeder also creates the dedicated system pool wallet with a zero balance. After funds are received outside the application, a checker records a funding request with the external reference and evidence or notes. An administrator independently verifies and approves it to increase the pool balance. This application neither transfers money nor verifies receipt automatically.

Makers request wallet credits (pool to maker) or wallet debits (maker to pool) with an internal reference and reason. A different checker or administrator reviews each request. Approval fails if the source balance is insufficient. Legacy consumer requests cannot be approved and can be rejected.

Either request can include one optional PDF, JPEG, PNG, GIF or WebP attachment up to 5 MB. Files are stored privately on the `local` disk and served only to authorized signed-in users; do not expose `storage/app/request-attachments` through a web server. Ensure PHP's `upload_max_filesize` and `post_max_size` allow the chosen file size, and back up the private storage directory along with the database. Attachments are supporting evidence, not proof of external payment.

For an existing installation, back up and review the target database before running the new incremental migrations with `php artisan migrate`. Do not use `migrate:fresh` unless deletion of all existing data is explicitly intended.

start the server
```bash
$ php artisan serve
$ npm run dev
```

