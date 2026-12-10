# 🩸 BloodLink

A blood donation coordination platform built with **PHP + MySQL**. BloodLink connects patients, donors and hospitals: patients post blood requests, matching donors are ranked and notified, accepted requests open a chat, and hospitals approve completed donations.

> Frontend: HTML, CSS, JavaScript · Backend: PHP · Database: MySQL · Reports: KoolReport

---

## Academic Information

This project was developed for the course **Database Systems Project / Fieldwork** at **Khulna University**.

| | |
| --- | --- |
| **Course Code** | 0714 02 CSE 2206 |
| **Course Title** | Database Systems Project / Fieldwork |
| **Discipline** | Computer Science and Engineering, Khulna University |

### Submitted by

| Name | Student ID |
| --- | --- |
| Towhid Al Mahmud | 240239 |
| Abir Khan Siam | 240228 |

### Course Teacher

**Aminul Islam**
Assistant Professor
Computer Science and Engineering Discipline
Khulna University

---

## ER Diagram

The diagram below is generated from `backend/sql/schema.sql` and renders directly on GitHub.

```mermaid
erDiagram
    ACCOUNT {
        bigint account_id PK
        enum account_type
        varchar email UK
        varchar password_hash
        datetime created_at
        enum account_status
        varchar suspension_reason
        datetime suspended_at
        bigint suspended_by_account_id FK
    }
    ADMIN_ACCOUNT {
        bigint account_id PK, FK
        datetime granted_at
        bigint granted_by_account_id FK
    }
    ADMIN_AUDIT_EVENT {
        bigint event_id PK
        bigint actor_account_id FK
        varchar action_type
        varchar target_type
        bigint target_id
        enum outcome
        varchar reason
        datetime created_at
    }
    PASSWORD_RESET_CODE {
        bigint reset_id PK
        bigint account_id FK
        char email_hash
        char request_ip_hash
        varchar code_hash
        tinyint attempt_count
        datetime expires_at
        datetime consumed_at
        datetime created_at
    }
    PERSONAL_USER {
        bigint user_id PK
        varchar name
        varchar profile_picture
        varchar phone_number UK
        varchar email UK
        varchar country
        varchar district
        varchar police_station
        enum blood_group
        enum gender
        date date_of_birth
        tinyint available_for_donation
        varchar current_school_college_university
        date last_blood_donation_date
        bigint account_id FK, UK
    }
    INSTITUTION {
        bigint institution_id PK
        varchar institution_name
        varchar hospital_registration_number UK
        varchar official_email UK
        varchar contact_number
        varchar country
        varchar district
        varchar police_station
        varchar map_location
        bigint account_id FK, UK
    }
    PATIENT {
        bigint patient_id PK
        varchar patient_name
        enum blood_group
        varchar country
        varchar district
        varchar hospital_location
        decimal hospital_map_lat
        decimal hospital_map_lng
        varchar police_station
        int required_bags
        text description
        datetime required_date
        enum status
        bigint added_by_user_id FK
        bigint institution_id FK
        varchar manual_institution_name
    }
    BLOOD_REQUEST {
        bigint request_id PK
        bigint patient_id FK
        bigint requester_id FK
        bigint donor_id FK
        bigint institution_id FK
        datetime request_date
        datetime required_date
        enum blood_group
        enum status
        datetime accepted_at
        datetime rejected_at
    }
    USER_NOTIFICATION {
        bigint notification_id PK
        bigint user_id FK
        bigint request_id FK
        varchar notification_type
        text notification_message
        datetime created_at
        tinyint is_read
    }
    MESSAGE {
        bigint message_id PK
        bigint request_id FK
        bigint sender_id FK
        bigint receiver_id FK
        text message_text
        datetime sent_at
        datetime delivered_at
        datetime seen_at
        datetime deleted_for_sender_at
        datetime deleted_for_receiver_at
        datetime deleted_globally_at
    }
    NOTIFICATION {
        bigint notification_id PK
        bigint institution_id FK
        bigint request_id FK
        varchar notification_type
        text notification_message
        datetime created_at
        tinyint is_read
    }
    DONATION {
        bigint donation_id PK
        bigint request_id FK, UK
        bigint donor_id FK
        bigint patient_id FK
        bigint institution_id FK
        datetime donation_date
        enum blood_group
        decimal blood_quantity
        enum status
        datetime hospital_approved_at
    }
    EMERGENCY_ZONE {
        int zone_id PK
        varchar zone_name UK
    }
    BADHON_MEMBER {
        bigint member_id PK
        varchar member_name
        varchar designation
        varchar phone_number
        varchar unit_zone
        int zone_id FK
        tinyint active_status
    }
    ACCOUNT |o--o{ ACCOUNT : "suspends"
    ACCOUNT ||--o| ADMIN_ACCOUNT : "has"
    ACCOUNT ||--o{ ADMIN_ACCOUNT : "grants"
    ACCOUNT |o--o{ ADMIN_AUDIT_EVENT : "performs"
    ACCOUNT ||--o{ PASSWORD_RESET_CODE : "requests"
    ACCOUNT ||--o| PERSONAL_USER : "has"
    ACCOUNT ||--o| INSTITUTION : "has"
    PERSONAL_USER ||--o{ PATIENT : "adds"
    INSTITUTION |o--o{ PATIENT : "associated with"
    PATIENT ||--o{ BLOOD_REQUEST : "receives"
    PERSONAL_USER ||--o{ BLOOD_REQUEST : "makes"
    PERSONAL_USER |o--o{ BLOOD_REQUEST : "donates to"
    INSTITUTION |o--o{ BLOOD_REQUEST : "receives"
    BLOOD_REQUEST ||--o{ MESSAGE : "refers to"
    PERSONAL_USER ||--o{ MESSAGE : "sends"
    PERSONAL_USER ||--o{ MESSAGE : "receives"
    PERSONAL_USER ||--o{ USER_NOTIFICATION : "receives"
    BLOOD_REQUEST |o--o{ USER_NOTIFICATION : "generates"
    INSTITUTION ||--o{ NOTIFICATION : "receives"
    BLOOD_REQUEST |o--o{ NOTIFICATION : "generates"
    BLOOD_REQUEST ||--o| DONATION : "results in"
    PERSONAL_USER ||--o{ DONATION : "makes"
    PATIENT ||--o{ DONATION : "receives"
    INSTITUTION ||--o{ DONATION : "approves"
    EMERGENCY_ZONE |o--o{ BADHON_MEMBER : "has"
```

**Legend:** `PK` primary key · `FK` foreign key · `UK` unique. Crow's foot = many, bar = exactly one, circle = optional.

<details>
<summary>Static ER diagram image (click to expand)</summary>

![BloodLink ER Diagram](docs/er-diagram.png)

</details>

---

## Features

- **Two account types**: Personal (donor / requester) and Institution (hospital).
- **Blood requests**: create patient records and blood requests with required date, bag count and hospital map location.
- **Donor matching**: exact blood-group match, ranked by availability and location (police station, then district). See [docs/phase4-matching.md](docs/phase4-matching.md).
- **Chat**: opens after a donor accepts a request, with sent / delivered / seen status.
- **Donations**: donation records approved by the institution.
- **Notifications** for users and institutions.
- **Emergency mode**: Badhan community members grouped by emergency zone.
- **Reports** (KoolReport): personal, institution and overview reports.
- **Admin dashboard**: account suspension/reactivation, audit log, request and donation monitoring, health check. See [docs/phase5-admin.md](docs/phase5-admin.md).
- **Security**: CSRF protection, rate limiting, secure session settings, prepared statements, security headers, password reset by email code.
- **Locations**: 64 districts and 517 police stations from a static JSON file (no extra DB table).

## Tech stack

| Layer | Technology |
| --- | --- |
| Frontend | PHP-rendered pages, vanilla JavaScript, CSS |
| Backend | PHP (JSON API), Apache `mod_rewrite` |
| Database | MySQL |
| Reports | [KoolReport](https://www.koolreport.com/) core |
| Local server | WAMP (Windows); any Apache + PHP + MySQL stack works |

## Project structure

```text
bloodlink-php/
├── frontend/
│   ├── pages/               PHP-rendered pages (login, register, app, institution, admin, reports)
│   └── static/              css/, js/, uploads/, koolreport_assets/
├── backend/
│   ├── api/index.php        API route table and legacy handlers
│   ├── controllers/         Extracted HTTP controllers (Notification)
│   ├── services/            Business services (Notification, DonorMatching, AdminDashboard)
│   ├── repositories/        SQL / data access
│   ├── includes/            Session, auth, CSRF, helpers, schema helpers
│   ├── reports/             KoolReport classes and views
│   ├── vendor/koolreport/   KoolReport core library
│   ├── sql/                 schema.sql, demo_data.sql, badhon_members.sql
│   ├── data/                bangladesh-locations.json
│   ├── scripts/             admin_access.php (CLI)
│   ├── tests/               Lightweight PHP checks
│   ├── config.php           Environment-based configuration
│   ├── setup.php            Fresh database setup
│   └── migrate.php          Non-destructive migrations
├── docs/                    Architecture, matching, admin notes, ER diagram
├── api/index.php            Stable public API entrypoint
└── *.php                    Stable public page URLs (forward to frontend/pages)
```

The top-level `*.php` files and `api/index.php` are thin entrypoints so public URLs stay stable. Direct web access to `backend/` is blocked by `.htaccess`.

## Getting started (local, WAMP)

### 1. Requirements

- WAMP / XAMPP / any Apache + PHP + MySQL (Apache `mod_rewrite` enabled)
- A modern PHP version with `mysqli`/`pdo_mysql`

### 2. Place the project

Copy the folder to your web root, e.g. `C:\wamp64\www\bloodlink-php`. Start Apache and MySQL (both green).

### 3. Create the database

Open once in your browser:

```text
http://localhost/bloodlink-php/setup.php
```

This creates the `bloodlink` database and any missing tables. It is non-destructive: existing accounts, patients, requests and messages are never deleted. Demo data is added only to a brand-new, empty database.

### 4. Existing database? Run migrations

Back up first (phpMyAdmin → `bloodlink` → Export), then open:

```text
http://localhost/bloodlink-php/migrate.php
```

Existing records are preserved.

### 5. Open the app

```text
http://localhost/bloodlink-php/login.php
```

### Demo accounts

Demo data is sample/test data only. Password for every demo account: `password123`

| Role | Email |
| --- | --- |
| Personal (O+) | rahim@example.com |
| Personal (A+) | karim@example.com |
| Personal (B+) | nabila@example.com |
| Hospital | cityhospital@example.com |
| Hospital | medicalcollege@example.com |

Extra demo donors and institutions are listed in `backend/sql/demo_data.sql`.

## Configuration

Configuration comes from Apache/PHP **environment variables** (see [`backend/.env.example`](backend/.env.example); the file is a template and is **not** loaded automatically).

| Variable | Purpose | Dev default |
| --- | --- | --- |
| `BLOODLINK_ENV` | `development` or `production` | `development` |
| `BLOODLINK_DB_HOST` | MySQL host | `127.0.0.1` |
| `BLOODLINK_DB_USER` | MySQL user | `root` |
| `BLOODLINK_DB_PASS` | MySQL password | *(empty)* |
| `BLOODLINK_DB_NAME` | Database name | `bloodlink` |
| `BLOODLINK_FORCE_HTTPS` | Set `1` behind HTTPS | `0` |
| `BLOODLINK_GMAIL_ADDRESS` | Sender for password-reset codes | – |
| `BLOODLINK_GMAIL_APP_PASSWORD` | Gmail **App Password** (2-Step Verification required) | – |

In production mode the app refuses to start unless all database variables are set. Never use `root` with an empty password on a public server, and never commit real credentials. See [SECURITY_DEPLOYMENT.md](SECURITY_DEPLOYMENT.md).

## Admin access

There is no default admin. Grant access to an existing account from the command line, after running `migrate.php`:

```bash
php backend/scripts/admin_access.php grant admin@example.com
php backend/scripts/admin_access.php revoke admin@example.com "Role change"
```

Details in [docs/phase5-admin.md](docs/phase5-admin.md).

## API overview

All endpoints are served through `api/index.php` and return JSON. State-changing requests require a CSRF token from `GET /api/auth/csrf`.

| Area | Endpoints |
| --- | --- |
| Auth | `/auth/csrf`, `/auth/register`, `/auth/login`, `/auth/logout`, `/auth/me`, `/auth/password-reset/request`, `/auth/password-reset/complete` |
| Account & profile | `/account`, `/account/password`, `/profile`, `/profile/photo` |
| Patients & requests | `/patients`, `/requests`, `/donors/search` |
| Donations | `/donations` |
| Messages | `/messages/conversations` |
| Notifications | `/notifications`, `/notifications/read-all` |
| Institutions | `/institutions`, `/institution/dashboard`, `/dashboard` |
| Locations | `/locations/districts`, `/locations/police-stations` |
| Emergency | `/emergency/zones`, `/emergency/activate` |
| Admin | `/admin/overview`, `/admin/accounts`, `/admin/institutions`, `/admin/requests`, `/admin/donations`, `/admin/audit`, `/admin/health` |

Architecture notes: [docs/architecture.md](docs/architecture.md).

## Database

Schema: [`backend/sql/schema.sql`](backend/sql/schema.sql) (repeatable and non-destructive). See the [ER Diagram](#er-diagram) above.

Main entities: `ACCOUNT`, `PERSONAL_USER`, `INSTITUTION`, `PATIENT`, `BLOOD_REQUEST`, `DONATION`, `MESSAGE`, `USER_NOTIFICATION`, `NOTIFICATION`, `ADMIN_ACCOUNT`, `ADMIN_AUDIT_EVENT`, `PASSWORD_RESET_CODE`, `EMERGENCY_ZONE`, `BADHON_MEMBER`.

## Tests

Lightweight checks, run from the project root:

```bash
php backend/tests/matching.php
php backend/tests/admin_dashboard.php
```

## Deploying to a public server

1. Use PHP + MySQL hosting or a VPS with HTTPS.
2. Create a dedicated, limited MySQL user (not `root`).
3. Set the `BLOODLINK_*` environment variables, with `BLOODLINK_ENV=production`.
4. Import the schema, then protect or remove `setup.php` / `migrate.php` (they already refuse non-local and production HTTP requests).
5. Make sure `frontend/static/uploads/` and `frontend/static/koolreport_assets/` are writable by the web server.

## Notes

- `backend/sql/badhon_members.sql` contains real member contact details. Keep this repository private, or remove that file, before making it public.
- Medical eligibility and blood compatibility decisions remain the responsibility of the clinical team. BloodLink only helps coordinate.

## License

No license has been specified yet. Add a `LICENSE` file before sharing the project publicly. KoolReport core is bundled under its own license (`backend/vendor/koolreport/core/LICENSE`).
