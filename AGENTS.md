<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>


# Agent Notes

## Stack

- Laravel 12, **PHP ^8.3** (composer.json is the source of truth; README still says 8.2).
- API authentication uses **Laravel Passport** (`auth:api` guard).
- Front-end asset pipeline is Vite + Tailwind CSS v4.
- Separate **Node.js Socket.IO server** in `socket_server/`.

## Project Layout

- Controllers: `app/Http/Controllers/Api/V1/`
- Business logic: `app/Http/Services/` (most controllers delegate here)
- Form requests: `app/Http/Requests/`
- API resources: `app/Http/Resources/` (excluded from PHPStan)
- Jobs: `app/Http/Jobs/` — **not** the default `app/Jobs/`
- Notifications: `app/Http/Notifications/` — **not** the default `app/Notifications/`
- Routes: `routes/api.php` is the real API surface; actors are `students`, `partners`, `job-posters`, `admins`.
- Socket server: `socket_server/` is its own package (`package.json`, `server.js`, `.env`).

## Setup

Run the project via Docker Compose, then finish setup inside the container.

```bash
cp .env.example .env
# Edit .env and set DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_PORT, etc.
docker compose up -d
```

Then enter the app container and finish installation:

```bash
docker exec -it taskmanager-api bash
composer install
php artisan key:generate
php artisan migrate
php artisan passport:keys
php artisan passport:client --personal
npm install && npm run build
```

## Testing

- PHPUnit config is in `phpunit.xml`.
- Tests expect a **MySQL** database (`DB_CONNECTION=mysql`), not SQLite:
    - host: `taskmanager-mysql-test`
    - database: `taskmanager_test`
- Docker Compose already provides `taskmanager-mysql-test`.
- CI copies `.env.test` to `.env` and overrides `DB_HOST` to `127.0.0.1`.

```bash
# Inside the container
docker exec -it taskmanager-api bash
php artisan test

# With coverage (as CI does)
composer test

# Run a single test file
php artisan test tests/Feature/Student/SomeTest.php
```

- Heavy use of helpers in `tests/TestCase.php` for auth: prefer `authenticate_student()`, `authenticate_partner()`, `authenticate_job_poster()`, `mock_admin_account()`, `create_business()`, `create_product()`, `create_job()`, etc., instead of re-creating login/OTP flows.

## Lint / Static Analysis

CI order on PRs to `master`/`develop`:

1. `composer phpcs`
2. `composer phpstan`
3. `composer phpmd`
4. `composer pint`

Auto-fixers:

```bash
composer phpcs:fix    # phpcbf
composer pint:fix     # Laravel Pint with PSR-12 preset
```

- PHPStan: level 5, Larastan, excludes `app/Http/Resources/*`.
- PHPMD: custom rules in `phpmd.xml`.
- Pint: PSR-12 preset (`composer pint` runs in test mode).

## Coverage

- CI publishes coverage and the current threshold is **90%** (`strict_mode: false`).
- README states PRs must maintain or increase coverage; treat 80% as the hard floor.


## Docker

```bash
docker compose up -d
```

Services: `taskmanager-api` (Laravel), `taskmanager-mysql`, `taskmanager-mysql-test`, `phpmyadmin`, `phpmyadmin-test`.

### Access

- API: `http://localhost:${APP_PORT}` (default `APP_PORT` from `.env`)
- Main phpMyAdmin: `http://localhost:${PHP_ADMIN_PORT}` (default 8080)
- Test phpMyAdmin: `http://localhost:${PHP_ADMIN_TEST_PORT}` (default 8081)

### Useful notes

- The Laravel container mounts the project root at `/var/www/html`.
- MySQL data is persisted in Docker volumes (`taskmanager_mysql`, `taskmanager_test_mysql`).
- The app container has Docker CLI tools installed and mounts `~/.ssh` read-only.
- The container image is `shinsenter/laravel:php8.3`.
- `DISABLE_AUTORUN_COMPOSER_INSTALL=1` prevents the image from auto-running `composer install`.

## Commit Conventions

Conventional Commits enforced by commitlint in CI. Allowed types:
`feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`, `build`, `ci`, `enh`, `enhance`, `tweak`, `imp`, `improve`

Rules:

- Header max 100 chars.
- Subject must be **sentence-case**: the first letter of the subject is uppercase, the rest of the subject is lowercase.
    - Do not use uppercase acronyms or PascalCase names in the subject (e.g., write `api`, `pdf`, `frontend_url`, `staff type` instead of `API`, `PDF`, `FRONTEND_URL`, `StaffType`).
- Scope is optional but recommended (e.g., `feat(auth): ...`).
- Body lines must not exceed 100 chars.
- No period at the end of the subject.

Note: All commit messages must pass the workflows/commit-message.yml workflow

Examples:

```
feat(auth): Add login endpoint

- Implement password-based login
- Add rate limiter
```

```
fix(reports): Resolve phpstan issues and add report tests

- Refactor ReportController to remove undefined properties
- Add ReportTest coverage
```

```
chore: Update docker compose for production
```

```
refactor(staff): Replace staff type model with enum

- Remove StaffType model, migration and controller
- Add EStaffType enum
```

## Note

Never commit or push to the git repository without the user's acknowledgment.

## Warning
Never ever clear the database without permission

