# AgriConnect

AgriConnect is an agriculture marketplace and farmer community platform. This repository contains the **Phase 1 (Foundation)** module, the **Phase 2 (Produce Marketplace Core)** module, the **Phase 3 (Equipment Rental Core)** module and the **Phase 4 (Cart, Checkout & Produce Orders)** module: a Laravel REST API in `backend/` and a Vue 3 single-page application in `frontend/`, with full API documentation in [`docs/API.md`](docs/API.md).

Phase 4 delivers produce ordering without online payments: a server-side buyer cart, single- and multi-farmer checkout with atomic stock reservation, buyer order tracking and cancellation, farmer order fulfilment (confirm / reject / mark delivered), and read-only admin order oversight. **Not** part of Phase 4: online payments/payouts, messaging/community and notifications.

---

## Phase 4 scope — Cart, checkout & produce orders (no online payments)

| Area | Delivered |
| --- | --- |
| Buyer cart | Server-side cart stored in `cart_items`, one row per buyer + produce listing. `GET /api/buyer/cart` returns lines with live `line_total`, availability flags and messages plus a summary (`line_count`, `available_line_count`, `total_quantity`, `subtotal`, `farmer_count`, `has_unavailable_items`). Adding a listing already in the cart sums quantities; quantities are capped at stock and at 1,000,000; buyers cannot add their own produce. Cart add/update/remove/clear never reserve stock — availability is re-checked on every read |
| Checkout & per-farmer splitting | `POST /api/buyer/orders` validates delivery details, payment method (`cash_on_delivery` or `pay_on_pickup`) and the full State → District → Taluka → Village hierarchy, then in one transaction locks the cart and listings, re-validates every line, groups lines by farmer and creates **one order per farmer** with a unique `AC-YYYYMMDD-XXXXXX` order number. Item title, unit, price, quantity, line total and first image are snapshotted on `order_items`; listing stock is decremented atomically and the cart is cleared. Multi-farmer orders report `order_count` and return every order |
| Order statuses & stock | `pending` ("Awaiting farmer") → `confirmed` → `delivered`; `pending`/`confirmed` → `cancelled` by the buyer; `pending` → `rejected` by the farmer with a required reason (5–500 chars). Stock is reserved at checkout and restored when an order is rejected or cancelled (listings deleted after checkout are skipped). `payment_status` starts `pending` and becomes `paid` when the farmer marks a confirmed order delivered — no online payment is processed |
| Buyer orders | `/buyer/cart` (quantity update, remove with confirmation, clear cart, unavailable-item warnings, order summary), `/buyer/checkout` (prefilled recipient/contact/address/location from the buyer profile, payment method radios, notes, per-farmer order preview, submit button shows "Place order"/"Place N orders"), `/buyer/orders` (status tabs, pagination, cancel pending/confirmed orders) and `/buyer/orders/:id` (status timeline, items, delivery details, farmer card, cancel action). The public produce detail page gains an ordering panel for buyers, role-specific notes for other accounts, and guest sign-in/create-account CTAs; the public header and buyer sidebar show a live cart badge |
| Farmer order fulfilment | `/farmer/orders`: status tabs, buyer contact/delivery/notes, confirm order (pending → confirmed), mark delivered (confirmed → delivered, records payment as paid) and reject order with a required reason dialog; rejected orders show the reason shared with the buyer; cancelled orders are read-only. Farmer dashboard shows awaiting-confirmation count and a "Produce orders" section |
| Admin order oversight | `/admin/orders` (`orders.view`): all-orders + per-status tabs, search by order number, recipient, contact, buyer or farmer, pagination and a read-only detail dialog (buyer, farmer, items, delivery details, timeline, rejection reason, buyer notes, offline-payment note). Admin dashboard adds an "Orders oversight" panel with pending/confirmed/delivered/rejected/cancelled counts, total order value (excluding rejected/cancelled) and total orders, plus a link to pending orders |
| RBAC additions | `orders.place` (buyer), `orders.fulfill` (farmer), `orders.view` (super admin; `super_admin` bypasses all checks). Buyer routes require role `buyer` + `orders.place`; farmer order routes require role `farmer` + `orders.fulfill`; admin order routes require `orders.view` |
| Audit trail additions | `order.placed`, `order.confirmed`, `order.rejected` (with `reason` property), `order.delivered`, `order.cancelled` (all subject: the order); the admin activity-log action filter lists all five |
| Frontend | 37 view files total (6 new views: `buyer/CartView`, `buyer/CheckoutView`, `buyer/BuyerOrdersView`, `buyer/BuyerOrderDetailView`, `farmer/FarmerOrdersView`, `admin/AdminOrdersView`) plus a new reusable `components/cart/CartItemCard`; `cart.service.js`, `order.service.js`, `stores/cart.js`; header/sidebar cart badges, buyer/farmer/admin dashboard updates, produce detail ordering panel; loading, empty and error states throughout |
| Demo data | 2 seeded produce orders for buyer Priya Sharma from farmer Ramesh Patil: `AC-DEMO-1001` (pending, pay on pickup, 6 kg Organic Bananas, ₹270, with a note) and `AC-DEMO-1002` (delivered and paid, cash on delivery, 2 dozen Alphonso Mangoes, ₹1,300) |
| Documentation | This README and [`docs/API.md`](docs/API.md) updated for every Phase 4 endpoint, resource and rule |

---

## Phase 3 scope — Equipment rental core (no online payments)

| Area | Delivered |
| --- | --- |
| Equipment categories | Master `equipment_categories` table seeded by `EquipmentCategorySeeder` with 9 active categories (`Tractor`, `Harvester`, `Rotavator`, `Seed Drill`, `Sprayer`, `Thresher`, `Irrigation Pump`, `Trailer`, `Other`), ordered by `sort_order`; `GET /api/equipment/categories` returns active categories with a `listings_count` that counts only publicly visible equipment |
| Equipment owner accounts | Self-registration from the `/register` **Equipment owner** role tab (`role=equipment_owner`) with business name, optional description, contact number and service location; creates an `EquipmentOwnerProfile`, signs the user in and is **active immediately**; business profile editable at `/equipment-owner/profile` (`PUT /api/equipment-owner/profile`); listings are still moderated before appearing publicly |
| Equipment listings | Owner-owned listings linked to an active equipment category: title (120), description (10–2000), optional brand/model (80 each), price per day (≤ 99999.99), service location, availability toggle (`is_available`) and up to 5 images (JPG/JPEG/PNG/WebP, 4 MB each) stored under `equipment/{listingId}` |
| Listing status lifecycle | New listings are `pending`. Editing a pending listing keeps it pending; editing an approved listing keeps it approved; editing a rejected listing resubmits it to `pending` and clears rejection reason/review timestamps. Admins can approve pending or rejected listings and reject pending or approved listings (takedown) with a required reason (5–500 characters); approved listings stay live when edited unless the owner marks them unavailable |
| Public equipment catalog | `/equipment`: search (title, description, brand, model, category name or business name), category, district (with state → district filter UI), taluka, availability date window (`available_from`/`available_to` against blocking bookings), sort (`newest`, `price_asc`, `price_desc`), pagination (default 9, clamped 3–24) and query-string sync; `/equipment/:id` gallery, price, owner business profile, availability and rental request dialog. Public visibility = status `approved` **and** `is_available` **and** active owner account **and** active category; non-visible/unknown listings return `404`; review fields are never exposed publicly |
| Rental bookings | Only farmers with `equipment.book` can request rentals. Request dates (`Y-m-d`, start today or later, end ≥ start), optional note; inclusive day count; requests that overlap any `requested` or `approved` booking for the same equipment fail with `422` on `start_date`; a farmer cannot book their own equipment; only publicly visible equipment can be booked. Statuses: `requested` ("Awaiting response"), `approved`, `rejected`, `completed`, `cancelled` |
| Owner booking workflow | Owner lists bookings (optional status filter), approves `requested` bookings (optional response note ≤ 500, re-checks date conflicts), rejects `requested` bookings (required response note 5–500) and marks `approved` bookings completed (frees dates). Rejected/cancelled/completed transitions return clear `422` status errors |
| Farmer rental requests | Rental dialog on the public equipment detail page prefills tomorrow → day after tomorrow, validates dates inline and sends the request; `/farmer/rentals` lists the farmer's rental requests with listing, owner and response details, and lets the farmer cancel `requested` or `approved` bookings (releasing the dates) |
| Equipment owner workspace | `/equipment-owner`: dashboard stats and quick links, `/equipment-owner/equipment` (list, create, edit, delete, image management, rejection feedback and resubmit), `/equipment-owner/bookings` (status tabs, approve/reject/complete with confirmation), `/equipment-owner/profile` and account settings |
| Admin equipment moderation | `/admin/equipment`: pending/approved/rejected tabs, search and category filter, pagination, approve/reject actions with confirmation and required rejection reason. Approving from an inactive owner or for unavailable equipment succeeds but warns that it remains hidden; approved/hidden listings are flagged for oversight. Dashboard adds pending/approved/rejected/total equipment counters, an equipment-moderation panel and equipment-owner count |
| RBAC additions | `equipment.manage` (equipment_owner), `equipment.book` (farmer), `equipment.review` (super admin; `super_admin` bypasses all checks). Farmer role now syncs `farms.manage` + `produce.manage` + `equipment.book`; equipment owner role syncs `equipment.manage` |
| Audit trail additions | `equipment_owner.registered`, `equipment.created`, `equipment.updated`, `equipment.resubmitted`, `equipment.deleted`, `rental.requested`, `rental.approved`, `rental.rejected`, `rental.completed`, `rental.cancelled`, `admin.equipment_approved`, `admin.equipment_rejected` (with `reason` property) |
| Frontend | 31 view components total (7 new views plus rebuilt equipment-owner dashboard): public equipment catalog and detail, farmer rentals, equipment-owner dashboard/equipment/bookings/profile, admin equipment moderation; `equipment.service.js`, `equipmentOwner.service.js`, `rental.service.js`; shared `equipment/EquipmentCard.vue` and `equipment/ManageEquipmentCard.vue`; loading, empty and error states throughout |
| Demo data | 1 seeded equipment owner profile ("Shinde Krishi Seva"), 4 equipment listings (2 approved and available, 1 pending, 1 rejected) and 2 farmer booking requests (1 requested, 1 approved) |
| Documentation | This README and [`docs/API.md`](docs/API.md) updated for every Phase 3 endpoint, resource and rule |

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
| Authentication | Farmer/buyer registration (equipment-owner self-registration added in Phase 3), login with email or mobile, logout, forgot/reset password (Laravel broker, reset link targets the frontend), Laravel Sanctum Bearer tokens |
| Access control | RBAC with `super_admin`, `farmer`, `buyer`, `equipment_owner`; permissions (`users.view`, `users.manage`, `farmers.review`, `farms.manage`, `reports.view`, `locations.manage`, `settings.manage`, plus `produce.manage`, `produce.review`, `equipment.manage`, `equipment.book`, `equipment.review` added in Phases 2-3 and `orders.place`, `orders.fulfill`, `orders.view` added in Phase 4); multi-role capable schema; `role`, `permission` and `active` middleware; route guards in the SPA |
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
│  │  ├─ migrations/        RBAC, locations, profiles, farms/images, activity logs, product categories, produce listings/images, equipment categories, owner profiles, equipment listings/images, equipment bookings, cart items, orders/order items
│  │  └─ seeders/           DatabaseSeeder (roles/permissions → locations → product & equipment categories → admin → demo users/listings/bookings/orders)
│  ├─ routes/api.php        Complete API route map
│  └─ tests/                PHPUnit feature/unit tests (145 tests)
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

Seeding the full location dataset takes roughly 15–20 seconds and creates 1 state, 36 districts, 358 talukas and 44,810 villages. The same seed also creates 15 permissions across 4 roles, 8 product categories, 9 equipment categories, the sample accounts, 4 demo produce listings, 2 demo produce orders, 4 demo equipment listings and 2 demo booking requests. See [Seeding controls](#seeding-and-environment-controls) if you want a faster or smaller seed.

`php artisan storage:link` creates a junction from `backend/public/storage` to `backend/storage/app/public`; uploaded farm, produce, equipment and avatar images are served from `{APP_URL}/storage/...`, so `APP_URL` must be the URL your browser uses to reach the API.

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
| `buyer` | Priya Sharma | `buyer@agriconnect.test` | `9876500003` | `Buyer@12345` | Household buyer; Pune → Haveli; address `Baner, Pune, Maharashtra`; has the 2 seeded demo orders `AC-DEMO-1001` (pending) and `AC-DEMO-1002` (delivered) |
| `equipment_owner` | Mahesh Shinde | `equipment@agriconnect.test` | `9876500004` | `Equipment@12345` | Business **Shinde Krishi Seva** (Haveli, Pune; contact `9876500004`); owns the 4 seeded equipment listings and receives the 2 seeded booking requests |

Seeded demo produce listings (`DemoUserSeeder`):

| Listing | Category | Farm | Unit | Price | Stock | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Organic Bananas | Fruits | Sahyadri Fruit Orchard (Ramesh) | kg | ₹45.00 | 244 (250 minus 6 reserved by `AC-DEMO-1001`) | approved (public) |
| Alphonso Mangoes | Fruits | Sahyadri Fruit Orchard (Ramesh) | dozen | ₹650.00 | 78 (80 minus 2 sold in `AC-DEMO-1002`) | approved (public) |
| Fresh Cow Milk | Dairy & Farm Products | Patil Organic Farm (Ramesh) | litre | ₹55.00 | 120 | pending |
| Nashik Red Onions | Vegetables | Jadhav Natural Farm (Sunita) | kg | ₹28.00 | 500 | pending |

Seeded demo equipment categories (`EquipmentCategorySeeder`): Tractor, Harvester, Rotavator, Seed Drill, Sprayer, Thresher, Irrigation Pump, Trailer, Other.

Seeded demo equipment listings (`DemoUserSeeder`, all owned by Mahesh Shinde / Shinde Krishi Seva, Haveli, Pune):

| Listing | Category | Brand / Model | Price per day | Available | Status | Notes |
| --- | --- | --- | --- | --- | --- | --- |
| Mahindra 575 DI Tractor | Tractor | Mahindra / 575 DI | ₹1,800.00 | yes | approved (public) | Has a `requested` booking from Ramesh |
| Kubota DC-70 Combine Harvester | Harvester | Kubota / DC-70 | ₹4,500.00 | yes | approved (public) | Has an `approved` booking from Ramesh |
| Shaktiman Rotavator 6 ft | Rotavator | Shaktiman / Sikander | ₹600.00 | yes | pending | Waiting in the admin moderation queue |
| Kirloskar Diesel Water Pump | Irrigation Pump | Kirloskar / Star | ₹350.00 | yes | rejected | Rejection reason: `Service history and ownership papers were not attached. Please relist with clear documents.` |

Seeded demo rental bookings (`DemoUserSeeder`, both requested by the approved farmer Ramesh Patil):

| Booking | Equipment | Dates (relative to seed time) | Days | Status | Notes |
| --- | --- | --- | --- | --- | --- |
| 1 | Mahindra 575 DI Tractor | today + 5 → today + 7 | 3 | `requested` ("Awaiting response") | Note: `Need the tractor for deep ploughing before the next sowing cycle.` |
| 2 | Kubota DC-70 Combine Harvester | today + 12 → today + 13 | 2 | `approved` | Renter note: `Harvesting paddy on the two-acre plot behind the orchard.`; owner response: `Please collect the harvester from our Haveli yard by 8 AM on the start date.` |

Seeded demo produce orders (`DemoUserSeeder`, both placed by buyer Priya Sharma with farmer Ramesh Patil; delivery to Priya's seeded address in Agalambe, Haveli, Pune):

| Order number | Items | Payment | Total | Status | Notes |
| --- | --- | --- | --- | --- | --- |
| `AC-DEMO-1001` | 6 kg Organic Bananas | `pay_on_pickup` ("Pay on pickup"), payment pending | ₹270.00 | `pending` ("Awaiting farmer") | Note: `Please pack the bananas in a jute bag if possible.`; stock is already reserved from the bananas listing |
| `AC-DEMO-1002` | 2 dozen Alphonso Mangoes | `cash_on_delivery` ("Cash on delivery"), paid | ₹1,300.00 | `delivered` | Placed 4 days before seeding, confirmed 1 hour later and delivered 3 days before seeding |

Seeded demo produce/equipment listings, demo orders and demo bookings carry no images; owners upload photos from their respective workspace. The seeded equipment owner is an ordinary account created by the seeder — real owners can self-register from `/register`.

You can sign in with either the email address or the 10-digit mobile number. The demo seeder assigns each farmer the first village alphabetically in their taluka (Agalambe in Haveli for Ramesh, Ahiwantwadi in Dindori for Sunita) and uses Agalambe (Haveli) as the equipment owner's service village, so the State → District → Taluka → Village hierarchy is valid. If you seed only a subset of districts, keep both `Pune` and `Nashik`.

Password overrides are read from the backend environment when seeding:

| Variable | Default |
| --- | --- |
| `ADMIN_SEED_PASSWORD` | `Admin@12345` |
| `DEMO_FARMER_PASSWORD` | `Farmer@12345` (applies to both seeded farmers) |
| `DEMO_BUYER_PASSWORD` | `Buyer@12345` |
| `DEMO_EQUIPMENT_PASSWORD` | `Equipment@12345` |

> **Production caution:** `DemoUserSeeder` skips itself when `APP_ENV=production`, but `AdminUserSeeder` runs whenever `DatabaseSeeder` runs. Never run the default seed in production without setting a strong `ADMIN_SEED_PASSWORD` (or avoid seeding there). Equipment owners can self-register from `/register`; the `super_admin` role is only created by seeders.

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
- **Uploads:** avatars ≤ 2 MB, farm images ≤ 4 MB each and ≤ 5 per farm, produce listing images ≤ 4 MB each and ≤ 5 per listing, equipment listing images ≤ 4 MB each and ≤ 5 per listing (JPG, JPEG, PNG, WebP). Replaced/removed files are deleted from disk. Deleting a farm deletes its images and its produce listings (with their image files); deleting a produce or equipment listing deletes its image files. Equipment images live under `storage/app/public/equipment/{listingId}`. `APP_URL` must be correct or generated file URLs will point to the wrong host.
- **Marketplace visibility:** a produce listing is public only when its status is `approved`, `available_quantity > 0`, its farmer profile is `approved` and its category is active. Non-visible listings return `404` on public endpoints. `rejection_reason` and `rejected_at` are included only for the owning farmer or a `super_admin`.
- **Equipment visibility:** an equipment listing is public only when its status is `approved`, `is_available` is `true`, its owner account is active and its equipment category is active. Non-visible listings return `404` on public endpoints. `rejection_reason` and `rejected_at` are included only for the owning equipment owner or a `super_admin`; the public catalog exposes the owner's business name, description, contact number, location and user summary (name, email, mobile, avatar) so farmers can arrange the rental.
- **Rental requests:** only farmers (`farmer` role + `equipment.book`) can request rentals, and a user cannot book equipment they own; only publicly visible equipment can be requested. `start_date` must be today or later and `end_date` on or after `start_date`; overlapping `requested` or `approved` bookings for the same equipment block the dates (`422`). Only the equipment owner can approve, reject or complete bookings on their own listings (approval re-checks date conflicts, rejection requires a response note of 5–500 chars, completion requires `approved` status). Only the requesting farmer can cancel their own `requested` or `approved` booking. Rejected, cancelled, completed and unapproved requests cannot jump to invalid states. No payments or refunds are processed in Phase 3.
- **Produce orders & stock:** the cart and buyer order routes require role `buyer` + `orders.place`; a buyer only ever sees or changes their own cart and orders. Farmer order routes require role `farmer` + `orders.fulfill` and are scoped to that farmer's own profile; admin order routes require `orders.view` and are read-only. Adding to cart never reserves stock — stock is reserved atomically at checkout, with the whole checkout failing (`422`) if any line became unavailable or exceeds stock. Each order is placed for one farmer; a cart spanning several farmers creates separate orders, one per farmer. Only `pending` orders can be confirmed or rejected and only `confirmed` orders can be delivered; rejected/cancelled/delivered states cannot move to invalid transitions. Stock is restored when an order is rejected or cancelled (listings deleted after checkout are skipped because order items keep snapshots). The farmer's reject reason is required (5–500 chars). Payment is offline only (`cash_on_delivery` / `pay_on_pickup`); marking a confirmed order delivered records `payment_status = paid`, but AgriConnect does not process or verify payments.

---

## Frontend routes

| Area | Routes | Access |
| --- | --- | --- |
| Public | `/`, `/farmers`, `/farmers/:id` (profile ID), `/marketplace`, `/marketplace/:id` (produce listing ID), `/equipment`, `/equipment/:id` (equipment listing ID), `/forbidden`, catch-all `NotFound` | Everyone |
| Auth | `/login`, `/register` (farmer, buyer or equipment owner tabs), `/forgot-password`, `/reset-password` | Guests only; signed-in users are redirected to their dashboard |
| Farmer | `/farmer`, `/farmer/farms`, `/farmer/produce`, `/farmer/rentals` (requires `equipment.book`), `/farmer/orders` (requires `orders.fulfill`), `/farmer/profile`, `/farmer/account` | Role `farmer` |
| Buyer | `/buyer`, `/buyer/cart`, `/buyer/checkout`, `/buyer/orders`, `/buyer/orders/:id` (order ID), `/buyer/profile`, `/buyer/account` | Role `buyer` (cart/checkout/orders also require `orders.place`) |
| Equipment owner | `/equipment-owner`, `/equipment-owner/equipment`, `/equipment-owner/bookings`, `/equipment-owner/profile`, `/equipment-owner/account` | Role `equipment_owner` |
| Super admin | `/admin`, `/admin/farmers`, `/admin/produce`, `/admin/equipment` (requires `equipment.review`), `/admin/orders` (requires `orders.view`), `/admin/users`, `/admin/activity-logs`, `/admin/account` | Role `super_admin` |

Route guard behaviour (`frontend/src/router/index.js`):

- Visiting a protected page while signed out goes to `/login?redirect=<original path>`; a successful login returns there (or to the role dashboard when no redirect was requested).
- A signed-in user without the required role, or without a route's required permission (for example `equipment.book` or `equipment.review`), goes to `/forbidden` ("Access restricted").
- `guestOnly` pages redirect signed-in users to their dashboard. For multi-role users the dashboard priority is `super_admin` → `farmer` → `buyer` → `equipment_owner`.
- The Axios interceptor dispatches `agriconnect:unauthorized` on `401` or a deactivated `403`; a global listener in `main.js` clears the local session and, when the user was inside a protected area, sends them to `/login?reason=session&redirect=<path>` with an explanation.

Other frontend notes:

- Every view displays loading, empty and error states for API-driven content; forms surface server validation errors inline.
- `src/services/` contains one module per API domain (`auth`, `profile`, `farm`, `farmer`, `location`, `produce`, `equipment`, `equipmentOwner`, `rental`, `cart`, `order`, `admin`) over a shared Axios instance in `src/services/api.js`.
- Pinia stores: `auth` (session, roles, permissions, equipment owner profile, dashboard path, `hasPermission` with `super_admin` bypass), `location` (cached, de-duplicated cascading State → District → Taluka → Village lookups) and `cart` (buyer cart items/summary, `count` = `summary.line_count`, `canCheckout`, add/update/remove/clear, reset on logout).
- Phase 2 views: `views/public/MarketplaceView.vue`, `views/public/ProduceDetailView.vue`, `views/farmer/FarmerProduceView.vue`, `views/admin/AdminProduceView.vue`; reusable cards in `components/produce/` (`ProduceCard`, `ManageProduceCard`). The public marketplace keeps filters and page in the URL query string, and the admin moderation view does the same for tab/search/category/page.
- Phase 3 views: `views/public/EquipmentMarketplaceView.vue`, `views/public/EquipmentDetailView.vue`, `views/farmer/FarmerRentalsView.vue`, `views/equipment/EquipmentOwnerDashboardView.vue`, `views/equipment/EquipmentOwnerEquipmentView.vue`, `views/equipment/EquipmentOwnerBookingsView.vue`, `views/equipment/EquipmentOwnerProfileView.vue`, `views/admin/AdminEquipmentView.vue`; reusable cards in `components/equipment/` (`EquipmentCard`, `ManageEquipmentCard`). The public equipment catalog keeps search/category/district/availability dates/sort/page in the URL query string (state selection narrows the district options); the rental request dialog prefills `start_date` = tomorrow and `end_date` = day after tomorrow and shows per-day totals and field errors inline; the admin equipment moderation view syncs tab/search/category/page to the query string.
- Navigation: the public header and footer link to **Equipment rental** and **Register as an equipment owner**; the dashboard sidebar adds **Equipment rentals** for farmers, **My equipment** and **Booking requests** for equipment owners, and **Equipment moderation** for admins.
- Phase 4 views: `views/buyer/CartView.vue`, `views/buyer/CheckoutView.vue`, `views/buyer/BuyerOrdersView.vue`, `views/buyer/BuyerOrderDetailView.vue`, `views/farmer/FarmerOrdersView.vue`, `views/admin/AdminOrdersView.vue`; reusable cart line card in `components/cart/CartItemCard.vue`. The public produce detail page shows an ordering panel (quantity, estimated total, **Add to cart**, **View cart (n)**) for buyers, a "Sign in to order" CTA with redirect back to the listing for guests, and role-specific notes for non-buyers (e.g. "Only buyer accounts can place produce orders"). The public header shows a cart icon with line count for buyers; the dashboard sidebar adds **My cart** (badge) and **My orders** for buyers, **Produce orders** for farmers and admins. Checkout groups the cart by farmer, validates location and contact inline, and routes single-order checkouts to `/buyer/orders/:id` or multi-farmer checkouts to `/buyer/orders`. Order lists keep status tabs and search (admin) in the URL query string.
- Timestamps from the API are ISO-8601 with offset; UI formatting uses `src/utils/format.js` (including `formatDay` for `Y-m-d` booking dates so they are not timezone-shifted).

---

## Testing and verification

### Automated backend tests

Make sure MySQL is running and the `agriconnect_testing` database exists (step 1 above), then:

```powershell
cd backend
php artisan test
```

- Uses the `testing` environment from `phpunit.xml` (`agriconnect_testing`, array cache/session, array mail, location seeding limited to Pune and Nashik with 2 villages per taluka).
- **Last run (2026-12-20, after Phase 4): 145 tests passed, 1,988 assertions** (`php artisan test`; `composer test` runs `php artisan config:clear` first).
- Phase 1 coverage: registration validation and transactional profile/first-farm creation, login and inactive-account handling, role and permission middleware, locations, public directory visibility, farms CRUD and image rules, primary-farm behaviour, account and profile updates, password change, password reset and token revocation, admin approvals/rejections, user status changes with token revocation, dashboard stats, activity-log filtering, and `super_admin` bypass.
- Phase 2 coverage: `ProduceCatalogTest` (category list/counts, public listing visibility and filters/search/sort/pagination, detail 404s and hidden review fields), `FarmerProduceTest` (ownership, validation, status lifecycle/resubmission, image upload/removal/5-image limit/file cleanup, delete), and `Admin/AdminProduceModerationTest` (moderation tabs/search/category/per_page, approve/reject validation, hidden approved listings, audit logs, dashboard counters).
- Phase 3 coverage: `EquipmentCatalogTest` (categories and visible counts, public catalog search/category/district/taluka/availability-window/sort/pagination, detail 404s and hidden review fields), `EquipmentOwnerListingTest` (equipment-owner self-registration, profile update, ownership, listing validation, status lifecycle/resubmission, image upload/removal/5-image limit/file cleanup, delete), `EquipmentBookingTest` (farmer request validation, visibility/own-equipment/date-overlap rules, inclusive day count, owner approve/reject/complete transitions and response-note rules, re-checked conflicts on approval, farmer cancel rules, audit logs, RBAC), and `Admin/AdminEquipmentModerationTest` (moderation tabs/search/category/per_page, approve/reject validation, hidden approvals for unavailable equipment or inactive owners, audit logs, dashboard counters).
- `composer test` runs `php artisan config:clear` and then `php artisan test` as well.
- Phase 4 coverage: `CartTest` (cart add/update/remove with live totals, stock/availability/own-produce validation, buyer role + ownership scoping, unavailable lines when stock drops) and `OrderTest` (checkout splitting per farmer with atomic stock reservation and cart clearing, checkout payload/empty-cart/stock validation, buyer order scoping and status filters, buyer cancellation with stock restoration, farmer confirm/deliver, farmer reject with required reason and stock restoration, farmer scoping and role protection, admin order listing/filter/search/detail and dashboard order counters, permission checks beyond role names).
- Ensure the test suite does not point at your development database: `phpunit.xml` fixes `DB_DATABASE=agriconnect_testing`.

### Frontend build

```powershell
cd frontend
npm run build
```

- Verified passing after Phase 4 on 2026-12-20 (exit code 0, Vite production bundle in `frontend/dist/`). Vite prints its non-blocking "some chunks are larger than 500 kB" advisory on the main entry bundle; the build still succeeds, and code-splitting can be tuned later. There is no separate frontend unit-test suite in this phase; UI behaviour was verified by browser smoke tests below.

### Live smoke checks performed on 2026-12-18 (Phases 1–2), 2026-12-19 (Phase 3) and 2026-12-20 (Phase 4)

The smoke harnesses were throwaway scripts kept outside the repository (not part of the app or test suite), run against `php artisan serve` on `127.0.0.1:8000` with the seeded dev database and Vite dev server on `localhost:5173`.

**Phase 1 (run before Phase 2 changes):**

1. **API smoke: 95/95 checks passed.** Covered location endpoints and hierarchy validation, public directory and detail, logins and wrong-password `422`, active-account rules, CORS preflight for allowed and disallowed origins, RBAC `403`s, farmer and buyer registration (`201`, pending farmer profile with auto-primary farm, buyer profile only), duplicate/hierarchy/role `422`s, farm CRUD with image upload/serving/limit/cleanup, primary promotion/demotion, last-farm `422`, account details and avatar upload/removal, farmer/buyer profile updates, password change, admin pending list/approve/reject/re-approve `422` and public visibility, dashboard stats/6-month series/recent registrations, roles list, user filters, deactivation → `401` on old token → login `403` → reactivation → login, self-deactivation `422`, activity-log filtering/search, forgot/reset password via the logged link plus invalid-token `422` and token revocation, and logout.
2. **Headless Chrome UI smoke (CDP): 50/50 checks passed.** Covered public home/hero, featured farmers, farmer card → detail, unknown-farmer error state, catch-all `NotFound`, guest-route redirect to `/login?redirect=...`, empty form and wrong-credential errors, admin login/dashboard stats/Chart.js canvases/recent registrations/approval/deactivation/re-activation/activity log/account prefill/sign-out, farmer dashboard/farm add-edit-delete/profile/account/role-guard-to-forbidden/sign-out, buyer dashboard/profile/account/role guard/sign-out, equipment-owner placeholder/account/sign-out, and UI registration for a farmer (validation error, cascading selects, crops chips, declaration, pending dashboard with first farm, admin approval, appearance in public directory and detail) and a buyer (dashboard with buyer type). **No console or page errors**; the only two non-2xx network responses were the intentional wrong-password `422` and unknown-farmer `404`.

**Phase 2 (run after all Phase 2 backend and frontend changes):**

3. **Produce API smoke: 101/101 checks passed.** Covered public categories (active only, visible-listing counts), marketplace catalog filters/search/sort/pagination, public detail and 404s for pending/unknown listings, `401`/`403` RBAC on farmer and admin produce routes, farmer listing CRUD with validation, ownership checks, multipart image upload/removal/limit/cleanup, status lifecycle and resubmission, admin list filters/pagination, approve/reject lifecycle and rejection validation, hidden approvals for unverified farmers and zero-stock listings, dashboard produce counters, audit actions, listing delete and farm-delete cascade file cleanup, and logout.
4. **Produce headless Chrome UI smoke (CDP): 84/84 checks passed.** Covered the home fresh-produce section and marketplace CTA, `/marketplace` count/search/category/district/unit/sort filters with URL sync and empty states, `/marketplace/:id` gallery fallback, price, stock, farmer/farm details and profile link, friendly 404s for pending/unknown listings, 390px mobile overflow checks on marketplace and detail, guest redirects from `/farmer/produce` and `/admin/produce`, farmer dashboard shortcuts and `/farmer/produce` (create with inline server validation, edit, delete confirmation, rejection reason + resubmit flow), admin dashboard produce counters and CTA, `/admin/produce` default pending tab, search/category filters, approve (verified live and unverified-farmer hidden warning), approved-tab live/hidden flags, reject with inline reason validation, rejected-tab reason display, public visibility of rejection, resubmitted listing returning to the pending queue, and buyer dashboard/header marketplace links and sign-out. **No console or page errors**; the only four non-2xx network responses were the intentional empty-listing `422` and three `404`s for hidden/unknown produce details.

After the final Phase 2 smoke run, the development database was reset with `php artisan migrate:fresh --seed` and uploaded test files, smoke tokens, logs and temporary browser profiles were removed. The dev database was left at the clean seeded baseline: 5 users, 2 farmer profiles (1 pending), 1 buyer profile, 3 farms, 8 product categories, 4 produce listings (2 approved, 2 pending), 0 farm images, 0 listing images, 0 activity logs, 0 tokens; locations 1 / 36 / 358 / 44,810.

**Phase 3 (run after all Phase 3 backend and frontend changes):**

5. **Equipment API smoke: 172/172 checks passed.** Covered the public equipment catalog (categories and visible counts, search/category/district/taluka/availability-window filters, sorting, pagination, detail and 404s for hidden/unknown listings), auth and RBAC (`401`/`403` on owner, farmer and admin routes, role-protected profile), equipment-owner registration and profile update, owner listing CRUD (validation, ownership, multipart image upload/removal/5-image limit/file cleanup, lifecycle and resubmission, delete cleanup), admin moderation (tabs, search, category filter, approve/reject with reasons, hidden approvals, dashboard counters), farmer rental requests (validation, past dates, hidden/own equipment, overlap blocking, inclusive day counting), owner booking transitions (approve with optional note, reject with required note, complete, conflict re-check, invalid-state `422`s), farmer cancellation and invalid transitions, activity-log entries, and logout.
6. **Equipment headless Chrome UI smoke (CDP): 174/174 checks passed.** Covered the public `/equipment` catalog (seeded cards, pending/rejected hidden, search, category, price sort, availability dates, URL sync, empty state, 390px no-overflow), `/equipment/:id` (details, owner info, gallery fallback, no-online-payment note, guest sign-in CTA with redirect, buyer farmer-only note, pending/unknown friendly 404, 390px no-overflow), guest redirects from `/equipment-owner*`, `/farmer/rentals` and `/admin/equipment`, equipment-owner registration via the role tab (inline errors, location prefill, session), the owner workspace (empty dashboard, profile edit/persistence, listing create/edit/delete with photo preview/upload and inline validation, seeded listings, rejected-listing resubmit flow, booking tabs/approve/complete/reject with notes, sidebar links and sign-out), admin equipment moderation (dashboard counters/moderation panel, tabs, search/category filters, approve, take-down, reject with inline reason validation, approve-anyway, activity-log action filters for the twelve Phase 3 labels and sign-out), farmer rentals (completed/approved cards, cancel approved request, request dialog prefilled tomorrow → day after tomorrow, empty/past-date inline errors, new request, cancel request), and the final catalog showing newly approved/resubmitted equipment. **No console or page errors**; the only six non-2xx network responses were the expected ones: `404` on `/api/equipment/3` and `/api/equipment/999999`, `422` on empty equipment-owner registration, `422` on empty equipment creation, and two `422`s on rental requests with empty/past dates.

After the final Phase 3 smoke run, the development database was reset with `php artisan migrate:fresh --seed`, the cache was cleared, and uploaded equipment images, logs, smoke tokens, smoke users/listings/bookings and temporary browser profiles were removed. The dev database was left at the clean seeded baseline: 5 users, 2 farmer profiles (1 approved, 1 pending), 1 buyer profile, 1 equipment owner profile, 3 farms, 8 product categories, 4 produce listings (2 approved, 2 pending), 9 equipment categories, 4 equipment listings (2 approved, 1 pending, 1 rejected), 2 equipment bookings (1 requested, 1 approved), 0 farm/produce/equipment images, 0 activity logs, 0 tokens; locations 1 / 36 / 358 / 44,810.

**Phase 4 (run after all Phase 4 backend and frontend changes):**

7. **Cart & orders API smoke: 166/166 checks passed.** Covered auth and RBAC on buyer, farmer and admin order routes, the seeded baseline (including `AC-DEMO-1001` / `AC-DEMO-1002`), cart lifecycle (add, sum existing lines, update, remove, clear, validation, availability changes, buyer isolation), single-farmer and multi-farmer split checkout with per-order stock reservation and cart clearing, farmer confirmation, delivery (recording `paid`) and rejection with a required reason, buyer cancellation, stock restoration on reject/cancel, admin order listing/filtering/searching/pagination/detail/404, dashboard order statistics, `order.*` activity logs, and public stock consistency after checkout.
8. **Cart & orders headless Chrome UI smoke (CDP): 93/93 checks passed.** Covered guest produce-detail CTAs and login redirect, buyer cart add/update/remove/clear, prefilled checkout with COD / pay-on-pickup and notes, single-farmer order detail and order list, cancelling pending and delivered-order protection, a second order rejected by the farmer with inline reason validation and reason display, a split-farmer checkout creating two orders with a toast, farmer dashboard/sidebar, status tabs, confirm, deliver and reject, admin dashboard order stats (pending, confirmed, delivered, rejected, cancelled, total order value and total orders), admin order tabs/search/detail/rejection dialog, role guards for farmer/admin/equipment-owner access, the non-buyer note and hidden cart icon, and final public stock consistency (bananas 244 kg, onions 495 kg). **No console or page errors and 0 HTTP responses ≥ 400.**

After the final Phase 4 smoke run, the development database was reset with `php artisan migrate:fresh --seed`, the cache was cleared, and uploaded files, logs, smoke tokens, smoke users/listings/orders and temporary browser profiles were removed. The dev database was left at the clean seeded baseline: 5 users (1 super admin, 2 farmers, 1 buyer, 1 equipment owner), 2 farmer profiles (1 approved, 1 pending), 1 buyer profile, 1 equipment owner profile, 3 farms, 8 product categories, 4 produce listings (2 approved, 2 pending), 9 equipment categories, 4 equipment listings (2 approved, 1 pending, 1 rejected), 2 equipment bookings, 2 produce orders (`AC-DEMO-1001` pending, `AC-DEMO-1002` delivered) with 2 order items, 0 farm/produce/equipment images, 0 activity logs, 0 tokens; stock baseline bananas 244 kg, mangoes 78 dozen, pending milk 120 litre, pending onions 500 kg; locations 1 / 36 / 358 / 44,810.

### Resetting your local database

```powershell
cd backend
php artisan migrate:fresh --seed
php artisan cache:clear
Remove-Item -Recurse -Force storage\app\public\produce, storage\app\public\farms, storage\app\public\avatars, storage\app\public\equipment -ErrorAction SilentlyContinue
Remove-Item -Force storage\logs\laravel.log -ErrorAction SilentlyContinue
```

`migrate:fresh` drops and rebuilds all tables; the `Remove-Item` lines clear uploaded files (including equipment images) that would otherwise be orphaned in `storage/app/public` and the local log. Do not run this against data you want to keep.

---

## Known notes and deferred items

- **`Local-wamper`** is a Phase 1 shell and was not modified — see [Runtime note](#runtime-note-local-wamper).
- **`laravel/boost`:** `backend/AGENTS.md` (Laravel scaffold guidance) asks for `composer require laravel/boost --dev` and `php artisan boost:install`. That has been intentionally skipped so far pending request; run those two commands later if you want Boost's MCP tools and generated guidelines.
- **Future modules:** online payments/payouts, messaging/community and notifications are not implemented. Produce listings, categories, the public marketplace and admin produce moderation are implemented in Phase 2; the equipment rental catalog, equipment-owner workspace, farmer rental requests, booking workflow and admin equipment moderation are implemented in Phase 3 **without online payments** — rental requests and approvals only coordinate handover between the farmer and the equipment owner. Phase 4 implements the buyer cart, per-farmer checkout, stock reservation/restoration, farmer order fulfilment, buyer cancellation and admin order oversight **without online payments** — orders are paid offline by cash on delivery or pay on pickup. Permissions `locations.manage` and `settings.manage` exist in the RBAC seed for future admin tools but no endpoint uses them yet.
- **Email:** local development logs reset links instead of sending mail; configure SMTP (and a queue worker if you queue mail) for real delivery.
- **Role management:** multi-role support exists in the schema and guards (`UserResource.roles`, role priority), but there is no API/UI for assigning additional roles to an existing user yet.
- **Contract detail:** multipart updates use `POST` + `_method=PUT`; account, farm, produce listing and equipment listing updates follow this pattern. See [`docs/API.md`](docs/API.md) for every payload, response field, error message and limit.

---

## Documentation

- **[docs/API.md](docs/API.md)** — base URL, envelopes, HTTP statuses and error shapes, authentication/token lifecycle, rate limits, CORS, uploads, enums, resource schemas, every endpoint with parameters and validation rules, audit actions and the permission matrix.
