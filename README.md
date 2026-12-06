# FitMarket

FitMarket combines a gym membership and fee portal, a sports shop, and staff tools for profiles, payroll, and departmental finance. Angular 22 talks to a shared Laravel 12 API backed by MySQL. Laravel Sanctum protects the API with the same browser session used to sign in.

## Run locally on Windows

Use PHP 8.3, Composer 2, XAMPP MySQL, and Node.js 24 with npm. Start MySQL, create an empty local schema for a new installation, and run these commands from the repository root in separate PowerShell terminals.

```powershell
Set-Location backend
composer install
php prepare.php
# Configure the intended MySQL database in backend/.env.
# Generate the application key only if the local APP_KEY is empty.
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
npm.cmd ci
npm.cmd start
```

Open http://localhost:4200. The dev proxy forwards relative API and Sanctum URLs to Laravel. Keep your existing local environment settings and application key. Public registration creates a trainee. For staff demos, seed a separate disposable database using fictional data.

## Local demo admin

From the repository root, run `php backend/artisan fitmarket:demo-admin`. Enter your fictional password at the two hidden prompts, then sign in as `finance-admin` at http://localhost:4200/login. The finance demo seeder creates missing accounts. Use the command when you want to reset the reserved admin.

## Verification and release documents

- [Backend setup, migration order and API guide](backend/README.md)
- [Storage and security choices](docs/storage-choices.md)
- [Release handoff and actual verification results](docs/M2_FINAL_HANDOFF.md)
- [Requirements audit](docs/M2_REQUIREMENTS.md)
- [Browser acceptance checklist](docs/final-smoke-checklist.md)
- [Three-page PDF report](output/pdf/FitMarket-M2-Report.pdf) and its [editable source](docs/M2_REPORT.html) and [two-minute demo plan](docs/M2_DEMO.md)
