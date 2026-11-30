# RequirementPulse

RequirementPulse is a Laravel API with a responsive, role-aware browser interface for academic requirement changes, version history, student notifications, and acknowledgment monitoring.

The interface uses the supplied Dason Bootstrap dashboard theme for its shared navigation, sign-in screen, typography, and component styling. Only the theme styles and icon fonts are included; Dason demo pages and scripts are not used.

## Credits

Project owner and repository: [XueShadow](https://github.com/XueShadow).

Dason is an admin dashboard template published by [Themesbrand](https://themesbrand.com/dason/). The bundled theme assets remain third-party materials and are subject to their original license terms; this project does not claim ownership of them.

## Run locally

The application serves its UI at `/` and its JSON API under `/api`.

```powershell
npm.cmd install
php artisan migrate --seed
php artisan serve
```

In another terminal, build the production assets:

```powershell
npm.cmd run build
```

If Vite cannot load its native Windows Rollup binary in a restricted environment, stage the same source modules as browser-native assets instead:

```powershell
npm.cmd run assets:stage
```

The Blade shell uses the Vite manifest when one exists; otherwise it serves the staged CSS and ES modules from `public/`. Run `assets:stage` again after changing frontend source files when using that fallback.

Run the backend and shell tests with:

```powershell
php artisan test
```

## Initial account

The database seeder creates the initial administrator only when no administrator account already exists. Configure the following values in `.env` before running `php artisan db:seed` for the first time:

```dotenv
INITIAL_ADMIN_ID_NUMBER=ADMIN001
INITIAL_ADMIN_NAME="System Administrator"
INITIAL_ADMIN_EMAIL="admin@example.com"
INITIAL_ADMIN_PASSWORD="a-long-random-password"
```

Use a password of at least 12 characters. It is hashed by Laravel and must never be committed or logged. Repeated seeding preserves existing administrator accounts and never overwrites their credentials.

## Available workflows

- **Students and class representatives:** view scoped requirements and version history, receive notifications, acknowledge updates, and change their password from their profile.
- **Instructors:** publish requirements, create versions, preview affected students, archive requirements, and monitor acknowledgments for their own sections.
- **Coordinators:** currently view requirements and acknowledgments across all sections. Department-specific scoping is not implemented because the data model has no department assignments.
- **Administrators:** manage accounts and passwords, roles and access, sections and groups, and audit logs. All users can change their own password after confirming their current password.

Administrators can enroll students into sections or groups using their institution IDs (for example, `24-00426`). Enroll active students before publishing so they are included in that version's notification audience. Instructors can target a whole section, selected groups, or specific active students already enrolled in the requirement's section. Numeric internal user IDs remain accepted for membership APIs.

The interface uses the existing API and authorization rules; client-side navigation is not a security boundary. A requirement belongs to one section, so its targets cannot include a different section. Previewing affected students requires a section ID, duplicate targets are deduplicated, and comparison version query parameters are validated by the API.

Administrators create accounts in a Dason-styled modal dialog. The admin API generates a unique institution ID in `YY-NNNNN` format, using the current year and the next available sequence (for example, `24-00426`); the ID is shown in the form and cannot be edited.

## Backend boundaries

The current API does not expose self-service registration or forgotten-password recovery. Administrators can create accounts and reset passwords through **User management**. Authenticated users can change their own password from **My profile** by entering their current password; a successful change invalidates all active API tokens, so the user must sign in again. Other profile editing, report exports, and system settings are not exposed as API workflows and are not presented as functional controls.

## Email configuration

In-app notifications are always created for affected students. Email delivery uses the configured Laravel queue. When the queue is `sync`, email dispatch is deferred until after the publish response so SMTP latency does not hold up the instructor's screen.

### Gmail SMTP setup

1. Enable Google 2-Step Verification on the Gmail account.
2. Open the Google Account App Passwords page, select an app and device, and generate a 16-character App Password.
3. Open `requirementpulse-app/.env` and configure:

```dotenv
APP_URL=https://your-deployed-domain.example
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME="your-address@gmail.com"
MAIL_PASSWORD="your-app-password"
MAIL_FROM_ADDRESS="your-address@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
QUEUE_CONNECTION=database
QUEUE_FAILED_DRIVER=database-uuids
```

Use the Gmail App Password instead of the account's normal password. The `.env` file is ignored by Git and must never be committed.

From the Laravel application directory:

```powershell
php artisan config:clear
php artisan mail:test your-address@gmail.com
php artisan queue:work database --tries=3 --timeout=120
```

On the first run, a pending queue migration must be present:

```powershell
php artisan migrate
```

The test command validates the recipient and SMTP environment variables, sends a test Mailable, and reports success or failure without displaying credentials. Automated email tests use `Mail::fake()` and do not require Gmail access.
The command refuses to claim SMTP success when `MAIL_MAILER=log`, `array`, or another non-SMTP mailer is configured.

## Container deployment

Use Railway's Docker deployment for the Laravel service. This repository is a monorepo: set the Railway service's **Root Directory** to `/requirementpulse-app`. Railway will detect the `Dockerfile` in that directory; no `railway.json` or `railway.toml` is required.

`Dockerfile` builds the Vite assets with Node.js 22, installs Composer production dependencies on PHP 8.3, and serves the Laravel `public/` directory with Apache. The image includes `pdo_pgsql`, `mbstring`, XML, ZIP, and OPcache. The entrypoint binds Apache to `PORT` (default `10000`); set `PORT=10000` in Railway's service variables and target that port when enabling public networking.

At startup the container runs `php artisan migrate --force`. This applies only pending migrations; the existing migrations create tables, add a nullable target column, or no-op for the MySQL-only history triggers on PostgreSQL. If both `INITIAL_ADMIN_EMAIL` and `INITIAL_ADMIN_PASSWORD` are set, it runs `DatabaseSeeder`; that seeder creates an administrator only if one does not already exist. Set a unique ID, name, valid email, and a password of at least 12 characters in Railway's service variables. Never commit these values.

When using SQLite, the container keeps the database at `database/database.sqlite` and makes it writable by Apache. Cache and sessions use files, and queues run synchronously. Railway's container filesystem is ephemeral, so SQLite data may be lost when the container is replaced or restarted; use this only for disposable testing unless you configure persistent storage.

In Railway, connect the GitHub repository, set the service root directory as described above, and add production variables in the service's **Variables** tab:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=<fresh Laravel key; store only in Railway>
APP_URL=https://<your-railway-domain>
LOG_CHANNEL=stderr
PORT=10000
DB_CONNECTION=pgsql
DB_HOST=<Neon host>
DB_PORT=5432
DB_DATABASE=<Neon database>
DB_USERNAME=<Neon role>
DB_PASSWORD=<Neon password>
DB_SSLMODE=require
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=resend
RESEND_API_KEY=<store only in Railway>
MAIL_FROM_ADDRESS=<verified sender address>
MAIL_FROM_NAME=RequirementPulse
```

Add `RESEND_API_KEY` and `MAIL_FROM_ADDRESS` only after configuring a sender identity/domain permitted by Resend. Keep all secrets in Railway's Variables tab; do not import or commit the local `.env` file. Railway can suggest variables from repository `.env` files, but this project's `.env` contains local configuration and must not be used as a production import source.

`resend/resend-php` is the Laravel 12-compatible Resend transport dependency. Local Gmail SMTP remains available by setting `MAIL_MAILER=smtp` and the Gmail SMTP variables described above.

Set `QUEUE_CONNECTION=sync` for the Railway web service unless you separately configure a worker. With this setting, the API responds before SMTP work begins, but email is still sent by the web process after the response and is not durable if that process exits. For durable retries and higher-volume delivery, configure a persistent queue and a worker. Railway container storage is ephemeral, so the container's SQLite queue is not suitable for durable mail jobs.

Railway's current Free plan includes $1/month in usage credits, up to 0.5 GB RAM per service and one replica. Free services sleep after roughly 5–10 minutes without outbound traffic and wake on the next request. Monitor usage and billing; do not assume the included credit covers all usage. The container filesystem is ephemeral, so do not store durable uploads or user data there. Railway volumes, additional resources, and higher plan limits may cost money. Neon and Resend have separate plans and quotas; provider limits can change:

- [Railway pricing and plan limits](https://railway.com/pricing)
- [Railway Docker builds](https://docs.railway.com/builds/dockerfiles)
- [Railway monorepo root directory](https://docs.railway.com/deployments/monorepo)
- [Railway public networking](https://docs.railway.com/networking/public-networking)
- [Neon plans and quotas](https://neon.com/pricing)
- [Resend email limits](https://resend.com/pricing)

Use synthetic data unless the hosting and data handling meet your institution's requirements. Neon connectivity, PostgreSQL migrations, and the production Docker build must be verified in the deployed environment; automated mail fakes do not prove email delivery.

### Queue operations

```powershell
php artisan queue:work database --tries=3 --timeout=120
php artisan queue:retry all
php artisan queue:failed
php artisan queue:flush
```

Use `php artisan schedule:work` only if queue retries or cleanup are scheduled separately. If SMTP is temporarily unavailable, RequirementPulse preserves the in-app notification; the queued email remains eligible for queue worker retries.

### Troubleshooting

- `Authentication failed`: verify 2-Step Verification, use an App Password, and confirm the Gmail username.
- `Connection refused` or `timeout`: verify port `465`, `MAIL_SCHEME=smtps`, firewall/network access, and the SMTP host.
- `Rate limit` or `quota exceeded`: wait and retry; Gmail and Google Workspace limits vary by account.
- `Invalid recipient`: confirm the user's account email is a valid address.
- Queue jobs remain pending: start `php artisan queue:work database --tries=3 --timeout=120`.
- Failed jobs remain: inspect `php artisan queue:failed`, correct the configuration, then run `php artisan queue:retry all`.
