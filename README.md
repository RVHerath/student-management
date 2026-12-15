# StudentHub

StudentHub is a Laravel-based student and university management system. The current implementation includes authentication, role/permission foundations, student registration and management, and admin analytics. Additional academic modules are planned and are not yet implemented.

## Requirements

- PHP 8.2 or newer with the extensions required by Laravel and PDO MySQL.
- Composer 2.
- MySQL 8.0+ (the dashboard's monthly registration query uses MySQL `DATE_FORMAT`).
- A web server or Laravel's local development server.

## Local setup

1. Install PHP dependencies:

   ```bash
   composer install
   ```

2. Create your local environment file and application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   On Windows PowerShell, use `Copy-Item .env.example .env` instead of `cp`.

3. Create the MySQL database configured in `DB_DATABASE` (the default is `studenthub`), then update `.env` with your database name, username, and password. Do not commit `.env`.

4. For a brand-new database only, set `STUDENTHUB_ADMIN_PASSWORD` in `.env` to a strong password of at least 12 characters. The initial admin email and name default to `admin@studenthub.com` and `Administrator`; they can be changed with `STUDENTHUB_ADMIN_EMAIL` and `STUDENTHUB_ADMIN_NAME`. If the admin email already exists, the seeder preserves that user's name, password, and status.

5. Run migrations and seed the roles, permissions, and initial Super Admin role assignment:

   ```bash
   php artisan migrate --seed
   ```

6. Start the local server:

   ```bash
   php artisan serve
   ```

   Open the local URL shown by Artisan.

## Frontend assets

Bootstrap is included locally under `public/assets/bootstrap-5.3.9-dist`. Dashboard theme, analytics, and student action scripts are stored under `public/assets/js`. Chart.js and SweetAlert2 are currently loaded from their public CDNs, so those features need an internet connection in the browser.

## Testing

Run the application test suite with:

```bash
php artisan test
```

The PHPUnit environment uses an in-memory SQLite database. Ensure your PHP installation has the PDO SQLite extension enabled to run the tests.

## Current implementation notes

- One user account can be linked to a student profile and can hold multiple roles.
- Student-only accounts are directed to a personal portal that displays only their own profile.
- HOD and Lecturer accounts are directed to a staff landing page. Global student data and unscoped student management are admin-only until department and course-offering scopes are implemented.
- The global admin dashboard requires an active Super Admin or Admin role as well as its route permissions.
- Student registration numbers have a database-level unique index. If an existing database has duplicate `reg_no` values, resolve them before running migrations.
- Withdrawn and graduated student records are read-only; withdrawal retains the student and academic record while deactivating the linked user account.
- Department-scoped HOD access, lecturer-assignment scopes, user activation screens, and the remaining academic modules still need implementation before production use.
- Existing legacy student columns (`name`, `email`, `Address`, and `Age`) have been retained to avoid breaking current data. A future migration should consolidate these fields after legacy data has been checked and migrated.

## Security

Never commit `.env`, credentials, database dumps, or the `.git` directory into a source ZIP. Keep production `APP_DEBUG=false`, use strong account passwords, and configure HTTPS before deployment.
