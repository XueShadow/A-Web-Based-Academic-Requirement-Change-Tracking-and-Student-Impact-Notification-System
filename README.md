# RequirementPulse: Backend + Database (Laravel 11/12, MySQL 8)

JSON API for the five core features: Version History, Change Comparison,
Affected Student/Group Identification, Change Notification, Acknowledgment Tracking.
This folder is an **overlay**: it contains only the files you add to a fresh Laravel project.

> **Status:** every PHP file passes `php -l`, but the migrations, API and tests have NOT been run
> (no Composer/Laravel was available where this was written). Run `php artisan test` first and
> fix anything it flags.

## 1. Setup

```bash
composer create-project laravel/laravel requirementpulse
cd requirementpulse
php artisan install:api            # installs Sanctum (token auth) + routes/api.php
```

Copy this overlay on top of the project (overwrite when asked), then:

```bash
rm database/migrations/0001_01_01_000000_create_users_table.php   # default users table
rm database/factories/UserFactory.php                              # default factory
```

Edit `.env`:

```
APP_TIMEZONE=Asia/Manila
DB_CONNECTION=mysql
DB_DATABASE=requirementpulse
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=file
```

Create an empty `requirementpulse` database (phpMyAdmin or `CREATE DATABASE`), then:

```bash
php artisan migrate --seed
php artisan test
php artisan serve
```

`php artisan install:api` may have already edited `bootstrap/app.php`; this overlay's version
registers the `role` middleware alias and JSON error rendering, so keep this one.

## 2. Demo accounts (password: `password`)

| ID number | Role |
|---|---|
| ADMIN001 | administrator |
| COORD001 | coordinator |
| INST001 / INST002 | instructor (sections BSCS-3A / BSCS-3B) |
| STU001 / STU016 | class representative of each section |
| STU002...STU015, STU017...STU030 | students (3 groups of 5 per section) |

## 3. Try it

```bash
# 1) log in as instructor
curl -s -X POST localhost:8000/api/login -H 'Content-Type: application/json' \
  -d '{"id_number":"INST001","password":"password"}'
# copy the token, then:
T=PASTE_TOKEN

# 2) publish a requirement (defaults to the whole section)
curl -s -X POST localhost:8000/api/requirements -H "Authorization: Bearer $T" \
  -H 'Content-Type: application/json' -d '{
  "section_id":1,"title":"Case Study 2","instructions":"3-page case study",
  "deadline":"2026-12-15 17:00:00","submission_format":"PDF","submission_method":"Email"}'

# 3) move the deadline for Group 2 only -> creates v2
curl -s -X PUT localhost:8000/api/requirements/1 -H "Authorization: Bearer $T" \
  -H 'Content-Type: application/json' -d '{
  "deadline":"2026-12-18 17:00:00","reason":"Class suspension",
  "targets":[{"section_id":1,"group_id":2}]}'

# Preview targets for the requirement's section (section_id is required)
curl -s -X POST localhost:8000/api/affected-preview -H "Authorization: Bearer $T" \
  -H 'Content-Type: application/json' -d '{
  "section_id":1,"targets":[{"section_id":1,"group_id":2}]}'

# 4) compare v1 and v2
curl -s "localhost:8000/api/requirements/1/compare?from=1&to=2" -H "Authorization: Bearer $T"
```

## 4. Endpoints

All under `/api`, `Authorization: Bearer <token>`.

| Method + path | Who | Paper process |
|---|---|---|
| POST `/login` | all | A. Authentication |
| POST `/logout`, GET `/me` | all | |
| GET `/dashboard` | all | screens 2, 3, 10 |
| GET `/requirements`, GET `/requirements/{id}` | all (filtered by role) | |
| POST `/requirements` | instructor | B. Creation (v1) |
| PUT `/requirements/{id}` | owning instructor | C. Modification (new version) |
| PATCH `/requirements/{id}/archive` | owning instructor | |
| POST `/affected-preview` | instructor | E. Preview before confirming |
| GET `/requirements/{id}/versions` | all (filtered) | Version history |
| GET `/requirements/{id}/versions/{n}` | all (filtered) | |
| GET `/requirements/{id}/compare?from=&to=` | all (filtered) | D. Comparison |
| GET `/requirements/{id}/versions/{n}/acknowledgments?status=pending` | instructor, class rep, coordinator, admin | G. Monitoring |
| GET `/notifications?unread=1` | student, class rep | F. Notification center |
| POST `/notifications/{id}/open` | student, class rep | sets read time, returns comparison |
| POST `/notifications/{id}/acknowledge` | student, class rep | G. Acknowledge (idempotent) |
| POST `/notifications/read-all` | student, class rep | |
| `/admin/users`, `/admin/sections`, groups + members | administrator | account/section/group setup |
| GET `/admin/audit-logs` | administrator | audit trail |

`POST /affected-preview` requires `section_id`. Every target must use the requirement's section;
duplicate `(section_id, group_id)` targets are deduplicated. Compare query parameters `from` and `to`
must be positive integers; invalid values return 422, while nonexistent versions return 404.

## 5. Where the code departs from the paper (decide, then update the manuscript)

1. **`requirement_versions.submission_method` added.** The scope lists submission method as a change
   type, but Table 6 has no column for it.
2. **`audit_logs` table added (13th table).** The scope promises an audit trail; the 12-table ERD has none.
3. **One transaction for everything.** The paper's Algorithm C commits the version, then identifies
   students and notifies. The code wraps version + change rows + targets + affected students + notices in a
   single transaction, because Table 5 says a change must never be saved without its notification record.
4. **Modify requires explicit `targets`**; create defaults to the whole section.
5. **IDs are BIGINT UNSIGNED, not INT** (Laravel/Sanctum convention).
6. **Extra unique keys:** `(requirement_id, version_no)`, `(version_id, student_id)`, `(section_id, student_id)`,
   `(group_id, student_id)`, `(section_code, term)`.
7. **No email.** Chapter 1 promises system + email notices; Chapter 3 says email is out of scope. Only in-system
   notices are built. Pick one and fix the paper.
8. **`draft` status unused.** Creating a requirement publishes it immediately (version 1 = first publication).
9. **Title is not versioned.** Only instructions, deadline, submission format and submission method are.
10. **History is protected twice:** model-level (`Immutable` trait) and MySQL triggers
    (`..._000006_add_history_immutability_triggers.php`). Delete that migration if your host blocks triggers.
11. The demo seeder's password is `password`. Change it before real use.
12. A requirement belongs to one section, so a change cannot target another section.

## 6. Not built yet

Email delivery, the "summary of changes per requirement" report, CSV export, and the entire frontend.
