# Tech Stack

## Runtime and framework
- PHP: `^8.2` from `composer.json`.
- Laravel Framework: `^12.0` from `composer.json`.
- Laravel Tinker: `^2.10.1`.
- Blade server-rendered views.
- Vite `^7.0.7` and laravel-vite-plugin `^2.0.0`.
- Bootstrap assets: local `public/assets/bootstrap-5.3.9-dist/`.
- Tailwind/Vite dependencies are present but the application layout primarily uses local Bootstrap and custom CSS.

## Test and build tools
- PHPUnit `^11.5.50`.
- Faker, Mockery, Collision, Pail, Pint, and Sail are development dependencies.
- Composer test script runs `php artisan test`.
- Package scripts: `build: vite build`; `dev: vite dev`.
- No npm `test` script is declared.
- No `package-lock.json` is present for npm clean install.

## Observed middleware/configuration
- CSRF protection is enabled except PayHere callback in `bootstrap/app.php`.
- Security headers are appended globally.
- Active, password-changed, prevent-back, and permission middleware are registered.
- Authentication uses Laravel's session/auth system and active-user status.
- Database access is through Eloquent plus selected direct DB queries.

## Build blockers observed
- PHP 8.2.12 CLI is installed.
- Laravel test baseline executed successfully enough to report failures.
- Vite build could not run because `node_modules/.bin/vite` is absent and there is no package lock.
