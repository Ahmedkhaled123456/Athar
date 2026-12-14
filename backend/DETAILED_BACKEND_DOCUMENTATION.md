# Athar Backend – Detailed Project Documentation

## 1) Project Overview

Athar Back-End is a Laravel 12 REST API that powers the Athar platform. It serves both:

- **Client/Mobile APIs** under `/api/*`
- **Admin APIs** under `/admin/*`

Core product capabilities:

- User and volunteer onboarding + authentication
- Location discovery and accessibility reporting
- Help request lifecycle (requester ↔ volunteer)
- Payments (Paymob card/wallet)
- Notifications and privacy controls
- Moderation and admin analytics/dashboard

---

## 2) Technology Stack

- **Framework:** Laravel 12
- **Language:** PHP 8.2+
- **Auth:** Laravel Sanctum
- **Database:** SQLite (default) or MySQL/MariaDB
- **Queue:** Database queue driver
- **Broadcasting:** Laravel broadcasting channels (Sanctum protected)
- **Payment Provider:** Paymob (card + wallet)
- **Dev Tooling:** Vite + npm scripts

---

## 3) High-Level Architecture

### 3.1 Layers

1. **Routes** (`routes/api.php`, `routes/web.php`) define API surface and middleware policies.
2. **Controllers** (`app/Http/Controllers`) coordinate request handling.
3. **Form Requests** (`app/Http/Requests`) perform validation and authorization checks.
4. **Models** (`app/Models`) represent domain and persistence rules.
5. **Resources** (`app/Http/Resources`) normalize output JSON.
6. **Services** (`app/Services`) encapsulate domain/business integrations (e.g., Paymob analytics/payment logic).
7. **Middleware** enforces role, admin access, and API content negotiation.

### 3.2 API Response Contract

Most API endpoints return a unified envelope:

- Success:
  - `success: true`
  - `data: ...`
  - `message: string|null`
- Error:
  - `success: false`
  - `message: string`
  - `errors: object`

Paginated responses include:

- `data.items`
- `data.meta`
- `data.links`

---

## 4) Directory Structure (Important Paths)

```text
Athar Back-End/
  app/
    Http/
      Controllers/
        Api/
        Admin/
        AdminAuthController.php
      Middleware/
      Requests/
      Resources/
    Models/
    Services/
  bootstrap/app.php
  config/
    athar.php
    paymob.php
  database/
    migrations/
    seeders/
  routes/
    api.php
    web.php
    channels.php
    console.php
  tests/
  README.md
```

---

## 5) Environments & Configuration

## 5.1 Base Environment Variables

From `.env.example`:

- App/runtime: `APP_ENV`, `APP_DEBUG`, `APP_URL`
- DB: `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, etc.
- Session/Queue: `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`

## 5.2 Athar-Specific Config (`config/athar.php`)

- `ATHAR_PLATFORM_FEE_PCT` (default: 30)
- `ATHAR_CLEARANCE_DELAY_DAYS` (default: 3)
- `ATHAR_DASHBOARD_CACHE_SECONDS` (default: 60)
- `ATHAR_ADMIN_LIST_CACHE_SECONDS` (default: 60)

## 5.3 Paymob Config (`config/paymob.php`)

Required for payment flows:

- `PAYMOB_API_KEY`
- `PAYMOB_CARD_INTEGRATION_ID`
- `PAYMOB_WALLET_INTEGRATION_ID`
- `PAYMOB_IFRAME_ID`
- `PAYMOB_HMAC_SECRET`
- `PAYMOB_BASE_URL` (defaults to `https://accept.paymob.com/api`)

> If Paymob values are missing, service initialization throws runtime exceptions.

---

## 6) Authentication, Authorization, and Security

## 6.1 Client Auth (Sanctum)

- Register user/volunteer
- Login
- Token-protected endpoints via `auth:sanctum`
- Session management endpoints supported

## 6.2 Role Enforcement

Middleware aliases in `bootstrap/app.php`:

- `json.accept`
- `api.role`
- `isAdmin`

Role middleware behavior:

- Blocks unauthenticated users (401)
- Blocks disallowed roles (403)
- Blocks unapproved volunteers (`role_verified_at` must be set)

## 6.3 Admin Access

Admin endpoints are under `/admin` and protected with `isAdmin` middleware.
CSRF tokens are excluded for `admin/*` route group in bootstrap configuration.

## 6.4 JSON Error Handling

Custom exception rendering for `api/*`:

- Validation → 422 JSON envelope
- Auth errors → 401 JSON
- Authorization → 403 JSON
- Not found → 404 JSON

---

## 7) Core Domains

## 7.1 Users & Roles

`users` include roles such as:

- `user`
- `volunteer`
- `admin`

Role-related fields:

- `role`
- `role_locked`
- `role_verified_at`
- `is_active`

Volunteer profile fields include languages, availability, documents, and motivation.

## 7.2 Help Requests

The help request domain drives requester-volunteer workflows:

- Creation by requester
- Acceptance/decline/completion by volunteer
- Optional online payment gate (`pending_payment`)
- Settlement fields on completion:
  - `fee_amount_cents`
  - `net_amount_cents`
  - `cleared_at`

Messaging thread exists per request (`help_request_id`).

## 7.3 Locations & Accessibility

- Public listing/details/nearby
- Ratings
- Accessibility contribution upserts
- Place submissions from users for admin moderation

## 7.4 Notifications & Privacy

- Notification listing and read state
- Notification preference settings
- Privacy settings
- Data export request creation and status retrieval

## 7.5 Moderation

- Flags can be created by users
- Admin can request more info, dismiss, or resolve flags

## 7.6 Tutorials

- Public tutorial listing + view tracking
- Admin CRUD for tutorials

## 7.7 Payments

Paymob-backed flows:

- Card checkout session
- Wallet checkout session
- Callback/webhook processing with optional HMAC validation
- Polling endpoints to show/refresh payment status

Payment success can auto-transition help requests from `pending_payment` to `active`.

---

## 8) API Surface

## 8.1 Client API (`/api`)

### Public Endpoints

- `POST /api/auth/register`
- `POST /api/auth/register-user`
- `POST /api/auth/register-volunteer`
- `POST /api/auth/login`
- `GET /api/categories`
- `GET /api/governments`
- `GET /api/tutorials`
- `POST /api/tutorials/{id}/view`
- `GET /api/locations`
- `GET /api/locations/nearby`
- `GET /api/locations/{id}`
- `GET /api/locations/{id}/ratings`
- `POST /api/payments/paymob/callback` (public callback route)

### Authenticated Endpoints (`auth:sanctum`)

- Profile/auth/session management
- Notifications and notification preferences
- Privacy and data export
- Support tickets and account deletion
- Ratings, place submissions, flags
- Accessibility report upsert
- Payments (`card/checkout`, `wallet/checkout`, `refresh`, `show`)
- Help-request messaging

### Role-Restricted: `user`

- `POST /api/locations/report`
- `POST /api/help-requests`
- `GET /api/help-requests/mine`
- `POST /api/help-requests/{id}/pay`
- `POST /api/help-requests/{id}/cancel`
- `POST /api/help-requests/{id}/rate`

### Role-Restricted: `volunteer`

- `POST /api/help-requests/{id}/accept`
- `POST /api/help-requests/{id}/decline`
- `POST /api/help-requests/{id}/complete`
- `POST /api/volunteer/status`
- `GET /api/volunteer/incoming`
- `GET /api/volunteer/active`
- `GET /api/volunteer/history`
- `GET /api/volunteer/impact`
- `GET /api/volunteer/analytics/earnings`
- `GET /api/volunteer/analytics/performance`
- `GET /api/volunteer/analytics/reviews`

## 8.2 Admin API (`/admin`)

### Admin Auth

- `POST /admin/login`
- `POST /admin/logout`
- `GET /admin/me`

### Admin Operations

- Dashboard metrics and analytics (`GET /admin/dashboard`)
- Notifications moderation
- Help request moderation/resolution
- Tutorials CRUD
- Governments and categories management
- Location management + accessibility report upsert
- Place submission review (approve/reject)
- Flag moderation
- Account management + volunteer approval/rejection + volunteer analytics

---

## 9) Real-Time / Broadcasting

Broadcast routes are enabled with Sanctum + JSON middleware.
Channels:

- `user.{userId}` (same user only)
- `volunteer.{volunteerId}` (same volunteer only)
- `volunteers.live` (any volunteer)

Help request lifecycle and message events are broadcast to other clients.

---

## 10) Data Model Summary (Major Tables)

- `users`
- `governments`
- `categories`
- `locations`
- `accessibility_reports`
- `accessibility_contributions`
- `help_requests`
- `messages`
- `payments`
- `volunteer_reviews`
- `volunteer_sessions`
- `notifications`
- `notification_preferences`
- `privacy_settings`
- `place_submissions`
- `flags`
- `support_tickets`
- `data_export_requests`
- Infrastructure: `personal_access_tokens`, `jobs`, `cache`

Migration timeline shows iterative evolution for:

- role and profile expansion
- payment integration (Paymob columns + status flow)
- volunteer analytics schema
- tutorial views, help request pricing fields

---

## 11) Important Business Rules

1. **Volunteer approval gate**
   - Volunteer-restricted endpoints require `role_verified_at`.

2. **Help request completion + payment validation**
   - For online payment requests, completion checks payment state.
   - If payment is pending, completion is blocked.

3. **Settlement calculation on completion**
   - Platform fee = `service_fee * ATHAR_PLATFORM_FEE_PCT`
   - Net payout = `service_fee - fee`

4. **Cash vs card clearing**
   - Cash requests clear immediately when completed.
   - Card/wallet clear via successful Paymob payment flow.

5. **Unified JSON API behavior**
   - API consumers should send `Accept: application/json`.

---

## 12) Local Development Setup

From project root:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
```

Or one-command setup:

```bash
composer run setup
```

Run full dev stack:

```bash
composer run dev
```

This starts:

- Laravel server
- Queue listener
- Pail logs
- Vite server

Backend-only mode:

```bash
php artisan serve
```

---

## 13) Queue, Jobs, and Background Processing

Default queue driver is database.

Run listener:

```bash
php artisan queue:listen --tries=1 --timeout=0
```

Ensure queue tables are migrated before starting workers.

---

## 14) Testing and Quality

Execute tests:

```bash
composer run test
```

or

```bash
php artisan test
```

Recommended additions for long-term maintainability:

- Feature tests for each role-restricted endpoint group
- Payment callback edge-case tests (missing HMAC, fallback scenarios)
- Help request lifecycle state-transition tests

---

## 15) Deployment Notes

Production checklist:

1. `APP_ENV=production`, `APP_DEBUG=false`
2. Configure database and secrets
3. Run migrations:
   ```bash
   php artisan migrate --force
   ```
4. Cache optimizations:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Run queue workers under process manager
6. Serve `public/` through web server (Nginx/Apache)

---

## 16) Known Operational Notes / Troubleshooting

1. **Paymob initialization failures**
   - Verify all required Paymob env vars are set.

2. **Callback signature issues**
   - Confirm `PAYMOB_HMAC_SECRET` and callback URL configuration.

3. **Volunteer access denied on volunteer routes**
   - Confirm `role_verified_at` is set (approved volunteer).

4. **Queue-dependent features delayed**
   - Ensure worker is running and queue tables are healthy.

5. **File upload MIME detection in restricted PHP environments**
   - If environment lacks `finfo` extension, MIME-dependent logic can fail.
   - Keep upload flows resilient to extension availability.

---

## 17) API Consumer Guidelines

- Always send `Accept: application/json`.
- Persist token securely and attach auth where needed.
- Handle common error envelopes uniformly (`success=false`).
- Use polling + callback strategy for payment confirmation.
- Respect role scopes (`user` vs `volunteer` vs `admin`).

---

## 18) Suggested Next Documentation Enhancements

1. Add a machine-readable OpenAPI/Swagger spec generated from routes + requests.
2. Add sequence diagrams for:
   - Help request lifecycle
   - Paymob payment lifecycle
   - Volunteer approval flow
3. Add architecture decision records (ADRs) for payment fallback/HMAC policy.

---

## 19) Quick Reference Commands

```bash
# setup
composer run setup

# run dev services
composer run dev

# migrate database
php artisan migrate

# clear caches
php artisan optimize:clear

# run tests
composer run test

# custom import
php artisan osm:import-places "D:\path\to\places.csv" --wipe=soft
```

---

## 20) Ownership and Scope

This backend is private to the Athar project unless repository owner states otherwise. This document describes the current implemented behavior based on route/controller/service/model configuration in the codebase.
