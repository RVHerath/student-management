# Project Structure

## Project type
- Full-stack server-rendered Laravel application.
- PHP 8.2, Laravel 12, Blade, Vite, and Bootstrap 5.3 assets.

## Top-level structure
- `routes/web.php` — named HTTP routes and middleware/permission grouping.
- `bootstrap/app.php` — middleware aliases and CSRF/security header configuration.
- `app/Http/Controllers/` — controller entry points for all protected domains.
- `app/Http/Middleware/` — active account, password-change, permission, and back-history gates.
- `app/Models/` — Eloquent models and relationships.
- `app/Services/` — academic scope and grade scale helpers.
- `database/migrations/` — additive schema history.
- `resources/views/` — Blade views and layouts.
- `public/assets/` — Bootstrap 5.3, images, page CSS/JS, and user-facing assets.
- `tests/Feature/` and `tests/Unit/` — PHPUnit feature coverage.

## Functional domains
- Authentication and password lifecycle
- Profiles
- Student and staff account lifecycle
- Role and permission management
- Academic catalog and course offerings
- Enrollments and attendance
- Quizzes and attempts
- Examinations and results
- Timetable
- Fees and PayHere callback
- Notifications/attachments
- Reports
- Role-specific dashboards
- Public information pages

## Layer shape
- Blade presentation → controller request handling → Eloquent model/service scope → database.
- Authorization is split between route permission middleware and controller-level role/enrollment/course scope checks.
- No repository or service layer is present for most CRUD domains.
