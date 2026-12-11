# ZeoTrack — Real-Time Carbon Dioxide Monitoring System

CCC181 Laravel software simulation based on the thesis *Development of a Real-Time Carbon Dioxide Monitoring System Integrated with a Zeolite-Based Adsorption Bed: A Pilot Study*.

## Requirements
- Windows 10/11, Git, VS Code, Composer 2, Node.js (LTS) and npm.
- PHP 8.5 for the current project's PHP 8.5-specific PDO constant changes; enable pdo_mysql, mbstring, openssl, fileinfo, curl and zip. Run `php -v` and `php -m` to check. XAMPP supplies the local database; its bundled PHP may differ from CLI PHP.
- MySQL/MariaDB via XAMPP. No physical sensors or ESP32 are required.

## 1. Download the project
Clone the GitHub repository using its actual HTTPS URL (copy it from GitHub's Code menu), or download and extract its ZIP. Open the extracted project folder in VS Code. The terminal must be in the folder containing `artisan` and `composer.json`.

## 2. Install dependencies
```powershell
composer install
npm ci
```
If there is no package-lock.json, use `npm install` instead. Do not disable Composer security protections to force an installation. If installation fails because of advisories, contact the project maintainer to resolve them. This existing project previously reported dependency vulnerabilities; it is for local demonstration only, not public deployment. Composer installation may also restore vendor files and reintroduce PHP 8.5 deprecation warnings.

## 3. Create the database
Start MySQL and Apache in XAMPP. Open http://localhost/phpmyadmin/ and create an empty database named `zeotrack_db` (utf8mb4_unicode_ci). Do not overwrite an existing database.

## 4. Configure Laravel
```powershell
Copy-Item .env.example .env
php artisan key:generate
```
Open `.env` and ensure the following settings match your local setup (use your own database password if applicable):
```dotenv
APP_NAME=ZeoTrack
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zeotrack_db
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8000,localhost:8000
SESSION_SECURE_COOKIE=false
```
Keep the generated APP_KEY. Never commit `.env`.

## 5. Initialize tables and sample modules
```powershell
php artisan optimize:clear
php artisan migrate
php artisan db:seed --class=ZeoTrackSeeder
npm run build
php artisan serve --host=127.0.0.1
```
Open http://127.0.0.1:8000. Register your own account, then log in. New accounts are Laboratory Analysts.

## 6. Optional administrator access (local owner only)
In another terminal in the project folder, run `php artisan tinker`. Replace the example email with your own registered email:
```php
$user = \App\Models\User::where('email', 'your-email@example.com')->firstOrFail();
$user->role = 'administrator';
$user->save();
exit
```
Refresh the dashboard. Do not promote unknown accounts.

## 7. Run a simulation
1. Select a zeolite module (ZM-001 / 13X or ZM-002 / 5A).
2. Choose Normal, High CO2, or Breakthrough.
3. Click Start Simulation. Keep one dashboard tab open and active. Readings are generated approximately every five seconds and stored in MySQL.
4. Observe inlet/outlet CO2, temperature, humidity, particulate matter, mass, apparent removal efficiency and chart.
5. Click Stop Simulation before closing the tab.
6. Open History to filter readings by module, run or date and export CSV.
7. Administrators can manage modules, calibration, users and activity logs. Use slope 1 and intercept 0 for identity calibration in a demonstration.

Apparent removal efficiency = (inlet CO2 - outlet CO2) / inlet CO2 × 100, when inlet CO2 is positive. These fictional readings do not demonstrate physical adsorption performance.

## 8. Optional automated tests
Create a separate empty `zeotrack_testing` database. Copy `.env` to `.env.testing`, set APP_ENV=testing, DB_DATABASE=zeotrack_testing, SESSION_DRIVER=array, CACHE_STORE=array, QUEUE_CONNECTION=sync, MAIL_MAILER=array. Generate a testing key with `php artisan key:generate --env=testing`. Inspect phpunit.xml and ensure it forces DB_CONNECTION=mysql and DB_DATABASE=zeotrack_testing. Never run database-resetting tests against the presentation database. Verify the testing database using `php artisan tinker --env=testing` and `DB::connection()->getDatabaseName()`; exit, then run `php artisan migrate --env=testing` and `php artisan test`. The original development machine reported 81 passing tests (174 assertions); results on another machine must be verified independently.

## Troubleshooting
- Missing APP_KEY: `php artisan key:generate`.
- Database connection refused: start MySQL and verify `.env` host, port and credentials.
- Missing Vite manifest: `npm run build`.
- Missing modules: `php artisan db:seed --class=ZeoTrackSeeder`.
- API 401: log in again and use the exact 127.0.0.1:8000 URL; verify Sanctum stateful domains.
- Stale settings: `php artisan optimize:clear`.
- No readings: keep the dashboard active, check browser console and ensure a simulation is running.

## Limitations
Local software simulation only. No hardware validation, Raspberry Pi benchmark, or production security certification. Initial local retrieval benchmark: 30/30 HTTP successes, 28/30 below 200 ms. No database dump or existing user accounts are included; each installation generates its own records.
