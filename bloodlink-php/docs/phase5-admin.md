# Phase 5 admin dashboard

## Access model and bootstrap

Administrator access is a separate row in `admin_account`; it does not alter `account.account_type`, and registration/profile APIs cannot grant it. After applying the migration, an operator with local command-line access grants access to an existing, active account:

```powershell
php backend/scripts/admin_access.php grant admin@example.com
```

Revoke access with a required reason:

```powershell
php backend/scripts/admin_access.php revoke admin@example.com "Role change"
```

The utility asks the operator to type the target email to confirm a revocation and refuses to revoke the final active administrator. CLI grants and revocations are recorded in `admin_audit_event`. No default credentials or first-visitor promotion are created.

## Migration and local use

Back up the local database, then open `http://localhost/bloodlink-php/migrate.php` once. The migration adds `account_status` and suspension metadata, creates admin/audit tables, and adds status/date indexes. Existing accounts receive the safe `Active` default. No account, request, donation, or institution records are deleted or rewritten.

Run the lightweight checks from the project root with `php backend/tests/admin_dashboard.php` and `php backend/tests/matching.php`. Sign in with the chosen existing account; it will be routed to `admin.php`. The dashboard calls admin-only endpoints through the existing API entrypoint and existing session/CSRF/global rate-limit controls. Account actions have an additional per-admin rate limit.

## Implemented views

- Overview metrics are database counts. Verified donation totals count only `Completed` records with `hospital_approved_at` set. Request and donation status summaries use the existing enums.
- Accounts are searchable/filterable and paginated. Suspension requires a reason; reactivation is supported. Password hashes and contact numbers are not returned. Admin memberships are protected from dashboard suspension and self-lockout. Account status is checked on login, authenticated API requests, and authenticated page loads. Existing blood requests, messages, and donations are retained and are not silently cancelled; a suspended account cannot use them until reactivated.
- Institutions, requests, and donations are paginated, searchable, and read-only where the existing schema/workflow does not authorize an admin transition. Request rows include linked donation state without duplicate rows.
- The admin audit log is append-only through application interfaces. Admin grants/revocations and account status actions share a transaction with their audit record. Existing general security events continue to use the application's configured PHP/Apache error log; those historic events are not imported into the new admin table.
- Health checks perform a real `SELECT 1` and show only environment category plus whether app-error logging/background jobs are configured. Raw logs and server details are not exposed.

## Deliberate limits

The current schema has no institution approval state, user-report/moderation workflow, admin donation-verification authority, or request intervention history. The dashboard does not invent those states or bypass the institution's donation approval workflow. It displays institution registration information and monitors requests/donations without approve/reject controls. A future reporting workflow needs product rules and user-facing submission/report permissions before it can be safely added.

The audit table is protected from ordinary application edits but is not tamper-proof against a database administrator. The local WAMP database was not available during implementation verification, so the migration and live API authorization workflows still need a local integration run after backup.
