# BloodLink Architecture

## Current architecture

BloodLink remains a PHP + MySQL application. PHP-rendered pages and JavaScript call the stable API entrypoint at `api/index.php`, which forwards to `backend/api/index.php`. The API entrypoint still contains the legacy route table and many feature handlers. Authentication/session checks and shared SQL/HTTP helpers live in `backend/includes/helpers.php`.

Before the Phase 3 extraction, notification SQL was split between `helpers.php` and API handlers. Notification creation, listing, unread counts, and read-state updates had no single module boundary.

## Current layered direction

```text
PHP pages + JavaScript
          ↓
Stable API entrypoint
          ↓
Legacy API routes ───────── NotificationController
          ↓                         ↓
Feature handlers              NotificationService
                                    ↓
                           NotificationRepository
                                    ↓
                                  MySQL
```

This is an incremental boundary, not a completed rewrite. Notification endpoints keep their existing paths, authorization behavior, JSON response fields, and status codes.

## Responsibilities

- **API entrypoint/router:** normalizes method and path, applies global CSRF/rate-limit rules, then dispatches a handler. Existing non-notification handlers are still functions in `backend/api/index.php`.
- **Controller:** translates notification HTTP requests into service calls, performs role checks through the existing `require_personal()` and `require_institution()` helpers, and writes the JSON response.
- **Service:** exposes notification operations to controllers and business workflows. It contains no route parsing or SQL.
- **Repository:** contains SQL for notification creation, listing, unread counts, and read-state updates. The current connection is injected when the service is first used.
- **Shared includes:** retain session/auth helpers, CSRF and rate limits, response output, and general prepared-query helpers used by legacy handlers.
- **Pages and JavaScript:** render the interface and call API endpoints; they do not access SQL.

## Notification request flow

```text
GET /api/notifications
        ↓
API route dispatch
        ↓
NotificationController::userIndex()
        ↓
require_personal() + NotificationService
        ↓
NotificationRepository::listForUser()/unreadCountForUser()
        ↓
Existing JSON shape: { notifications: [...], unread: n }
```

Business handlers that create notifications still use `notify_user()` and `notify_institution()` compatibility functions. Those now delegate to `NotificationService`, so the inserts use the same repository as reads and read-state changes. Calls remain inside the caller's active transaction when one exists.

## Incremental migration plan

1. Notification is the first extracted module. Keep legacy wrappers until all business handlers are moved behind controllers/services.
2. Extract Patient and donor matching validation/services next, preserving current API DTOs.
3. Extract request and donation workflows together so transaction boundaries remain explicit and testable.
4. Move remaining routes to controllers by domain; retain the public API entrypoint as a compatibility boundary.
5. Add automated tests around pure validators and service transitions before removing legacy functions.

Avoid changing route contracts, response envelopes, or database schema as part of these mechanical extractions. A schema change still requires a reviewed migration and a backup.

## Security and transaction boundaries

The API entrypoint and shared helpers remain responsible for the existing CSRF checks, secure session settings, rate limits, security headers, authorization helpers, prepared SQL, and audit logging. Notification repositories scope reads and updates by the authenticated recipient's user or institution ID. Notification inserts participate in the caller's transaction; the repository does not begin or commit transactions itself.

## Future extension points

- A `DonorMatchingService` can own the current exact-blood-group and location rules, with a replaceable ranking strategy later.
- Message polling can remain a transport detail around a future `MessageService` and `MessageRepository`; this phase does not add WebSockets.
- Avoid adding a dependency container or framework until the extracted modules justify it. Current wiring is explicit and lightweight.
