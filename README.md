# RequirementPulse

**Every Change. Every Update. Everyone Informed.**

RequirementPulse is a web application for tracking academic requirement changes and keeping affected students informed. Instructors publish and revise requirements; students can review version history and acknowledge updates; coordinators and administrators can monitor activity within their respective scopes.

The canonical Laravel application lives in [`requirementpulse-app/`](./requirementpulse-app/). This repository does not maintain a duplicate backend.

## Core features

- Create and update academic requirements with immutable version history and field-level comparisons.
- Target affected students through sections and groups, and preview impact before publishing.
- Create in-app notifications and queue email updates for affected students.
- Let students and class representatives review changes and record acknowledgments.
- Provide role-scoped requirement and acknowledgment monitoring.
- Allow administrators to manage users, roles, sections, groups, and audit logs.

The current API does not provide self-service registration, forgotten-password recovery, report exports, individual-student targeting, or system settings.

## Supported roles

1. **Student** — reviews scoped requirements, receives updates, and records acknowledgments.
2. **Class representative** — receives and acknowledges requirement changes as a student.
3. **Instructor** — manages requirements and monitors changes for their sections.
4. **Coordinator** — views requirements and acknowledgment status within their access scope.
5. **Administrator** — manages accounts, access, sections, groups, and audit logs.

## Technology

- PHP 8.2+ and Laravel 12
- Laravel Sanctum for API authentication
- Blade and JavaScript/CSS for the browser interface
- Vite 7 and Tailwind CSS 4 for frontend asset tooling
- SQLite by default, with Laravel database connections configurable for other supported engines
- Laravel database queues for asynchronous email delivery
- PHPUnit 11 for automated tests

## Installation overview

Install PHP dependencies, configure the environment and database, build frontend assets, and run migrations from the canonical app directory:

```powershell
Set-Location requirementpulse-app
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd ci
```

Before seeding, set a unique initial administrator ID and email plus an `INITIAL_ADMIN_PASSWORD` of at least 12 characters in the local `.env`. Configure the database in `.env`, then run:

```powershell
php artisan migrate --seed
npm.cmd run build
php artisan serve
```

For queued email delivery, start a worker in another terminal:

```powershell
php artisan queue:work database --tries=3 --timeout=120
```

Never commit `.env` or other environment-specific credentials. For the full application guide, see [`requirementpulse-app/README.md`](./requirementpulse-app/README.md).

## Gmail SMTP

For Gmail App Password setup, SMTP environment variables, the `mail:test` command, and queue troubleshooting, follow the [Gmail SMTP setup documentation](./requirementpulse-app/README.md#email-configuration).

## Testing

Run these commands from `requirementpulse-app/`:

```powershell
composer validate
php artisan test
npm.cmd run build
```

Automated email tests use Laravel's mail fakes; they verify application behavior but do not confirm delivery through Gmail.
