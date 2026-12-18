# Advanced Todo App API

A Laravel REST API for an advanced task management / todo application. The data model is designed for production use and supports:

- **Workspaces & teams** — workspaces with members and roles (`owner`, `admin`, `member`, `viewer`)
- **Projects & sections** — list, board (Kanban), and calendar views
- **Tasks with nested subtasks** — self-referencing parent/child tasks
- **Recurring tasks** — iCalendar `RRULE` recurrence rules
- **Tags** — workspace-scoped, many-to-many with tasks
- **Reminders** — multiple reminders per task over push/email/sms
- **Dependencies** — task blockers with self-dependency protection
- **Collaboration** — comments and file attachments
- **Custom ordering** — fractional `sort_order` values for cheap drag-and-drop reordering
- **Soft deletes** — trash bin / undo support

The full proposed database schema lives in [project-brief.md](project-brief.md).

## What the App Does

The app helps individuals and teams plan, organize, and track their to-dos — from a simple personal list to shared team projects.

```mermaid
flowchart TB
    People["You and your team"] --> Workspace["Workspace<br/>A personal area or a shared space for your team"]

    Workspace --> Projects["Projects<br/>Group related work, like Work or Groceries"]
    Workspace --> Views["Views<br/>Inbox · Today · Upcoming<br/>List · Board · Calendar"]

    Projects --> Sections["Sections<br/>Board columns or collapsible lists"]
    Sections --> Task["Task<br/>What needs to be done"]
    Views --> Task

    Task --> Schedule["Schedule<br/>Start time, due date, all-day option"]
    Task --> Status["Priority and status<br/>Todo, in progress, completed, cancelled"]
    Task --> Subtasks["Subtasks<br/>Break big tasks into smaller steps"]
    Task --> Recurring["Repeating schedule<br/>e.g. every Monday and Wednesday"]
    Task --> Tags["Tags<br/>e.g. @phone, @errand, @waiting"]
    Task --> Reminders["Reminders<br/>Push, email, or sms before it is due"]
    Task --> Team["Teamwork<br/>Assign to a teammate, leave comments, attach files"]
    Task --> Dependencies["Dependencies<br/>See what is blocking what"]
```

In short: people create a **workspace**, organize tasks into **projects and sections**, and work on **tasks** that can repeat, have subtasks, carry tags and reminders, collect comments and files, and be assigned to teammates — viewable as lists, boards, or calendars.

## Tech Stack

- Laravel 13, **PHP ^8.3** (`composer.json` is the source of truth)
- API authentication via **Laravel Passport** (`auth:api` guard)
- **MySQL 8.0** (provided by Docker Compose)
- Front-end asset pipeline: **Vite + Tailwind CSS v4**
- **PHPUnit** for tests
- Static analysis: **PHPStan** (Larastan, level 5), **PHPMD**, **PHPCS**, **Laravel Pint** (PSR-12)

## Project Layout

- Controllers: `app/Http/Controllers/Api/V1/`
- Business logic: `app/Http/Services/` (most controllers delegate here)
- Form requests: `app/Http/Requests/`
- API resources: `app/Http/Resources/` (excluded from PHPStan)
- Jobs: `app/Http/Jobs/` — **not** the default `app/Jobs/`
- Notifications: `app/Http/Notifications/` — **not** the default `app/Notifications/`
- Routes: `routes/api.php` is the real API surface

## Getting Started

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

## Docker Services

| Service | Description |
| --- | --- |
| `taskmanager-api` | Laravel application container |
| `taskmanager-mysql` | Main MySQL database |
| `taskmanager-mysql-test` | Test MySQL database |
| `phpmyadmin` | phpMyAdmin for the main database |
| `phpmyadmin-test` | phpMyAdmin for the test database |

Access:

- API: `http://localhost:${APP_PORT}` (default `APP_PORT` from `.env`)
- Main phpMyAdmin: `http://localhost:${PHP_ADMIN_PORT}` (default `8080`)
- Test phpMyAdmin: `http://localhost:${PHP_ADMIN_TEST_PORT}` (default `8081`)

Useful notes:

- The Laravel container mounts the project root at `/var/www/html`.
- MySQL data is persisted in Docker volumes (`taskmanager_mysql`, `taskmanager_test_mysql`).
- The app container has Docker CLI tools installed and mounts `~/.ssh` read-only.
- The container image is `shinsenter/laravel:php8.3`.
- `DISABLE_AUTORUN_COMPOSER_INSTALL=1` prevents the image from auto-running `composer install`.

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
php artisan test tests/Feature/SomeTest.php
```

- Prefer the helpers in `tests/TestCase.php` for auth and fixtures instead of re-creating login/OTP flows.
- CI publishes coverage and the current threshold is **90%** (`strict_mode: false`). PRs must maintain or increase coverage; treat **80%** as the hard floor.

## Lint / Static Analysis

CI runs these checks on pull requests in this order:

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

## Commit Conventions

Conventional Commits are enforced by commitlint in CI. Allowed types:

`feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`, `build`, `ci`, `enh`, `enhance`, `tweak`, `imp`, `improve`

Rules:

- Header max 100 characters.
- Subject must be **sentence-case**: the first letter of the subject is uppercase, the rest of the subject is lowercase.
    - Do not use uppercase acronyms or PascalCase names in the subject (e.g., write `api`, `pdf`, `frontend_url`, `staff type` instead of `API`, `PDF`, `FRONTEND_URL`, `StaffType`).
- Scope is optional but recommended (e.g., `feat(auth): ...`).
- Body lines must not exceed 100 characters.
- No period at the end of the subject.

All commit messages must pass the `workflows/commit-message.yml` workflow.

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

## Git Workflow

- **Never merge code locally. Only rebase is allowed.**
- **The only merge commit allowed is the merge commit created from a pull request.**
- Never commit or push to the git repository without explicit acknowledgment.
- Never clear the database without explicit permission.
