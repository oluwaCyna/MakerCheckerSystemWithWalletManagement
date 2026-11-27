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

The seeder also creates the dedicated system pool wallet with a zero balance. Fund it through the approved out-of-band operational process before approving maker deposits; deposit approvals fail when the pool cannot cover the amount.

start the server
```bash
$ php artisan serve
$ npm run dev
```

