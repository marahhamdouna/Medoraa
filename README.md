# Medora

Laravel 13, Filament 5, Inertia 3, Vue 3 and Tailwind CSS 4. Use PHP 8.4 with intl, zip and PDO SQLite or MySQL, Composer 2 and Node.js 24.

## First local installation (PowerShell)

Run these commands only for a fresh checkout. Keep an existing .env and application key.

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan migrate
npm ci
npm run build
php artisan serve
```

Open http://127.0.0.1:8000 or /admin. For development run `npm run dev` in a second terminal. Run `php artisan test` for isolated in-memory SQLite tests.

Optional demo data can be created with `php artisan db:seed` on an empty local database only. Demo users share the password `password`. The demo administrator is `admin@example.com`. Keep the server on loopback and never deploy demo accounts.

## Existing database

Keep the original database backed up. Test MySQL on a copy by setting DB_CONNECTION=mysql and DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD in .env. Match APP_TIMEZONE to the stored appointment times. Run `php artisan config:clear`, inspect `php artisan migrate:status` and review pending migrations before applying them. The historical SQL dump drops existing tables. Do not import it over live data.

[Clinic data model and setup (Arabic)](docs/clinic-network.md)

[Doctor approval and document storage (Arabic)](docs/doctor-approval.md)

[Clinical records and access rules (Arabic)](docs/clinical-records.md)
