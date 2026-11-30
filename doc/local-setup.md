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

Generate an application key and run migrations against the new, empty database:
```bash
$ php artisan key:generate
$ php artisan migrate
```

Register a company workspace through the registration page. The person registering becomes its administrator and must verify their email. The administrator can invite makers and checkers; checkers can invite makers. Invited users receive a password setup link and must verify their email after signing in. Configure mail delivery before testing these flows. The default database seeder does not create an administrator.

Each company starts with a separate zero-balance pool. After funds are received outside the application, a checker records a funding request with the external reference and evidence or notes. An administrator independently verifies and approves it to increase that company's pool balance. This application neither transfers money nor verifies receipt automatically.

Makers request wallet credits (pool to maker) or wallet debits (maker to pool) with an internal reference and reason. A different checker or administrator reviews each request. Approval fails if the source balance is insufficient. Legacy consumer requests cannot be approved and can be rejected.

Either request can include one optional PDF, JPEG, PNG, GIF or WebP attachment up to 5 MB. Files are stored privately on the `local` disk and served only to authorized signed-in users; do not expose `storage/app/request-attachments` through a web server. Ensure PHP's `upload_max_filesize` and `post_max_size` allow the chosen file size, and back up the private storage directory along with the database. Attachments are supporting evidence, not proof of external payment.

The company schema assumes a new development database and changes earlier migrations. It cannot upgrade an existing installation: the new company migration stops if a users table already exists. Use a separate empty database; preserving existing data requires a separately designed migration. Do not use `migrate:fresh` unless deletion of all existing data is explicitly approved.

start the server
```bash
$ php artisan serve
$ npm run dev
```

