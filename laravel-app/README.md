# Kens Global Laravel authentication

This Laravel 12 application serves the Kens Global public site and provides email/password registration, sign-in, password recovery, and separate candidate, employer, and admin dashboards. The editable static page sources remain in the repository root; their serving copies are in `public/`.

## Local setup

From the repository root in PowerShell:

```powershell
cd .\laravel-app
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
php artisan key:generate
npm.cmd install
npm.cmd run build
php artisan migrate --seed
php artisan serve
```

Open `http://127.0.0.1:8000` for the public site. The login, registration, and password reset links now use the Laravel backend on that same server. The app uses SQLite by default.

## Admin sign-in

- Email: `admin@example.com`
- Password: `password`

The `AdminUserSeeder` is idempotent and is called by `DatabaseSeeder`. Change this development password before deploying the app to a shared or production environment.

Candidate registrations go to `/candidate/dashboard`; employer registrations go to `/employer/dashboard`. Admin accounts go to `/admin/dashboard`. Role middleware separates the workspaces and sends signed-in users away from login and registration pages.

Password reset uses Laravel's password broker and the existing `password_reset_tokens` table. The starter `.env` uses `MAIL_MAILER=log`, so local reset links are written to `storage/logs/laravel.log`. Configure SMTP in `.env` to deliver them by email.
