# StudentHub UI refresh

## What's changed
- Premium light-first visual system with teal accents, refined spacing, cards, tables and form controls.
- Responsive mobile navigation for authenticated dashboard layouts.
- Redesigned login form styling while preserving the existing Laravel authentication form, CSRF token, routes and validation output.
- Admin dashboard welcome banner with campus photography.
- Existing dark theme remains available through the theme toggle.

## Images
- `public/assets/images/studenthub-login-campus.jpg` is the local login-page photo.
- The admin dashboard hero uses an Unsplash-hosted campus image as a decorative background. It gracefully falls back to the teal gradient if the remote image is unavailable.
- Replace the local login image with another JPG using the same filename to update it without changing Blade code.
- For additional page imagery, place optimized JPG/WebP files in `public/assets/images/` and reference them with Laravel's `asset('assets/images/your-image.webp')` helper.

## Notes
- Existing controllers, routes, models, migrations, permissions, and database logic were not intentionally changed.
- The ZIP intentionally excludes `.env` and `.git` to avoid distributing credentials and repository internals. Copy your own `.env` from your local backup and run your normal Laravel setup commands.


## Campus visual polish (December 2026)
- Added local campus photography for faculty pages, student profile editing, and the student portal.
- Added faculty and student-portal welcome banners plus a dedicated student profile layout.
- Kept Laravel routes, controllers, validation, form actions, and database logic unchanged.
- Photography is stored under `public/assets/images/campus/` and loads locally without an external image host.
