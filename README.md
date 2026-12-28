# StudentHub

StudentHub is a Laravel-based university management system with role-based portals, academic workflows, fee invoices, in-app notifications, and reporting.

## Requirements

- PHP 8.2 or newer with the extensions required by Laravel and PDO MySQL.
- Composer 2.
- MySQL 8.0+ (the dashboard's monthly registration query uses MySQL `DATE_FORMAT`).
- A web server or Laravel's local development server.
- A PayHere merchant account is required to accept real online payments; sandbox mode is the default.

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

4. For a brand-new database only, set `STUDENTHUB_ADMIN_PASSWORD` in `.env` to a unique password of at least 12 characters. The initial Super Admin email and name default to `superadmin@studenthub.com` and `Super Administrator`; they can be changed with `STUDENTHUB_ADMIN_EMAIL` and `STUDENTHUB_ADMIN_NAME`. If the email already exists, the seeder preserves that user's name, password, and status.

5. Run migrations and seed the roles, permissions, and initial Super Admin account:

   ```bash
   php artisan migrate --seed
   ```

`STUDENTHUB_ADMIN_PASSWORD` only creates the initial Super Admin; changing it does not change an existing user's database password. To intentionally sync a new password for an existing Super Admin, set `STUDENTHUB_ADMIN_EMAIL` to that account's existing email and a unique password of at least 12 characters, then run `php artisan config:clear` and `php artisan db:seed --class=SyncSuperAdminPasswordSeeder`.

`STUDENTHUB_ADMIN_ACCOUNT_PASSWORD` only creates the separate Admin account; changing it does not change an existing user's database password. To intentionally sync a new password for that existing Admin, set `STUDENTHUB_ADMIN_ACCOUNT_EMAIL` to the account's existing email and a unique password of at least 12 characters, then run `php artisan config:clear` and `php artisan db:seed --class=SyncAdminAccountPasswordSeeder`.

Demo accounts are not created by the normal seeding command. To create them for local testing, explicitly configure unique passwords for all demo account variables in `.env`, then run `php artisan db:seed --class=DemoUserSeeder`.

To create a separate Admin-role account, set `STUDENTHUB_ADMIN_ACCOUNT_NAME`, `STUDENTHUB_ADMIN_ACCOUNT_EMAIL`, and a unique `STUDENTHUB_ADMIN_ACCOUNT_PASSWORD` of at least 12 characters in `.env`, then run:

```bash
php artisan db:seed --class=InitialAdminAccountSeeder
```

This seeder only creates a new account; it will not change an existing account's password or role.

6. Start the local server:

   ```bash
   php artisan serve
   ```

   Open the local URL shown by Artisan.

## Student password reset emails

Students with active accounts can choose **Forgot Password?** on `/login`, enter their registered email address, and use the emailed link to set a new password. The reset flow uses Laravel's built-in password broker and reset-token table.

When an administrator approves a student account, StudentHub also emails an approval notice with a sign-in link. If delivery fails, the account remains approved, the administrator sees a warning, and can resend the notice from **Student Account Approvals** after correcting SMTP settings.

The example environment uses `MAIL_MAILER=log`, so password-reset and approval messages are written to `storage/logs/laravel.log` during local development instead of being delivered. To send real email, configure your provider's SMTP values in `.env`:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD="your-smtp-password"
MAIL_FROM_ADDRESS=your-verified-sender@example.com
MAIL_FROM_NAME="${APP_NAME}"
```

Use the SMTP host, port, credentials, and verified sender address provided by your email provider. With port `587`, leave `MAIL_SCHEME=null` and Laravel uses SMTP with STARTTLS; for implicit TLS on port `465`, use `MAIL_SCHEME=smtps`. Keep these values in `.env`; never commit credentials. Clear cached configuration after changing mail settings with `php artisan config:clear`.

## Fee payments

Set `PAYHERE_MODE=sandbox` for testing, then provide `PAYHERE_MERCHANT_ID` and `PAYHERE_MERCHANT_SECRET` in the server's `.env`. For production, switch to `PAYHERE_MODE=live` and configure `PAYHERE_NOTIFY_URL` to the public HTTPS address of `/payments/payhere/notify`. PayHere must be able to reach that endpoint; the application verifies the callback signature and invoice amount before recording a payment. Never expose or commit merchant credentials.

Student contact details (email, phone, and address) must be present before starting checkout. Fee reports export as CSV (Excel-compatible); report pages can be printed and saved as PDF from the browser.

Learning Resources lets assigned lecturers publish PDF, Word, Excel, and image uploads or HTTPS links to course offerings. Files are stored on Laravel's private local disk and downloaded only by enrolled students or authorized staff. File uploads are limited to 20 MB.

## Frontend assets

- Shared stylesheets and scripts are stored under `public/assets/css/shared` and `public/assets/js/shared`.
- Page-specific assets follow the Blade view path under `public/assets/pages` (for example, `pages/quizzes/create/js`). Add `css`, `js`, or `images` subfolders only when that page has assets of that type.
- Shared authentication styles are in `public/assets/css/shared/auth.css`; the login page's script and hero image are grouped under `public/assets/pages/auth/login`.
- General images are stored under `public/assets/images`.
- Vite source entry points remain under `resources/css` and `resources/js`, as configured in `vite.config.js`.
- Bootstrap vendor files remain grouped under `public/assets/bootstrap-5.3.9-dist`.

Chart.js and SweetAlert2 are loaded from public CDNs, so those features need an internet connection in the browser. SweetAlert2 presents shared success, error, and validation feedback, plus confirmation dialogs for consequential actions; existing inline alerts remain as a fallback if the CDN is unavailable.

## Testing

Run the application test suite with:

```bash
php artisan test
```

The PHPUnit environment uses an in-memory SQLite database. Ensure your PHP installation has the PDO SQLite extension enabled to run the tests.

## Current implementation notes

- One user account can be linked to a student profile and can hold multiple roles.
- Super Admin, Admin, HOD, Lecturer, and Student roles have permission-aware portal navigation.
- Only Super Admin can manage role permissions; Admin retains its other assigned permissions without role/permission administration access.
- Lecturers can create multiple-choice, true/false, and essay quizzes for assigned offerings; published quizzes are scoped to enrolled students.
- Course catalogues, degree-program links, term-based course offerings, lecturer assignments, student enrollment, attendance, quizzes, examinations/results, and timetables are implemented.
- Student accounts see only their own enrollments, attendance, quiz attempts/results, examination results, fees, and targeted notifications. Quiz and exam notices are sent to enrolled students.
- Students can register through `/student/register` and choose their own password; accounts remain pending until an administrator approves them from “Student Account Approvals”. Approval sends a sign-in email, and administrators can resend it for active student accounts. Accounts created by administrators receive a time-limited password setup link when approved. Active students can also request a password reset link by email from the login page; configure SMTP as described above for delivery.
- Administrators can create Lecturer and HOD accounts from “Staff Accounts”. Staff receive a time-limited password setup link by email and use `/login` to reach the staff portal. Administrators can resend setup links until setup is complete; staff can request later password resets themselves using “Forgot Password?” on the login page. HOD accounts can be assigned to a department; HOD reports and academic data are scoped to that department.
- Examination results include percentage, letter grade, and grade points using the configurable scale in `config/academic.php`; student GPA is credit-weighted across published examination results.
- Fee invoices and PayHere checkout use LKR by default. Payment state changes only after a signature-verified callback.
- Reports include enrollment, attendance, published results, and (for finance-authorized users) fee balances. CSV exports are available; PDF output uses the browser's print-to-PDF function.
- Lecturer academic views and reports are limited to assigned course offerings. HOD academic views and reports are scoped to the department assigned to the HOD account.
- The global admin dashboard requires an active Super Admin or Admin role as well as its route permissions.
- Student registration numbers have a database-level unique index. If an existing database has duplicate `reg_no` values, resolve them before running migrations.
- Withdrawn and graduated student records are read-only; withdrawal retains the student and academic record while deactivating the linked user account.
- Production readiness still requires real PayHere credentials and a publicly reachable HTTPS notification URL, plus deployment-specific security, backup, monitoring, and user-acceptance testing.
- Existing legacy student columns (`name`, `email`, `Address`, and `Age`) have been retained to avoid breaking current data. A future migration should consolidate these fields after legacy data has been checked and migrated.

## Security

Never commit `.env`, credentials, database dumps, or the `.git` directory into a source ZIP. Keep production `APP_DEBUG=false`, use strong account passwords, and configure HTTPS before deployment.
