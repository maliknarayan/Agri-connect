# AgriConnect

AgriConnect is an agriculture marketplace and farmer community platform. This repository contains the **Phase 1 (Foundation)** module and the **Phase 2 (Produce Marketplace Core)** module: a Laravel REST API in `backend/` and a Vue 3 single-page application in `frontend/`, with full API documentation in [`docs/API.md`](docs/API.md).

Phase 2 delivers farmer produce listings, the public produce catalog/detail pages and admin produce moderation. **Not** part of Phase 2: cart, orders, payments, equipment rental, community, messaging and notifications. The equipment owner workspace remains a real authenticated landing page stating those tools come in a later phase; account settings work for that role.

---

## Phase 2 scope — Produce marketplace core

| Area | Delivered |
| --- | --- |
| Categories | Master `product_categories` table seeded by `ProductCategorySeeder` with 8 active categories (`Vegetables`, `Fruits`, `Grains & Cereals`, `Pulses & Legumes`, `Spices & Condiments`, `Flowers & Plants`, `Dairy & Farm Products`, `Other Produce`), ordered by `sort_order`; `GET /api/categories` returns active categories with a `listings_count` that counts only publicly visible listings |
| Produce listings | Farmer-owned listings linked to one of the farmer's farms and a category: title (120), description, unit (`kg`, `quintal`, `tonne`, `dozen`, `piece`, `bunch`, `litre`, `bag`), price per unit, available quantity, status and up to 5 images (JPG/JPEG/PNG/WebP, 4 MB each) stored under `produce/{listingId}` |
| Status lifecycle | New listings are `pending`. Editing a pending listing keeps it pending; editing an approved listing keeps it approved; editing a rejected listing resubmits it to `pending` and clears the rejection reason/review timestamps. Admins can approve pending or rejected listings and reject pending or approved listings (takedown) with a required reason (5–500 characters); approved listings stay live when edited unless stock reaches zero |
| Farmer produce workspace | `/farmer/produce`: list own listings, create, edit and delete; choose farm/category/unit, price and stock; manage existing/new photos (removal + additions, max 5 total); rejected feedback banner and resubmit flow; warns and links to farms when the farmer has no farm yet; deleting a listing deletes its image files, deleting a farm removes its listings and their image files |
| Public marketplace | `/marketplace`: search (title, description, category name or farm name), category, state → district and unit filters, sort (`newest`, `price_asc`, `price_desc`), pagination (default 9, clamped 3–24) and query-string sync; `/marketplace/:id` gallery and full listing detail. Public visibility = status `approved` **and** stock > 0 **and** approved farmer profile **and** active category; non-visible or unknown listings return `404`; `rejection_reason`/`rejected_at` are never exposed publicly |
| Admin produce moderation | `/admin/produce`: pending/approved/rejected tabs, search and category filter, pagination, approve/reject actions with confirmation and required rejection reason. Approving a listing from an unverified farmer or with zero stock succeeds but warns that it remains hidden; approved/hidden listings are flagged for oversight. Dashboard adds pending/approved/rejected/total produce counters |
| RBAC additions | `produce.manage` (farmer role) and `produce.review` (super admin; `super_admin` bypasses all checks). Farmer role now syncs `farms.manage` + `produce.manage` |
| Audit trail additions | `produce.created`, `produce.updated`, `produce.resubmitted`, `produce.deleted`, `admin.produce_approved`, `admin.produce_rejected` (with `reason` property) |
| Frontend | 24 views total (4 new: public marketplace, produce detail, farmer produce management, admin produce moderation); home page marketplace preview, dashboard quick links and sidebar entries; new `produce.service.js`; loading, empty and error states throughout |
| Demo data | 4 seeded produce listings — 2 approved (Organic Bananas, Alphonso Mangoes) and 2 pending (Fresh Cow Milk, Nashik Red Onions) |
| Documentation | This README and [`docs/API.md`](docs/API.md) updated for every Phase 2 endpoint, resource and rule |

---

## Phase 1 scope — Foundation

| Area | Delivered |
| --- | --- |
| Authentication | Farmer/buyer registration, login with email or mobile, logout, forgot/reset password (Laravel broker, reset link targets the frontend), Laravel Sanctum Bearer tokens |
| Access control | RBAC with `super_admin`, `farmer`, `buyer`, `equipment_owner`; permissions (`users.view`, `users.manage`, `farmers.review`, `farms.manage`, `reports.view`, `locations.manage`, `settings.manage`); multi-role capable schema; `role`, `permission` and `active` middleware; route guards in the SPA |
| Location master | Real Maharashtra LGD dataset (`backend/database/data/maharashtra_locations.csv`): 1 state, 36 districts, 358 talukas, 44,810 villages, served through cascading public endpoints |
| Farmer registration | Creates user + role + pending farmer profile + **first farm** in one transaction; farmer can sign in while pending but only approved farmers appear publicly |
| Buyer registration | Creates user + role + buyer profile |
| Admin moderation | Approve pending farmer registrations or reject them with a reason (a previously rejected farmer can be approved later); approval takes effect in the public directory immediately |
| User administration | Paginated/searchable/filterable user list, activate/deactivate accounts (deactivation revokes tokens), self-deactivation blocked |
| Farm management | Full CRUD for a farmer's own farms, primary-farm rules, "at least one farm" rule, up to 5 images per farm (JPG/PNG/WebP, 4 MB each), image removal and file cleanup |
| Profiles & account | Farmer profile (farming type, crops, location), buyer profile (buyer type, location), account details (name, mobile, avatar upload/removal), password change (signs out other sessions) |
| Admin insight | Dashboard stats, 6-month registration chart data, recent registrations, Chart.js charts in the UI |
| Audit trail | Activity logs for registration, admin logins, password reset, approvals/rejections, account status changes and farm changes; filterable admin log view |
| Frontend | 20 Phase 1 views: public marketing/directory pages, auth flows, admin, farmer, buyer and equipment-owner workspaces, shared account settings; loading/empty/error states, responsive layouts, PrimeVue + Tailwind v4 design system |
| Documentation | This README and the endpoint/payload reference in [`docs/API.md`](docs/API.md) |

---

## Tech stack

- **Backend:** Laravel 13.48, PHP 8.3+, Laravel Sanctum 4.5 (personal access tokens), Eloquent API Resources, MySQL 8+ (verified on MySQL 9.1.0), PHPUnit feature tests.
- **Frontend:** Vue 3.5 (Composition API, JavaScript), Vite 8.4, Vue Router 4.6, Pinia 3, PrimeVue 4.5 + `@primeuix/themes`, Tailwind CSS v4, Axios, Chart.js 4, `@lucide/vue`, Plus Jakarta Sans variable font.
- **Local services:** database-backed cache, sessions and queue (no Redis or queue worker required); `MAIL_MAILER=log` for local development.

### Repository layout

```text
agri-connect/
├─ backend/                 Laravel 13 API
│  ├─ app/                  Controllers, services, requests, resources, middleware, models, enums
│  ├─ database/
│  │  ├─ data/maharashtra_locations.csv
│  │  ├─ migrations/        RBAC, locations, profiles, farms/images, activity logs, product categories, produce listings/images
│  │  └─ seeders/           DatabaseSeeder (roles/permissions → locations → product categories → admin → demo users/listings)
│  ├─ routes/api.php        Complete API route map
│  └─ tests/                PHPUnit feature/unit tests (102 tests)
├─ frontend/                Vue 3 SPA
│  └─ src/{views,components,layouts,router,services,stores,utils}
├─ docs/API.md              API reference: envelopes, errors, payloads, permissions, examples
└─ README.md
```

---

## Runtime note (Local-wamper)

On the machine this project was prepared on, `C:\misc-project\Local-wamper` is currently a **Phase 1 shell only**: its `runtimes/` and `downloads/` directories are empty and it contains no PHP or MariaDB runtime. It was not modified and **cannot run AgriConnect yet**.

AgriConnect is runtime-agnostic — it contains no WAMP/Laragon/XAMPP-specific code. Verification for this phase used the PHP 8.3.14 and MySQL 9.1.0 binaries already installed under `C:\wamp64`, with MySQL listening on `127.0.0.1:3306`. Any PHP 8.3+ / MySQL 8+ setup works once `Local-wamper` is populated (or you use another stack); just point `DB_*` in `backend/.env` at the running database and adjust `APP_URL` / `FRONTEND_URL` as described below.

---

## Prerequisites

- **PHP 8.3+** with standard Laravel extensions: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, `xml`.
- **Composer 2**.
- **MySQL 8.0+** (tested with MySQL 9.1.0).
- **Node.js `^20.19.0` or `>=22.12.0`** (required by Vite 8; tested with Node 24.11.0) and npm.

On Windows, make sure `php`, `composer` and `mysql` are on `PATH`. On the preparation machine they were added per session with:

```powershell
$env:Path = "C:\wamp64\bin\php\php8.3.14;C:\wamp64\bin\mysql\mysql9.1.0\bin;$env:Path"
```

If Composer is available only as `composer.phar`, use `php composer.phar <command>` in place of `composer <command>` below.

---

## Local setup (Windows PowerShell)

### 1. Create the databases

Start MySQL, then run (root has an empty password in a default WAMP setup):

```powershell
mysql -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS agriconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS agriconnect_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

- `agriconnect` is used by the app.
- `agriconnect_testing` is used only by `php artisan test` (configured in `backend/phpunit.xml`).

### 2. Backend

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan storage:link
```

Review `backend/.env` before migrating — at minimum the database block and the two URLs:

```dotenv
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agriconnect
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=public
```

Then create the schema and seed it:

```powershell
php artisan migrate --seed
```

Seeding the full location dataset takes roughly 15–20 seconds and creates 1 state, 36 districts, 358 talukas and 44,810 villages. The same seed also creates 8 product categories, the sample accounts and 4 demo produce listings. See [Seeding controls](#seeding-and-environment-controls) if you want a faster or smaller seed.

`php artisan storage:link` creates a junction from `backend/public/storage` to `backend/storage/app/public`; uploaded farm images and avatars are served from `{APP_URL}/storage/...`, so `APP_URL` must be the URL your browser uses to reach the API.

### 3. Frontend

```powershell
cd ..\frontend
npm install
Copy-Item .env.example .env
```

`frontend/.env.example` contains:

```dotenv
VITE_API_BASE_URL=http://localhost:8000/api
```

If `frontend/.env` is missing, the Axios client falls back to the same URL.

### 4. Run the app

Use two terminals from the repository root:

```powershell
# Terminal 1 — API
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
# Terminal 2 — SPA
cd frontend
npm run dev
```

Open **http://localhost:5173**.

- Vite is configured with `strictPort: true` on port `5173`; it will fail rather than silently pick another port.
- The API allows browser origins listed in `FRONTEND_URL` only. If you open the SPA from a different origin (for example `http://127.0.0.1:5173`, or `npm run preview` on port `4173`), set `FRONTEND_URL` in `backend/.env` to that exact origin (comma-separated if you need several) and restart `php artisan serve`.
- Forgot-password emails are written to `backend/storage/logs/laravel.log` in local development. Open the reset link from that log to reach `http://localhost:5173/reset-password?...`.

### 5. Production build check

```powershell
cd frontend
npm run build
```

Vite writes the production bundle to `frontend/dist/` (git-ignored). The frontend uses HTML5 history routing, so a production web server must be configured to fall back to `index.html`; `npm run preview` is a quick local way to inspect the build (update `FRONTEND_URL` to `http://localhost:4173` first if you want the preview to call the API from the browser).

---

## Sample accounts

`DatabaseSeeder` seeds these development accounts. They are for local development only.

| Role | Name | Email | Mobile | Password | Notes |
| --- | --- | --- | --- | --- | --- |
| `super_admin` | AgriConnect Admin | `admin@agriconnect.test` | `9876543210` | `Admin@12345` | Can access `/admin` |
| `farmer` (approved) | Ramesh Patil | `farmer@agriconnect.test` | `9876500001` | `Farmer@12345` | Organic; Pune → Haveli; two farms: **Patil Organic Farm** (primary, 5.50 acre, drip) and **Sahyadri Fruit Orchard** (2.50 acre, sprinkler); crops Banana, Mango, Tomato, Milk; produce listings: Organic Bananas (approved), Alphonso Mangoes (approved), Fresh Cow Milk (pending) |
| `farmer` (pending) | Sunita Jadhav | `farmer.pending@agriconnect.test` | `9876500002` | `Farmer@12345` | Natural; Nashik → Dindori; one farm **Jadhav Natural Farm** (3.00 acre, drip); crops Grapes, Onion, Tomato; produce listing: Nashik Red Onions (pending; approval stays hidden until the farmer is verified) |
| `buyer` | Priya Sharma | `buyer@agriconnect.test` | `9876500003` | `Buyer@12345` | Household buyer; Pune → Haveli |
| `equipment_owner` | Mahesh Shinde | `equipment@agriconnect.test` | `9876500004` | `Equipment@12345` | Sees the equipment-owner placeholder workspace and working account settings |

Seeded demo produce listings (`DemoUserSeeder`):

| Listing | Category | Farm | Unit | Price | Stock | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Organic Bananas | Fruits | Sahyadri Fruit Orchard (Ramesh) | kg | ₹45.00 | 250 | approved (public) |
| Alphonso Mangoes | Fruits | Sahyadri Fruit Orchard (Ramesh) | dozen | ₹650.00 | 80 | approved (public) |
| Fresh Cow Milk | Dairy & Farm Products | Patil Organic Farm (Ramesh) | litre | ₹55.00 | 120 | pending |
| Nashik Red Onions | Vegetables | Jadhav Natural Farm (Sunita) | kg | ₹28.00 | 500 | pending |

Seeded demo produce listings carry no images; farmers upload photos from the My produce workspace.

You can sign in with either the email address or the 10-digit mobile number. The demo seeder assigns each farmer the first village alphabetically in their taluka (Agalambe in Haveli for Ramesh, Ahiwantwadi in Dindori for Sunita) so that the State → District → Taluka → Village hierarchy is valid. If you seed only a subset of districts, keep both `Pune` and `Nashik`.

Password overrides are read from the backend environment when seeding:

| Variable | Default |
| --- | --- |
| `ADMIN_SEED_PASSWORD` | `Admin@12345` |
| `DEMO_FARMER_PASSWORD` | `Farmer@12345` (applies to both seeded farmers) |
| `DEMO_BUYER_PASSWORD` | `Buyer@12345` |
| `DEMO_EQUIPMENT_PASSWORD` | `Equipment@12345` |

> **Production caution:** `DemoUserSeeder` skips itself when `APP_ENV=production`, but `AdminUserSeeder` runs whenever `DatabaseSeeder` runs. Never run the default seed in production without setting a strong `ADMIN_SEED_PASSWORD` (or avoid seeding there). `equipment_owner` is not self-registerable; it exists through seeding or future admin tooling.

---

## Seeding and environment controls

### Locations

`LocationSeeder` reads `backend/database/data/maharashtra_locations.csv` and honours two environment variables (set them in `backend/.env` or the shell before running `php artisan db:seed`):

| Variable | Effect |
| --- | --- |
| `LOCATION_SEED_DISTRICTS` | Comma-separated district names to seed (for example `Pune,Nashik`). Empty/unset seeds all 36 districts. **Include `Pune` and `Nashik` if you want the demo accounts**, because `DemoUserSeeder` looks up Haveli (Pune) and Dindori (Nashik). |
| `LOCATION_SEED_VILLAGES_PER_TALUKA` | Maximum villages per taluka. `0` or unset seeds every village (44,810 total). |

Example quick seed for development:

```powershell
$env:LOCATION_SEED_DISTRICTS = "Pune,Nashik"
$env:LOCATION_SEED_VILLAGES_PER_TALUKA = "25"
php artisan migrate:fresh --seed
```

Tests always use `LOCATION_SEED_DISTRICTS=Pune,Nashik` and `LOCATION_SEED_VILLAGES_PER_TALUKA=2` from `phpunit.xml`, so the test suite stays fast and independent of your `.env` seeding values.

### Environment reference (backend)

| Variable | Purpose / notes |
| --- | --- |
| `APP_URL` | Public URL of the API; used to build `/storage/...` file URLs (`http://localhost:8000` locally) |
| `FRONTEND_URL` | Allowed CORS origin(s), comma-separated; also the base of password reset links (`http://localhost:5173` locally) |
| `APP_TIMEZONE` | Application timezone; `.env.example` sets `Asia/Kolkata`, framework fallback is `UTC` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL connection (database `agriconnect`) |
| `FILESYSTEM_DISK` | `public` — uploads live in `backend/storage/app/public`, exposed via `public/storage` |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `database` — no Redis or queue worker needed |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS` | `log` locally; reset emails go to `backend/storage/logs/laravel.log`. Use SMTP in production |
| `ADMIN_SEED_PASSWORD`, `DEMO_*_PASSWORD` | Sample account passwords used at seed time |
| `LOCATION_SEED_DISTRICTS`, `LOCATION_SEED_VILLAGES_PER_TALUKA` | Location seeding controls (above) |

`frontend/.env.example` only needs `VITE_API_BASE_URL`.

### Security behaviour worth knowing

- **Passwords:** minimum 8 characters with at least one letter and one number (`Password::defaults`). Password change revokes all other sessions; password reset revokes every token.
- **Tokens:** Sanctum personal access tokens (`agri-connect-web`) with no expiry; sent as `Authorization: Bearer ...`. They are revoked on logout (current token), password change (other tokens), password reset (all tokens) and admin deactivation (all tokens). The SPA keeps the token in `localStorage` under `agriconnect.token`; treat XSS as a session-compromise risk and add a CSP before production.
- **CORS:** restricted to `FRONTEND_URL`, no credentialed cross-site requests, allowed headers `Accept, Authorization, Content-Type, X-Requested-With`.
- **Rate limits:** 90 requests/minute per user (or IP) for `/api/*`; 12 requests/minute per IP for register, login, forgot-password and reset-password. Exceeded limits return the JSON `429` envelope; run `php artisan cache:clear` locally to reset counters.
- **Public directory:** only approved farmers are visible, and their profile intentionally exposes name, email, mobile, address, location and farms so buyers can make contact. Pending/rejected profiles return `404` publicly, and `rejection_reason` is visible only to the farmer themself and super admins.
- **Uploads:** avatars ≤ 2 MB, farm images ≤ 4 MB each and ≤ 5 per farm, produce listing images ≤ 4 MB each and ≤ 5 per listing (JPG, JPEG, PNG, WebP). Replaced/removed files are deleted from disk. Deleting a farm deletes its images and its produce listings (with their image files); deleting a listing deletes its image files. `APP_URL` must be correct or generated file URLs will point to the wrong host.
- **Marketplace visibility:** a produce listing is public only when its status is `approved`, `available_quantity > 0`, its farmer profile is `approved` and its category is active. Non-visible listings return `404` on public endpoints. `rejection_reason` and `rejected_at` are included only for the owning farmer or a `super_admin`.

---

## Frontend routes

| Area | Routes | Access |
| --- | --- | --- |
| Public | `/`, `/farmers`, `/farmers/:id` (profile ID), `/marketplace`, `/marketplace/:id` (produce listing ID), `/forbidden`, catch-all `NotFound` | Everyone |
| Auth | `/login`, `/register`, `/forgot-password`, `/reset-password` | Guests only; signed-in users are redirected to their dashboard |
| Farmer | `/farmer`, `/farmer/farms`, `/farmer/produce`, `/farmer/profile`, `/farmer/account` | Role `farmer` |
| Buyer | `/buyer`, `/buyer/profile`, `/buyer/account` | Role `buyer` |
| Equipment owner | `/equipment-owner` (coming-soon workspace with account details), `/equipment-owner/account` | Role `equipment_owner` |
| Super admin | `/admin`, `/admin/farmers`, `/admin/produce`, `/admin/users`, `/admin/activity-logs`, `/admin/account` | Role `super_admin` |

Route guard behaviour (`frontend/src/router/index.js`):

- Visiting a protected page while signed out goes to `/login?redirect=<original path>`; a successful login returns there (or to the role dashboard when no redirect was requested).
- A signed-in user without the required role goes to `/forbidden` ("Access restricted").
- `guestOnly` pages redirect signed-in users to their dashboard. For multi-role users the dashboard priority is `super_admin` → `farmer` → `buyer` → `equipment_owner`.
- The Axios interceptor dispatches `agriconnect:unauthorized` on `401` or a deactivated `403`; a global listener in `main.js` clears the local session and, when the user was inside a protected area, sends them to `/login?reason=session&redirect=<path>` with an explanation.

Other frontend notes:

- Every view displays loading, empty and error states for API-driven content; forms surface server validation errors inline.
- `src/services/` contains one module per API domain (`auth`, `profile`, `farm`, `farmer`, `location`, `produce`, `admin`) over a shared Axios instance in `src/services/api.js`.
- Pinia stores: `auth` (session, roles, dashboard path) and `location` (cached, de-duplicated cascading State → District → Taluka → Village lookups).
- Phase 2 views: `views/public/MarketplaceView.vue`, `views/public/ProduceDetailView.vue`, `views/farmer/FarmerProduceView.vue`, `views/admin/AdminProduceView.vue`; reusable cards in `components/produce/` (`ProduceCard`, `ManageProduceCard`). The public marketplace keeps filters and page in the URL query string, and the admin moderation view does the same for tab/search/category/page.
- Timestamps from the API are ISO-8601 with offset; UI formatting uses `src/utils/format.js`.

---

## Testing and verification

### Automated backend tests

Make sure MySQL is running and the `agriconnect_testing` database exists (step 1 above), then:

```powershell
cd backend
php artisan test
```

- Uses the `testing` environment from `phpunit.xml` (`agriconnect_testing`, array cache/session, array mail, location seeding limited to Pune and Nashik with 2 villages per taluka).
- **Last run (2026-12-18, after Phase 2): 102 tests passed, 899 assertions (full `composer test`, ~202 seconds).**
- Phase 1 coverage: registration validation and transactional profile/first-farm creation, login and inactive-account handling, role and permission middleware, locations, public directory visibility, farms CRUD and image rules, primary-farm behaviour, account and profile updates, password change, password reset and token revocation, admin approvals/rejections, user status changes with token revocation, dashboard stats, activity-log filtering, and `super_admin` bypass.
- Phase 2 coverage: `ProduceCatalogTest` (category list/counts, public listing visibility and filters/search/sort/pagination, detail 404s and hidden review fields), `FarmerProduceTest` (ownership, validation, status lifecycle/resubmission, image upload/removal/5-image limit/file cleanup, delete), and `Admin/AdminProduceModerationTest` (moderation tabs/search/category/per_page, approve/reject validation, hidden approved listings, audit logs, dashboard counters).
- `composer test` runs `php artisan config:clear` and then `php artisan test` as well.
- Ensure the test suite does not point at your development database: `phpunit.xml` fixes `DB_DATABASE=agriconnect_testing`.

### Frontend build

```powershell
cd frontend
npm run build
```

- Verified passing (exit code 0, Vite production bundle in `frontend/dist/`, ~1.8 seconds). Vite prints its non-blocking "some chunks are larger than 500 kB" advisory (the main entry bundle is about 738 kB minified, 181 kB gzipped); the build still succeeds, and code-splitting can be tuned later. There is no separate frontend unit-test suite in this phase; UI behaviour was verified by browser smoke tests below.

### Live smoke checks performed on 2026-12-18

The smoke harnesses were throwaway scripts kept outside the repository (not part of the app or test suite), run against `php artisan serve` on `127.0.0.1:8000` with the seeded dev database and Vite dev server on `localhost:5173`.

**Phase 1 (run before Phase 2 changes):**

1. **API smoke: 95/95 checks passed.** Covered location endpoints and hierarchy validation, public directory and detail, logins and wrong-password `422`, active-account rules, CORS preflight for allowed and disallowed origins, RBAC `403`s, farmer and buyer registration (`201`, pending farmer profile with auto-primary farm, buyer profile only), duplicate/hierarchy/role `422`s, farm CRUD with image upload/serving/limit/cleanup, primary promotion/demotion, last-farm `422`, account details and avatar upload/removal, farmer/buyer profile updates, password change, admin pending list/approve/reject/re-approve `422` and public visibility, dashboard stats/6-month series/recent registrations, roles list, user filters, deactivation → `401` on old token → login `403` → reactivation → login, self-deactivation `422`, activity-log filtering/search, forgot/reset password via the logged link plus invalid-token `422` and token revocation, and logout.
2. **Headless Chrome UI smoke (CDP): 50/50 checks passed.** Covered public home/hero, featured farmers, farmer card → detail, unknown-farmer error state, catch-all `NotFound`, guest-route redirect to `/login?redirect=...`, empty form and wrong-credential errors, admin login/dashboard stats/Chart.js canvases/recent registrations/approval/deactivation/re-activation/activity log/account prefill/sign-out, farmer dashboard/farm add-edit-delete/profile/account/role-guard-to-forbidden/sign-out, buyer dashboard/profile/account/role guard/sign-out, equipment-owner placeholder/account/sign-out, and UI registration for a farmer (validation error, cascading selects, crops chips, declaration, pending dashboard with first farm, admin approval, appearance in public directory and detail) and a buyer (dashboard with buyer type). **No console or page errors**; the only two non-2xx network responses were the intentional wrong-password `422` and unknown-farmer `404`.

**Phase 2 (run after all Phase 2 backend and frontend changes):**

3. **Produce API smoke: 101/101 checks passed.** Covered public categories (active only, visible-listing counts), marketplace catalog filters/search/sort/pagination, public detail and 404s for pending/unknown listings, `401`/`403` RBAC on farmer and admin produce routes, farmer listing CRUD with validation, ownership checks, multipart image upload/removal/limit/cleanup, status lifecycle and resubmission, admin list filters/pagination, approve/reject lifecycle and rejection validation, hidden approvals for unverified farmers and zero-stock listings, dashboard produce counters, audit actions, listing delete and farm-delete cascade file cleanup, and logout.
4. **Produce headless Chrome UI smoke (CDP): 84/84 checks passed.** Covered the home fresh-produce section and marketplace CTA, `/marketplace` count/search/category/district/unit/sort filters with URL sync and empty states, `/marketplace/:id` gallery fallback, price, stock, farmer/farm details and profile link, friendly 404s for pending/unknown listings, 390px mobile overflow checks on marketplace and detail, guest redirects from `/farmer/produce` and `/admin/produce`, farmer dashboard shortcuts and `/farmer/produce` (create with inline server validation, edit, delete confirmation, rejection reason + resubmit flow), admin dashboard produce counters and CTA, `/admin/produce` default pending tab, search/category filters, approve (verified live and unverified-farmer hidden warning), approved-tab live/hidden flags, reject with inline reason validation, rejected-tab reason display, public visibility of rejection, resubmitted listing returning to the pending queue, and buyer dashboard/header marketplace links and sign-out. **No console or page errors**; the only four non-2xx network responses were the intentional empty-listing `422` and three `404`s for hidden/unknown produce details.

After the final Phase 2 smoke run, the development database was reset with `php artisan migrate:fresh --seed` and uploaded test files, smoke tokens, logs and temporary browser profiles were removed. The dev database was left at the clean seeded baseline: 5 users, 2 farmer profiles (1 pending), 1 buyer profile, 3 farms, 8 product categories, 4 produce listings (2 approved, 2 pending), 0 farm images, 0 listing images, 0 activity logs, 0 tokens; locations 1 / 36 / 358 / 44,810.

### Resetting your local database

```powershell
cd backend
php artisan migrate:fresh --seed
php artisan cache:clear
Remove-Item -Recurse -Force storage\app\public\produce, storage\app\public\farms, storage\app\public\avatars -ErrorAction SilentlyContinue
```

`migrate:fresh` drops and rebuilds all tables; the last line clears uploaded files that would otherwise be orphaned in `storage/app/public`. Do not run this against data you want to keep.

---

## Known notes and deferred items

- **`Local-wamper`** is a Phase 1 shell and was not modified — see [Runtime note](#runtime-note-local-wamper).
- **`laravel/boost`:** `backend/AGENTS.md` (Laravel scaffold guidance) asks for `composer require laravel/boost --dev` and `php artisan boost:install`. That has been intentionally skipped so far pending request; run those two commands later if you want Boost's MCP tools and generated guidelines.
- **Equipment owner module:** deferred to a later phase; only the role, seeded account, placeholder workspace and account settings exist today.
- **Future modules:** cart/orders, payments, equipment rental bookings, messaging/community and notifications are not implemented. Produce listings, categories, the public marketplace and admin produce moderation are implemented in Phase 2 (see above). Permissions `locations.manage` and `settings.manage` exist in the RBAC seed for future admin tools but no endpoint uses them yet.
- **Email:** local development logs reset links instead of sending mail; configure SMTP (and a queue worker if you queue mail) for real delivery.
- **Role management:** multi-role support exists in the schema and guards (`UserResource.roles`, role priority), but there is no API/UI for assigning additional roles to an existing user yet.
- **Contract detail:** multipart updates use `POST` + `_method=PUT`; account, farm and produce listing updates follow this pattern. See [`docs/API.md`](docs/API.md) for every payload, response field, error message and limit.

---

## Documentation

- **[docs/API.md](docs/API.md)** — base URL, envelopes, HTTP statuses and error shapes, authentication/token lifecycle, rate limits, CORS, uploads, enums, resource schemas, every endpoint with parameters and validation rules, audit actions and the permission matrix.
