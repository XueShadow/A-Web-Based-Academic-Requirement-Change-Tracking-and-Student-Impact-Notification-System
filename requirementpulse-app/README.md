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

## Demo accounts

The development seeder creates an administrator (`ADMIN001`), instructors (`INST001`, `INST002`), a coordinator (`COORD001`), and student/class-representative accounts (`STU001` through `STU030`). The seeded password is `password`; change demo credentials before using a non-development environment.

## Available workflows

- **Students and class representatives:** view scoped requirements and version history, receive notifications, acknowledge updates, and change their password from their profile.
- **Instructors:** publish requirements, create versions, preview affected students, archive requirements, and monitor acknowledgments for their own sections.
- **Coordinators:** view requirements and monitor acknowledgments within their access scope.
- **Administrators:** manage accounts and passwords, roles and access, sections and groups, and audit logs. All users can change their own password after confirming their current password.

Administrators can enroll students into sections or groups using their institution IDs (for example, `STU001` or `24-00426`). Numeric internal user IDs remain accepted for API compatibility.

The interface uses the existing API and authorization rules; client-side navigation is not a security boundary. A requirement belongs to one section, so its targets cannot include a different section. Previewing affected students requires a section ID, duplicate targets are deduplicated, and comparison version query parameters are validated by the API.

Administrators create accounts in a Dason-styled modal dialog. The admin API generates a unique institution ID in `YY-NNNNN` format, using the current year and the next available sequence (for example, `24-00426`); the ID is shown in the form and cannot be edited.

## Backend boundaries

The current API does not expose self-service registration or forgotten-password recovery. Administrators can create accounts and reset passwords through **User management**. Authenticated users can change their own password from **My profile** by entering their current password; a successful change invalidates all active API tokens, so the user must sign in again. Other profile editing, report exports, individual-student targeting, and system settings are not exposed as API workflows and are not presented as functional controls.

## Email configuration

In-app notifications are always created for affected students. Email delivery is queued with Laravel's mail and queue systems and uses `MAIL_*` variables. The default development configuration writes mail to the Laravel log. For SMTP or another supported mail transport, set `MAIL_MAILER`, the provider-specific host/credentials, and `MAIL_FROM_*`, then configure `QUEUE_CONNECTION` to a working queue. Never commit real SMTP credentials. If a mail transport or queue is unavailable, in-app notifications remain authoritative and queue delivery can be retried by the configured queue worker.
