# Athar

Athar is an accessibility platform for Egypt. It maps places by how usable they actually are for people of determination, and it lets a person request a volunteer companion when they need help getting somewhere or getting something done.

The project was built as a graduation project for the Business Information Systems (BIS) program and was graded A+.

**[Read the team's full graduation project report (PDF)](./Athar%20-%20Graduation%20Project%20Report.pdf)**: the feasibility study, requirements, system design and diagrams, written by the team.

## The problem

Most maps tell you that a place exists. They do not tell you whether it has a step at the door, a lift to the second floor, a usable toilet, or space to turn a wheelchair. For a person with a disability that missing information is the difference between going out and staying home.

Athar answers that question with a shared accessibility record for each place, and adds the part software cannot replace: a volunteer who can go with you.

## What is in this repository

| Folder | What it is |
| --- | --- |
| `frontend/` | The website and the admin dashboard. React 18 + TypeScript + Vite. |
| `backend/` | The REST API. Laravel 12 + PHP 8.2. |

The mobile client that the marketing pages point to ("Download Athar App") is not part of this repository. The API it talks to is, and it is documented below.

## Features

**Public website** (`frontend/src/pages`)

- Home, About, How it works, Tutorials, Volunteer, Contact
- Download / volunteer calls to action and app screenshots
- Accessible layout with keyboard-navigable controls from shadcn/ui

**Admin dashboard** (`frontend/src/pages/admin`, served under `/admin`)

- Login with a Sanctum session, protected routes
- Dashboard with counts and recent activity for tutorials, reports, place submissions and accessibility data
- Places: create, edit and moderate locations, with their accessibility record
- Help requests: review, update and resolve
- Tutorials: full CRUD with video and thumbnail URLs
- Reports: moderation of user flags
- Notifications and accounts, including a volunteer analytics view (impact, earnings, performance, reviews)
- Settings: place submissions and accessibility report management

**Client API** (`backend/routes/api.php`, base path `/api`)

- Accounts: register as user or volunteer, login, email verification by OTP, password change, session listing and revocation, account deletion
- Profile: update, photo upload, stats
- Places: list, nearby search, detail, ratings and reviews
- Accessibility: upsert an accessibility report per place (wide entrance, wheelchair access, elevator, ramp, parking, accessible toilet, notes), plus community contributions
- Place submissions: a user proposes a new place, an admin approves or rejects it
- Flags and reports: report wrong information on a place, track your own reports
- Help requests: a user creates a request, pays for it, cancels or rates it; a volunteer sets availability, sees incoming requests, accepts, declines, completes, and messages the user in a thread
- Volunteer analytics: impact, earnings, performance and reviews
- Payments: Paymob card and wallet checkout, with a callback endpoint that verifies the HMAC signature
- Notifications, notification preferences, privacy settings, data export requests, support tickets
- Categories, governorates and tutorials for the content side of the app

**Admin API** (`backend/routes/web.php`, base path `/admin`) covers the same domains for the dashboard: accounts and volunteer approvals, places, categories, governorates, help requests, tutorials, notifications, place submissions, flags, and the dashboard summary payload.

## The data side

If you are reading this as a data or BI portfolio piece, the interesting parts are here:

- `backend/database/migrations` defines the whole relational schema: users with roles and volunteer application fields, governorates, categories, locations, accessibility reports and contributions, ratings and reviews, help requests and their message threads, volunteer sessions, payments, flags, tutorials, notifications, notification preferences, privacy settings and data export requests.
- `backend/app/Services` holds the analytics: `VolunteerAnalyticsService`, `VolunteerEarningsService`, `VolunteerPerformanceService` and `VolunteerReviewsService` compute impact, earnings, performance and review metrics for each volunteer.
- `backend/app/Http/Controllers/Admin/AdminDashboardController.php` builds the dashboard payload (counts, recent activity, top volunteers, accessibility overview) that the admin frontend charts with Recharts.
- `backend/database/seeders/DemoDataSeeder.php` generates a realistic dataset (governorates, categories, 140 places, 40 volunteers, 120 help requests, payments and reviews) so the analytics can be explored without real data.

## Stack

**Frontend**

- React 18, TypeScript, Vite 6
- Tailwind CSS with shadcn/ui (Radix primitives)
- React Router 6, react-hook-form, Recharts for the dashboard charts, sonner for toasts, lucide-react for icons

**Backend**

- Laravel 12 on PHP 8.2+
- Laravel Sanctum for token and session auth
- Eloquent models, form request validation, API resources
- SQLite by default, MySQL or MariaDB supported
- Database queue driver for queued jobs and mail
- Paymob for card and wallet payments
- PHPUnit feature tests under `backend/tests`

## How the two parts fit together

The frontend is a single-page app that talks to the Laravel API over HTTP.

1. `frontend/src/utils/server-api.ts` is the only place that builds requests. It reads the API origin from `VITE_API_BASE_URL`, falling back to `http://localhost:8000`.
2. Requests are sent with `credentials: 'include'`, so the Sanctum session cookie issued by the backend is reused. Both sides therefore have to run on origins you control, and the backend CORS config must allow the frontend origin.
3. Client screens call `/api/*`. Admin screens call `/admin/*` and are wrapped in `ProtectedRoute`, which checks the session through `GET /admin/me`.
4. The API returns a common envelope (`success`, `data`, `message`, `errors`), which `server-api.ts` unwraps before the pages see it.

`frontend/src/supabase/functions` holds an early Supabase edge function prototype (a key-value store for places, requests and settings). The running application does not use it; all data goes through the Laravel API.

## Running the backend

Requirements: PHP 8.2+, Composer, and Node.js if you want the Vite assets.

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

The API is then on `http://localhost:8000`.

Optional data and accounts:

```bash
# Demo data: governorates, categories, places, volunteers, help requests
php artisan db:seed --class=DemoDataSeeder

# One admin account, read from ADMIN_EMAIL and ADMIN_PASSWORD in .env
php artisan db:seed --class=SingleAdminSeeder
```

Queued jobs (mail, notifications) need a worker:

```bash
php artisan queue:listen --tries=1 --timeout=0
```

`composer run dev` starts the server, the queue worker, the log viewer and Vite together. `composer run test` runs the test suite.

## Running the frontend

Requirements: Node.js 18+.

```bash
cd frontend
npm install
```

Create `frontend/.env.local`:

```env
VITE_API_BASE_URL=http://localhost:8000
```

```bash
npm run dev     # development server
npm run build   # production build into frontend/build
```

Open the site on the same host the backend CORS config expects, then use `/admin/login` for the dashboard with the admin account you seeded.

## Configuration

Everything that is deployment specific is read from the environment. See `backend/.env.example` for the full list. The ones that matter:

- `APP_URL`, `APP_ENV`, `APP_DEBUG`
- `DB_CONNECTION` and the matching database settings
- `PAYMOB_API_KEY`, `PAYMOB_CARD_INTEGRATION_ID`, `PAYMOB_WALLET_INTEGRATION_ID`, `PAYMOB_IFRAME_ID`, `PAYMOB_HMAC_SECRET` for payments
- `MAIL_*` for the OTP and payment confirmation emails
- `ADMIN_EMAIL`, `ADMIN_PASSWORD` for the first admin account
- `VITE_API_BASE_URL` for the frontend

Payments do not work without Paymob credentials. Everything else runs on the defaults.

## API reference

`backend/DETAILED_BACKEND_DOCUMENTATION.md` describes the architecture and response contract. Two Postman collections are included in `backend/` and can be imported directly:

- `Athar.postman_collection.json`
- `Athar_MERGED_Mobile_Admin.postman_collection.json`

## Security notes

Nothing sensitive is committed. A few things were changed before this repository was published:

- The Supabase project reference and anon key that were hardcoded in `frontend/src/utils/supabase/info.tsx` are now read from `VITE_SUPABASE_PROJECT_ID` and `VITE_SUPABASE_ANON_KEY`.
- The demo admin password that was hardcoded in `database/seeders/DemoDataSeeder.php` is now read from `DEMO_ADMIN_PASSWORD`, or generated randomly when it is not set.
- The admin login page no longer prints a demo email and password on screen.
- `admin_smoke.php` reads its credentials from `SMOKE_ADMIN_EMAIL` and `SMOKE_ADMIN_PASSWORD` instead of falling back to a hardcoded pair.
- Local debugging artifacts from the original working folder (Laravel log excerpts, dumped login responses, module lists) were left out, as was the generated `frontend/build` output.

Payment gateway keys, database credentials and mail credentials were already environment based and were never in the source.

## Notes

- The code comments and the seed data are in English, the product is designed for the Egyptian market (governorates, Paymob, EGP payments).
- `frontend/src/*.html` are the first static HTML mockups of the public pages, kept for reference. The React pages in `src/pages` are the ones the app serves.
