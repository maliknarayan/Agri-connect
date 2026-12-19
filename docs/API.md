# AgriConnect API Reference

Phase 1 (Foundation) and Phase 2 (Produce Marketplace Core) REST API built with Laravel 13 and Laravel Sanctum (personal access tokens).

- **Base URL (local):** `http://localhost:8000/api`
- **Request/response format:** JSON (UTF-8), except multipart form-data for file uploads.
- **Headers:** send `Accept: application/json` on every request. Authenticated requests also send `Authorization: Bearer <token>`.
- **Timestamps:** ISO-8601 strings in the application timezone (`APP_TIMEZONE`, set to `Asia/Kolkata` in `.env.example`; the framework fallback is UTC).

---

## 1. Conventions

### 1.1 Response envelopes

Successful request with data:

```json
{
  "success": true,
  "message": "Farm loaded.",
  "data": {}
}
```

Successful request with nothing to return (`logout`, `forgot-password`, `reset-password`, profile password change, `DELETE /farms/{farm}`, `DELETE /farmer/produce/{produce}`): the `data` key is **omitted**:

```json
{
  "success": true,
  "message": "Signed out successfully."
}
```

Paginated success responses add top-level `meta` and `links`:

```json
{
  "success": true,
  "message": "Approved farmers loaded.",
  "data": [],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "links": [
      { "url": null, "label": "&laquo; Previous", "page": null, "active": false },
      { "url": "http://localhost:8000/api/farmers?per_page=9&page=1", "label": "1", "page": 1, "active": true },
      { "url": null, "label": "Next &raquo;", "page": null, "active": false }
    ],
    "path": "http://localhost:8000/api/farmers",
    "per_page": 9,
    "to": 2,
    "total": 2
  },
  "links": {
    "first": "http://localhost:8000/api/farmers?per_page=9&page=1",
    "last": "http://localhost:8000/api/farmers?per_page=9&page=1",
    "prev": null,
    "next": null
  }
}
```

Filter and pagination query strings are preserved in pagination URLs (`withQueryString()`).

Error responses:

```json
{
  "success": false,
  "message": "Please check the highlighted fields and try again.",
  "errors": {
    "email": ["The email has already been taken."]
  }
}
```

| Status | When | Envelope details |
| --- | --- | --- |
| `200 OK` | Successful read/update/delete/action | `success: true`, `message`, `data` (if any) |
| `201 Created` | `POST /register`, `POST /farms`, `POST /farmer/produce` | `success: true`, `message`, `data` |
| `401 Unauthorized` | Missing/invalid/revoked Bearer token, or logged out session | `{"success": false, "message": "Unauthenticated. Please sign in to continue."}` |
| `403 Forbidden` | Role/permission mismatch, deactivated account (active session), deactivated login | `{"success": false, "message": "..."}` — no `errors` |
| `404 Not Found` | Missing resource or unknown `/api/*` route | `{"success": false, "message": "The requested resource was not found."}` or `"The requested endpoint was not found."` |
| `422 Unprocessable Entity` | Validation failure | `success: false`, `message: "Please check the highlighted fields and try again."`, `errors: { field: [messages] }` |
| `429 Too Many Requests` | Rate limit exceeded | `success: false`, `message: "Too many requests. Please wait a moment and try again."`, `retry_after: <seconds>` |

Some **403** messages:

- Role middleware: `You do not have permission to access this area.`
- Permission middleware: `You do not have permission to perform this action.`
- Inactive account (session): `Your account has been deactivated. Please contact the AgriConnect administrator.`
- Inactive account (login): same message as above, returned with status 403.

### 1.2 Authentication

- **Scheme:** Laravel Sanctum personal access tokens (`Authorization: Bearer <plainTextToken>`). Tokens are created with the name `agriconnect-web` and have **no expiration** (`config/sanctum.php` `expiration` is `null`).
- **Obtaining a token:** `POST /login` or `POST /register` returns `data.token`. The SPA stores it in `localStorage` under `agriconnect.token`.
- **Revocation:**
  - `POST /logout` deletes only the token used for that request.
  - `PUT /profile/password` deletes all of the user's other tokens (the current session stays signed in).
  - `POST /reset-password` deletes all of the user's tokens.
  - `PUT /admin/users/{user}/status` with `is_active: false` deletes all target tokens.
- **Active-account gate:** authenticated routes use the `active` middleware. A deactivated account gets `403` with the deactivated message. Because deactivation also revokes tokens, normal clients receive `401` on their next request.
- **Multi-role users:** roles are stored in `user_roles` (many-to-many), so a user may hold several roles. `super_admin` passes every permission check and receives the full permission slug list. There is no role-assignment API in Phase 1; roles are attached at registration or by seeders.

### 1.3 Rate limiting

| Limiter | Applies to | Limit | Key |
| --- | --- | --- | --- |
| `api` | Every `/api/*` route | 90 requests/minute | Authenticated user ID, otherwise client IP |
| `auth` | `POST /register`, `POST /login`, `POST /forgot-password`, `POST /reset-password` | 12 requests/minute | Client IP |

The four auth endpoints are inside both groups, so the stricter 12/minute auth limit applies. Counters live in the configured cache store (`database` locally). During local development, `php artisan cache:clear` resets throttle counters. In production, use headers/`retry_after` and back off.

### 1.4 CORS

Configured in `backend/config/cors.php` and locked to `FRONTEND_URL`:

- **Paths:** `api/*`
- **Allowed origins:** comma-separated list from `FRONTEND_URL` (default `http://localhost:5173`)
- **Allowed methods:** `GET, POST, PUT, PATCH, DELETE, OPTIONS`
- **Allowed headers:** `Accept, Authorization, Content-Type, X-Requested-With`
- **Credentials:** disabled (`supports_credentials: false`) — Bearer tokens are used, not cross-site cookies
- **Preflight max age:** 600 seconds

The browser `Origin` must exactly match one of the `FRONTEND_URL` values (scheme + host + port). Changing the frontend port/host requires updating `FRONTEND_URL` in `backend/.env`.

### 1.5 File uploads and method spoofing

- Uploads use the Laravel `public` disk (`backend/storage/app/public`), exposed at `APP_URL/storage/...` after `php artisan storage:link`. `APP_URL` must therefore be the browser-reachable backend URL (for example `http://localhost:8000`).
- Multipart forms cannot carry `PUT` bodies in PHP. Send the form as `POST` with `_method=PUT` (Laravel method spoofing). The routes are declared for `PUT`/`PATCH`; the SPA uses `POST` + `_method=PUT` for `PUT /profile`, `PUT /farms/{farm}` and `PUT /farmer/produce/{produce}`.
- **Avatar:** field `avatar`, image `jpg, jpeg, png, webp`, max **2048 KB**. `remove_avatar=true` removes it (a newly uploaded avatar wins over removal in the same request). Replacing or removing an avatar deletes the old file.
- **Farm images:** field `images[]`, up to **5 per farm**, each image `jpg, jpeg, png, webp`, max **4096 KB**. On update, `remove_image_ids[]` removes existing images owned by that farm, then new `images[]` are added; the total after removal plus additions must not exceed 5 (`422`, `errors.images`). Removed rows and their files are deleted. Deleting a farm deletes its images, its produce listings and those listings' image files.
- **Produce listing images:** field `images[]`, up to **5 per listing**, each image `jpg, jpeg, png, webp`, max **4096 KB**; files are stored under `produce/{listingId}` on the `public` disk. On update, `remove_image_ids[]` (max 20 entries) removes existing images owned by that listing, then new `images[]` are added; the total after removal plus additions must not exceed 5 (`422`, `errors.images` = `A produce listing can have at most 5 photographs.`). Removed rows and their files are deleted. Deleting a listing deletes all of its image files.
- The SPA sends all of these multipart updates as `POST` with `_method=PUT`.

### 1.6 Validation summary

- **Password policy** (`Password::defaults`): minimum 8 characters, at least one letter and at least one number. Registration, reset and password change also require `password_confirmation` matching `password`.
- **Mobile numbers:** normalized to digits; a 12-digit value beginning with `91` is reduced to the last 10 digits. Must match `^[6-9][0-9]{9}$` and be unique across users. Registration and account update strip non-digit characters; login strips non-digits for mobile lookup.
- **Email:** lowercased and trimmed on register/login/forgot/reset; must pass `email:rfc` and be unique. Email cannot be changed after registration.
- **Location hierarchy:** every location reference requires `state_id` (existing state), `district_id` (existing district in that state), `taluka_id` (existing taluka in that district) and `village_id` (existing village in that taluka). Mismatched hierarchy → `422`.
- **Terms:** `terms` is required and must be accepted (`true`, `1`, `"1"`, `"yes"`, `"on"`).
- **Produce listing:** `farm_id` must belong to the authenticated farmer's profile; `product_category_id` must exist; `title` is trimmed and max 120; `description` is trimmed, 10–2000 chars; `unit` enum; `price_per_unit` > 0 and ≤ 999999.99; `available_quantity` ≥ 0 and ≤ 999999.99.
- **Listing rejection:** `reason` is trimmed, required, 5–500 chars.
- **Public produce visibility:** an approved listing is public only while `available_quantity > 0`, its farmer profile is approved and its category is active. See [section 7](#7-public-produce-marketplace).

### 1.7 Enumerations

| Field | Allowed values |
| --- | --- |
| `role` (registration only) | `farmer`, `buyer` (roles `super_admin` and `equipment_owner` exist in RBAC but are not self-registerable) |
| `farming_type` | `conventional`, `organic`, `natural`, `mixed` |
| `irrigation_type` (nullable) | `drip`, `sprinkler`, `rainfed`, `canal`, `borewell`, `other` |
| `land_unit` | `acre`, `hectare`, `guntha` |
| `buyer_type` | `household`, `retailer`, `wholesaler`, `hotel_restaurant`, `institution`, `other` |
| `verification_status` (read-only) | `pending`, `approved`, `rejected` |
| `unit` (produce listing) | `kg`, `quintal`, `tonne`, `dozen`, `piece`, `bunch`, `litre`, `bag` |
| listing `status` (read-only) | `pending` ("Pending review"), `approved`, `rejected` |

---

## 2. Resource shapes

### 2.1 `UserResource`

```json
{
  "id": 2,
  "name": "Ramesh Patil",
  "email": "farmer@agriconnect.test",
  "mobile_number": "9876500001",
  "avatar_url": null,
  "is_active": true,
  "email_verified_at": "2026-12-18T15:18:48+05:30",
  "deactivated_at": null,
  "roles": [
    { "name": "farmer", "display_name": "Farmer" }
  ],
  "permissions": ["farms.manage"],
  "farmer_profile": { "...": "FarmerProfileResource, or null" },
  "buyer_profile": { "...": "BuyerProfileResource, or null" },
  "created_at": "2026-12-18T15:18:48+05:30",
  "updated_at": "2026-12-18T15:18:48+05:30"
}
```

- Fields marked "when loaded" in the list below are **omitted** from the JSON if the relation was not eager-loaded:
  - `roles`, `permissions` — present for auth responses (`/login`, `/register`, `/user`, `/profile`, profile updates, admin user list/status update, dashboard registrations) and always computed.
  - `farmer_profile` — present when the `farmerProfile` relation is loaded; `null` if the user has no farmer profile.
  - `buyer_profile` — present when the `buyerProfile` relation is loaded; `null` if the user has no buyer profile.
- `farmer_profile` embeds `farms` (with images and location names) and location names when loaded by auth responses. `rejection_reason` is only included when the viewer is the farmer themself or a `super_admin`; otherwise the key is omitted.

### 2.2 `FarmerProfileResource`

Used by public directory, admin farmer lists, approvals, and nested in `UserResource`.

```json
{
  "id": 1,
  "user_id": 2,
  "address": "Gat No. 124, Haveli, Pune, Maharashtra",
  "farming_type": "organic",
  "farming_type_label": "Organic farming",
  "primary_crops": ["Banana", "Mango", "Tomato", "Milk"],
  "verification_status": "approved",
  "verification_status_label": "Approved",
  "rejection_reason": null,
  "verified_at": "2026-12-18T15:18:48+05:30",
  "location": {
    "state_id": 1,
    "state": "Maharashtra",
    "district_id": 26,
    "district": "Pune",
    "taluka_id": 248,
    "taluka": "Haveli",
    "village_id": 29983,
    "village": "Agalambe"
  },
  "user": {
    "id": 2,
    "name": "Ramesh Patil",
    "email": "farmer@agriconnect.test",
    "mobile_number": "9876500001",
    "avatar_url": null,
    "is_active": true,
    "created_at": "2026-12-18T15:18:48+05:30"
  },
  "farms": [],
  "created_at": "2026-12-18T15:18:48+05:30",
  "updated_at": "2026-12-18T15:18:48+05:30"
}
```

- `rejection_reason`: visible only to the owning farmer or a `super_admin`; omitted for other viewers (including the public directory).
- `user`: `UserSummaryResource`; present when the `user` relation is loaded (public directory and admin endpoints do load it). It includes the approved farmer's email, mobile number and avatar so buyers can make contact.
- `farms`: present when loaded; ordered primary farm first, then by `farm_name`.

### 2.3 `FarmResource`

```json
{
  "id": 1,
  "farm_name": "Patil Organic Farm",
  "total_land_area": 5.5,
  "land_unit": "acre",
  "land_unit_label": "Acre",
  "irrigation_type": "drip",
  "irrigation_type_label": "Drip",
  "address": "Gat No. 124, Haveli, Pune",
  "is_primary": true,
  "location": {
    "state_id": 1,
    "state": "Maharashtra",
    "district_id": 26,
    "district": "Pune",
    "taluka_id": 248,
    "taluka": "Haveli",
    "village_id": 29983,
    "village": "Agalambe"
  },
  "images": [
    {
      "id": 3,
      "url": "http://localhost:8000/storage/farms/1/abc123.jpg",
      "original_name": "field.jpg",
      "sort_order": 0
    }
  ],
  "created_at": "2026-12-18T15:18:48+05:30",
  "updated_at": "2026-12-18T15:18:48+05:30"
}
```

- `total_land_area` is returned as a float; `is_primary` as a boolean.
- `irrigation_type` / `irrigation_type_label` are `null` when not set.
- In `FarmerProfileResource.location` / `FarmResource.location`, the `state`, `district`, `taluka`, `village` **names** are `null` when the corresponding relation was not loaded.
- `images` is included when the `images` relation is loaded; produce endpoints do not load farm images, so nested farms in `ProduceListingResource.farm` omit the `images` key.
- Deleting a farm also deletes its produce listings and their images (see [section 9.5](#95-delete-farmsfarm)).

### 2.4 `BuyerProfileResource`

```json
{
  "id": 1,
  "user_id": 4,
  "address": "Baner, Pune, Maharashtra",
  "buyer_type": "household",
  "buyer_type_label": "Household / Individual",
  "location": {
    "state_id": 1,
    "state": "Maharashtra",
    "district_id": 26,
    "district": "Pune",
    "taluka_id": 248,
    "taluka": "Haveli",
    "village_id": 29983,
    "village": "Agalambe"
  },
  "user": { "...": "UserSummaryResource when loaded" },
  "created_at": "2026-12-18T15:18:48+05:30",
  "updated_at": "2026-12-18T15:18:48+05:30"
}
```

### 2.5 `ActivityLogResource`

```json
{
  "id": 12,
  "action": "admin.farmer_approved",
  "description": "Approved farmer registration for Sunita Jadhav.",
  "user": { "id": 1, "name": "AgriConnect Admin", "email": "admin@agriconnect.test" },
  "subject_type": "FarmerProfile",
  "subject_id": 2,
  "properties": null,
  "ip_address": "127.0.0.1",
  "created_at": "2026-12-18T15:00:17+05:30"
}
```

- `user` is `null` if the actor was deleted (the API always eager-loads the relation).
- `subject_type` is the short model class name (`User`, `FarmerProfile`, `Farm`, or `null`), `subject_id` is the model key.
- `properties` is `null` or an object (never contains passwords or tokens).

### 2.6 Location resources

| Resource | Fields |
| --- | --- |
| State | `id`, `name`, `code` |
| District | `id`, `state_id`, `name` |
| Taluka | `id`, `district_id`, `name` |
| Village | `id`, `taluka_id`, `name` |

### 2.7 `ProductCategoryResource`

```json
{
  "id": 2,
  "name": "Fruits",
  "slug": "fruits",
  "description": "Orchard and field fruits, ripe and ready.",
  "is_active": true,
  "sort_order": 2,
  "listings_count": 2
}
```

- `listings_count` is included only when the query counted listings (`GET /categories`). It counts only **publicly visible** listings, not every listing in the category.
- In `ProduceListingResource.category`, the nested category omits `listings_count` because it is not counted there.

### 2.8 `ProduceListingResource`

```json
{
  "id": 1,
  "title": "Organic Bananas",
  "description": "Naturally ripened organic bananas grown at Sahyadri Fruit Orchard without chemical ripening agents.",
  "unit": "kg",
  "unit_label": "Kilogram (kg)",
  "price_per_unit": 45,
  "available_quantity": 250,
  "status": "approved",
  "status_label": "Approved",
  "is_publicly_visible": true,
  "approved_at": "2026-12-18T15:18:48+05:30",
  "category": { "id": 2, "name": "Fruits", "slug": "fruits", "description": "…", "is_active": true, "sort_order": 2 },
  "farm": { "...": "FarmResource" },
  "farmer_profile": { "...": "FarmerProfileResource with user and location names" },
  "images": [
    {
      "id": 1,
      "url": "http://localhost:8000/storage/produce/1/abc123.jpg",
      "original_name": "bananas.jpg",
      "sort_order": 0
    }
  ],
  "created_at": "2026-12-18T15:18:48+05:30",
  "updated_at": "2026-12-18T15:18:48+05:30"
}
```

- `price_per_unit` and `available_quantity` are numbers (`float`); `approved_at` is an ISO-8601 string or `null`.
- `is_publicly_visible` is computed: `status = "approved"` **and** `available_quantity > 0` **and** farmer profile `verification_status = "approved"` **and** category `is_active = true`. It does not control access to the farmer/admin endpoints; those lists show every listing regardless of visibility.
- `rejection_reason` and `rejected_at` are included only for the owning farmer and `super_admin`; for public and other viewers the keys are **omitted** (`rejection_reason` can be `null` for the owner). `approved_at` is always present (`null` when not approved).
- `images` is ordered by `sort_order` and is always an array (`[]` when none).
- `category`, `farm`, `farmer_profile` and `images` are included when their relations are loaded; every produce endpoint loads them. In the nested `farm`, location names are loaded but farm `images` are not. In the nested `farmer_profile`, location names and `user` are loaded, but the profile's `farms` are not.
- Public listing endpoints never expose a listing whose computed visibility is false; they return `404` instead.

---

## 3. Public authentication endpoints

All four routes below are throttled at **12 requests/minute per IP** (and also count against the 90/minute API limit).

### 3.1 `POST /register`

Creates a farmer or buyer account and signs the user in.

**Body (JSON or form):**

| Field | Type | Rules |
| --- | --- | --- |
| `role` | string | required, `farmer` or `buyer` |
| `name` | string | required, 2–100 chars |
| `email` | string | required, valid email, max 255, unique |
| `mobile_number` | string | required, normalized to `^[6-9][0-9]{9}$`, unique |
| `password` | string | required, confirmed, policy ≥8 chars with letters and numbers |
| `password_confirmation` | string | required, matches `password` |
| `terms` | boolean | required, accepted |
| `state_id`, `district_id`, `taluka_id`, `village_id` | integer | required, valid hierarchy |
| `address` | string | nullable, max 500 (profile address) |
| `farming_type` | string | required for farmers |
| `primary_crops` | string[] | required for farmers: 1–10 distinct non-empty strings, each max 60 |
| `farm_name` | string | required for farmers, max 120 (first farm) |
| `total_land_area` | number | required for farmers, > 0 and ≤ 100000 |
| `land_unit` | string | required for farmers |
| `irrigation_type` | string | nullable (first farm) |
| `farm_address` | string | nullable, max 500 (falls back to `address` when omitted) |
| `buyer_type` | string | required for buyers |

**Behaviour:**

- `farmer`: one database transaction creates the user, attaches the `farmer` role, creates a `FarmerProfile` with `verification_status: "pending"`, and creates the **first farm** (same location as the profile, `is_primary: true`). The account is active immediately and can sign in, but it does not appear in the public directory until approved by an admin.
- `buyer`: creates the user, attaches the `buyer` role and creates a `BuyerProfile`.
- Writes an activity log entry (`farmer.registered` or `buyer.registered`).
- Issues a Sanctum token.

**Response `201 Created`:**

```json
{
  "success": true,
  "message": "Farmer registration submitted. Your profile is pending admin verification.",
  "data": {
    "user": { "...": "UserResource" },
    "token": "1|plain-text-token",
    "token_type": "Bearer"
  }
}
```

Buyer message: `Buyer account created successfully. Welcome to AgriConnect!`

### 3.2 `POST /login`

**Body:**

| Field | Type | Rules |
| --- | --- | --- |
| `login` | string | required; email address **or** 10-digit Indian mobile number (optional `91` prefix, non-digits stripped) |
| `password` | string | required |

`email` is accepted as a fallback key when `login` is absent. Login is case-insensitive for email (lowercased before lookup).

**Behaviour:** invalid credentials → `422` with `errors.login` = `The provided email/mobile number or password is incorrect.` An inactive account with correct credentials → `403` with the deactivated message. Successful login writes `admin.login` for `super_admin` users.

**Response `200 OK`:** same `data` shape as `/register` (`user`, `token`, `token_type: "Bearer"`), message `Signed in successfully.`

### 3.3 `POST /forgot-password`

**Body:** `{ "email": "user@example.com" }`

Always returns `200 OK` with message:

`If an active account exists for that email, a password reset link has been sent.`

Unknown or inactive emails are silently ignored. For existing active accounts, Laravel's password broker creates a reset token and mails the link:

`{FRONTEND_URL}/reset-password?token=<token>&email=<url-encoded email>`

With the default local configuration (`MAIL_MAILER=log`, `QUEUE_CONNECTION=database`, sync mail) the email is written to `backend/storage/logs/laravel.log`. Configure SMTP in production.

### 3.4 `POST /reset-password`

**Body:**

| Field | Type | Rules |
| --- | --- | --- |
| `token` | string | required (from the reset link) |
| `email` | string | required, valid email |
| `password` | string | required, confirmed, password policy |
| `password_confirmation` | string | required, matches `password` |

**Behaviour:** valid token → updates the password, **revokes all of the user's tokens**, writes `auth.password_reset`, returns `200 OK` with message `Password reset successfully. You can now sign in with your new password.` Invalid/expired token or unknown email → `422` with `errors.email` = `This password reset link is invalid or has expired. Please request a new one.`

---

## 4. Authenticated account endpoints

All routes in this section require `Authorization: Bearer <token>` and an active account (`auth:sanctum`, `active`).

### 4.1 `GET /user` and `GET /profile`

Both return the authenticated user as `UserResource`, including `roles`, `permissions`, the loaded `farmer_profile` or `buyer_profile` (both keys are present: one is the profile resource, the other is `null`), profile location names, and for farmers the farms with images and location names.

### 4.2 `POST /logout`

Deletes the current access token. `200 OK`, no `data`. Other device tokens remain valid.

### 4.3 `PUT /profile` (also `PATCH /profile`; multipart via `POST` + `_method=PUT`)

Updates the account's own name, mobile and avatar. **Email cannot be changed.**

| Field | Type | Rules |
| --- | --- | --- |
| `name` | string | required, 2–100 chars |
| `mobile_number` | string | required, normalized, `^[6-9][0-9]{9}$`, unique except self |
| `avatar` | file | nullable, image `jpg/jpeg/png/webp`, max 2048 KB |
| `remove_avatar` | boolean | nullable; removes the current avatar if no new file is uploaded |

Returns `200 OK` with `data`: updated `UserResource` and message `Account details updated.`

### 4.4 `PUT /profile/password`

**Body:** `current_password`, `password`, `password_confirmation`.

- Incorrect `current_password` → `422`, `errors.current_password`.
- New password must satisfy the policy, be confirmed, and differ from `current_password` (`422`, `errors.password` if unchanged).
- On success: password is changed and **all other tokens** for this user are deleted; the current token stays valid. No `data`; message `Password updated. Other devices have been signed out.`

### 4.5 `PUT /farmer/profile` (role `farmer` only)

| Field | Type | Rules |
| --- | --- | --- |
| `state_id`, `district_id`, `taluka_id`, `village_id` | integer | required, valid hierarchy |
| `address` | string | nullable, max 500 |
| `farming_type` | string | required, enum |
| `primary_crops` | string[] | required, 1–10 distinct items, each max 60 |

Does not change verification status. Returns `200 OK` with `data`: full `UserResource` (`farmer_profile` updated, including its `farms`); message `Farmer profile updated.`

### 4.6 `PUT /buyer/profile` (role `buyer` only)

| Field | Type | Rules |
| --- | --- | --- |
| `state_id`, `district_id`, `taluka_id`, `village_id` | integer | required, valid hierarchy |
| `address` | string | nullable, max 500 |
| `buyer_type` | string | required, enum |

Returns `200 OK` with `data`: full `UserResource`; message `Buyer profile updated.`

`403` for a caller without the required role. Missing profile → `404`.

---

## 5. Location master data (public)

No authentication required. State → District → Taluka → Village cascading data comes from the seeded Maharashtra LGD dataset (`backend/database/data/maharashtra_locations.csv`).

| Method | Path | Response `data` | Notes |
| --- | --- | --- | --- |
| `GET` | `/locations/states` | `StateResource[]` | Active states only, sorted by name |
| `GET` | `/locations/states/{state}/districts` | `DistrictResource[]` | Districts of that state, sorted by name |
| `GET` | `/locations/districts/{district}/talukas` | `TalukaResource[]` | Talukas of that district, sorted by name |
| `GET` | `/locations/talukas/{taluka}/villages` | `VillageResource[]` | **All** villages of that taluka, sorted by name; not paginated (used to fill dropdowns) |

Missing state/district/taluka ID (including non-numeric) → `404`. None of these endpoints are paginated.

---

## 6. Public approved-farmer directory

Only farmer profiles with `verification_status = "approved"` are returned. Pending and rejected profiles behave as non-existent (`404`). No authentication is required. **Privacy note:** the public profile intentionally includes the farmer's name, email, mobile number, address, location and farms so buyers can contact them.

### 6.1 `GET /farmers`

Query parameters:

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `search` | string | – | Matches farmer name, any farm name, or `primary_crops` (LIKE, partial) |
| `state_id` | integer | – | Exact match on profile state |
| `district_id` | integer | – | Exact match on profile district |
| `taluka_id` | integer | – | Exact match on profile taluka |
| `village_id` | integer | – | Exact match on profile village |
| `farming_type` | string | – | Exact match (unknown value simply returns an empty page) |
| `per_page` | integer | `9` | Clamped to 3–24 |
| `page` | integer | `1` | Standard pagination |

Ordering: newest farmer profiles first (`created_at` descending). Response: paginated envelope of `FarmerProfileResource`, message `Approved farmers loaded.`

### 6.2 `GET /farmers/{farmer}`

`{farmer}` is the **farmer profile ID**, not the user ID (for example `/api/farmers/1` is Ramesh Patil, whose user ID is 2). Returns `data`: `FarmerProfileResource` including `user` summary and all farms (primary first, with images and location names), message `Farmer profile loaded.` Non-approved or unknown ID → `404`.

---

## 7. Public produce marketplace

No authentication required. Only **publicly visible** listings are exposed publicly: `status = "approved"`, `available_quantity > 0`, owning farmer profile `verification_status = "approved"` and product category `is_active = true`. Pending, rejected, out-of-stock, unverified-farmer and inactive-category listings behave as non-existent (`404` on detail), are excluded from lists and are not counted in category `listings_count`.

### 7.1 `GET /categories`

Returns `data`: array of active `ProductCategoryResource` (with `listings_count` counting publicly visible listings only), ordered by `sort_order` then `name`. Not paginated. Message `Produce categories loaded.`

Seeded categories: Vegetables, Fruits, Grains & Cereals, Pulses & Legumes, Spices & Condiments, Flowers & Plants, Dairy & Farm Products, Other Produce.

### 7.2 `GET /produce`

Query parameters:

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `search` | string | – | LIKE match on listing `title`, `description`, category `name` or farm `farm_name` |
| `category_id` | integer | – | Exact `product_category_id` |
| `district_id` | integer | – | Exact farm district (`farms.district_id`) |
| `unit` | string | – | Exact listing unit (enum value; unknown value returns an empty page) |
| `sort` | string | `newest` | `newest` (`created_at` desc, `id` desc), `price_asc` (`price_per_unit` asc, `id` asc), `price_desc` (`price_per_unit` desc, `id` desc); unknown values fall back to `newest` |
| `per_page` | integer | `9` | Clamped to 3–24 |
| `page` | integer | `1` | Standard pagination |

Returns paginated `ProduceListingResource` (public shape: no `rejection_reason` / `rejected_at`), message `Produce listings loaded.` Filter and pagination query strings are preserved in pagination URLs.

### 7.3 `GET /produce/{produce}`

`{produce}` is the produce listing ID. Returns `data`: `ProduceListingResource` (public shape), message `Produce listing loaded.` A non-visible or unknown listing returns `404` with `The requested resource was not found.`

---

## 8. Farmer produce management (role `farmer`)

All routes require a Bearer token, an active account, the `farmer` role and the `produce.manage` permission. The seeded `farmer` role holds `produce.manage`; `super_admin` cannot use these routes unless the user also holds the `farmer` role, because the `role:farmer` middleware runs as well.

- A farmer can only see and modify their own produce listings; another farmer's listing ID returns `404` from the controller (requests are validated first, so an invalid payload can return `422` before ownership is checked).
- There is no separate show endpoint; `GET /farmer/produce` returns full `ProduceListingResource` items including review fields.
- Listing `farm_id` must be one of the authenticated farmer's farms. The linked farm must remain on the profile; a listing cannot reference another farmer's farm.
- Status lifecycle:
  - Creating a listing sets `status = "pending"`.
  - Editing a `pending` listing keeps it `pending`.
  - Editing an `approved` listing keeps it `approved` (it stays publicly visible while the visibility conditions hold, e.g. stock > 0).
  - Editing a `rejected` listing **resubmits** it: `status` becomes `pending`, and `rejection_reason`, `approved_at`, `rejected_at` and `reviewed_by` are cleared.
- Images: see [section 1.5](#15-file-uploads-and-method-spoofing). At most 5 images and 4 MB each; the total after `remove_image_ids[]` plus newly uploaded `images[]` must not exceed 5 (`422`, `errors.images`). Removed image rows and files are deleted. Deleting a listing or its farm deletes all remaining listing image files.

Store / update field rules:

| Field | Type | Rules |
| --- | --- | --- |
| `farm_id` | integer | required, must be a farm owned by the authenticated farmer |
| `product_category_id` | integer | required, existing product category |
| `title` | string | required, trimmed, max 120 |
| `description` | string | required, trimmed, 10–2000 chars |
| `unit` | string | required, enum (`kg`, `quintal`, `tonne`, `dozen`, `piece`, `bunch`, `litre`, `bag`) |
| `price_per_unit` | number | required, > 0, max 999999.99 |
| `available_quantity` | number | required, ≥ 0, max 999999.99 |
| `images[]` | files | nullable array, max 5; each image JPG/JPEG/PNG/WebP, max 4096 KB |
| `remove_image_ids[]` | integers | update only; nullable array max 20; only IDs belonging to this listing are removed |

### 8.1 `GET /farmer/produce`

Returns `data`: array of the farmer's own `ProduceListingResource`, newest first, not paginated. Includes `rejection_reason` and `rejected_at` because the viewer is the owner. Message `Your produce listings loaded.`

Pending (unverified) farmers can use the workspace; their listings remain hidden from the public marketplace until the farmer profile is approved.

### 8.2 `POST /farmer/produce`

Multipart form-data (or JSON when there are no images). Returns `201 Created` with `data`: the new `ProduceListingResource` (status `pending`), message `Produce listing submitted for review.` Writes activity log `produce.created`.

### 8.3 `PUT /farmer/produce/{produce}` (also `PATCH`; multipart uses `POST` + `_method=PUT`)

Full update: all required fields must be sent. Returns `data`: updated `ProduceListingResource`. Message is `Produce listing updated and resubmitted for review.` when the listing was `rejected` and is now `pending`; otherwise `Produce listing updated successfully.` Writes `produce.updated`, or `produce.resubmitted` for a rejected listing.

### 8.4 `DELETE /farmer/produce/{produce}`

Deletes the listing, its image rows and its stored image files. Returns `200 OK`, **no `data`**, message `Produce listing removed successfully.` Writes `produce.deleted` with subject type `FarmerProfile` and `properties.produce_listing_id`. Unknown or unowned listing → `404`.

---

## 9. Farm management (role `farmer`)

All routes require a Bearer token, an active account and the `farmer` role. A farmer can only see and modify their own farms; another farmer's farm ID returns `404`. Farms carry `is_primary` semantics:

- The **first** farm created for a profile is always primary, regardless of `is_primary` in the request.
- Creating or updating a farm with `is_primary=true` demotes all other farms of that profile to `is_primary=false`.
- A primary farm **cannot be demoted** by sending `is_primary=false`: the update returns `200 OK` and the farm stays primary. To change the primary farm, set `is_primary=true` on another farm, or delete the primary farm (the remaining farm with the lowest ID becomes primary).
- A farmer must keep **at least one farm**; deleting the last one fails with `422` (`errors.farm`).

Store and update field rules:

| Field | Type | Store | Update |
| --- | --- | --- | --- |
| `farm_name` | string | required, max 120 | required, max 120 |
| `total_land_area` | number | required, > 0, ≤ 100000 | required, > 0, ≤ 100000 |
| `land_unit` | string | required, enum | required, enum |
| `irrigation_type` | string | nullable, enum | nullable, enum |
| `address` | string | nullable, max 500 | nullable, max 500 |
| `state_id`, `district_id`, `taluka_id`, `village_id` | integer | required, valid hierarchy | required, valid hierarchy |
| `is_primary` | boolean | nullable | nullable |
| `images[]` | files | nullable, max 5, each image ≤ 4096 KB | nullable, max 5, each image ≤ 4096 KB |
| `remove_image_ids[]` | integers | – | nullable, max 20 entries; only IDs belonging to this farm are removed |

### 9.1 `GET /farms`

Returns `data`: array of the farmer's `FarmResource`, ordered primary first, then by `farm_name`. Not paginated. Message `Farms loaded.`

### 9.2 `POST /farms`

Multipart form-data (or JSON when no images). Returns `201 Created` with `data`: the new `FarmResource` (images and location names loaded), message `Farm added successfully.` Writes activity log `farm.created`.

### 9.3 `GET /farms/{farm}`

Returns `data`: `FarmResource` for an owned farm, message `Farm loaded.` Unknown or unowned → `404`.

### 9.4 `PUT /farms/{farm}` (also `PATCH`; multipart uses `POST` + `_method=PUT`)

Replaces the modifiable farm fields (full update — all required fields must be sent). Removing and adding images are handled in the same request. If the resulting image count exceeds 5 → `422`, `errors.images` = `A farm can have at most 5 photographs.` Returns `data`: updated `FarmResource`, message `Farm updated successfully.` Writes `farm.updated`.

### 9.5 `DELETE /farms/{farm}`

Deletes the farm, its images (rows and files) and, if it was primary, promotes the remaining farm with the lowest ID. Deleting a farm also removes its produce listings and those listings' image files (foreign-key cascade plus file cleanup). Returns `200 OK`, **no `data`**, message `Farm removed successfully.` Writes `farm.deleted` with `properties.farm_id`. Last farm → `422`, `errors.farm` = `You must keep at least one farm on your profile.`

---

## 10. Admin endpoints (RBAC)

All admin routes require a Bearer token and an active account, plus the listed permission. `super_admin` passes every check because `User::hasPermission` returns `true` for `super_admin`. Other roles receive `403` (`You do not have permission to perform this action.`) when the permission is missing.

Seeded permission matrix:

| Role | Permissions |
| --- | --- |
| `super_admin` | all 9: `users.view`, `users.manage`, `farmers.review`, `farms.manage`, `produce.manage`, `produce.review`, `reports.view`, `locations.manage`, `settings.manage` |
| `farmer` | `farms.manage`, `produce.manage` |
| `buyer` | none |
| `equipment_owner` | none |

`locations.manage` and `settings.manage` exist in RBAC for future phases; no endpoint uses them yet. `produce.manage` is used by the farmer produce routes (which also require role `farmer`); `produce.review` gates the admin produce endpoints below.

### 10.1 `GET /admin/dashboard` — `reports.view`

Returns:

```json
{
  "data": {
    "stats": {
      "total_users": 5,
      "total_farmers": 2,
      "total_buyers": 1,
      "total_equipment_owners": 1,
      "pending_farmers": 1,
      "approved_farmers": 1,
      "rejected_farmers": 0,
      "active_users": 5,
      "inactive_users": 0,
      "total_farms": 3,
      "pending_produce_listings": 2,
      "approved_produce_listings": 2,
      "rejected_produce_listings": 0,
      "total_produce_listings": 4
    },
    "monthly_registrations": [
      { "label": "Jul 2026", "count": 0 }
    ],
    "recent_registrations": [
      { "...": "UserResource for the 6 newest users" }
    ]
  }
}
```

- `monthly_registrations`: 6 entries, oldest month first, ending with the current month; `count` is the number of users whose `created_at` falls in that month. `label` format is `M Y` in the app timezone.
- `recent_registrations`: up to 6 newest users as `UserResource` (with `roles`, `permissions`, `farmer_profile` including state/district names; states/districts only, no farms). Not paginated.
- `pending_produce_listings`, `approved_produce_listings`, `rejected_produce_listings`, `total_produce_listings`: counts of all produce listings by review status, regardless of public visibility.

### 10.2 `GET /admin/farmers` — `farmers.review`

Paginated list of farmer profiles for moderation.

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `status` | string | `pending` | One of `pending`, `approved`, `rejected`; an unrecognized value applies no status filter |
| `search` | string | – | Matches farmer name/email/mobile or any farm name (LIKE) |
| `per_page` | integer | `12` | Clamped to 5–50 |

Order: newest profiles first. Response: paginated `FarmerProfileResource` (with `user`, location names, `farms` with images), message `Farmer registrations loaded.`

### 10.3 `GET /admin/farmers/pending` — `farmers.review`

Same as `GET /admin/farmers` with `status` forced to `pending` (any `status` query parameter is ignored; `search` and `per_page` still apply).

### 10.4 `PUT /admin/farmers/{farmer}/approve` — `farmers.review`

`{farmer}` is the farmer profile ID. No body required.

- Sets `verification_status: "approved"`, `verified_at: now`, `verified_by: admin ID`, clears `rejection_reason`.
- Already-approved profile → `422`, `errors.verification_status` = `This farmer registration is already approved.` (A previously rejected profile can be approved.)
- Writes `admin.farmer_approved` (description `Approved farmer registration for {name}.`).
- Returns `data`: updated `FarmerProfileResource` with user, verifier, location and farms; message `{Name} is now a verified farmer.`

Once approved, the farmer appears in the public directory (`GET /farmers`). Approval does not affect the farmer's ability to sign in.

### 10.5 `PUT /admin/farmers/{farmer}/reject` — `farmers.review`

**Body:** `{ "reason": "..." }` — required string, 5–500 characters after trimming.

- Only profiles in `pending` status can be rejected; otherwise `422`, `errors.verification_status` = `Only pending farmer registrations can be rejected.`
- Sets `verification_status: "rejected"`, stores `rejection_reason`, clears `verified_at`, records `verified_by`.
- Writes `admin.farmer_rejected` with `properties.reason`.
- Returns `data`: updated `FarmerProfileResource`, message `Farmer registration rejected.`

### 10.6 `GET /admin/users` — `users.view`

Paginated user list with roles, permissions, farmer profile (with location and farms/images names) and buyer profile.

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `search` | string | – | Matches name, email or mobile (LIKE) |
| `role` | string | – | Exact role name (`super_admin`, `farmer`, `buyer`, `equipment_owner`) |
| `status` | string | – | `active` (`is_active = true`) or `inactive` (`is_active = false`); anything else applies no status filter |
| `per_page` | integer | `15` | Clamped to 5–50 |

Order: newest users first. Response: paginated `UserResource`, message `Users loaded.`

### 10.7 `PUT /admin/users/{user}/status` — `users.manage`

**Body:** `{ "is_active": true | false }` (required boolean).

- **Deactivate (`false`):** sets `is_active = false`, `deactivated_at = now`, and deletes all of the target user's Sanctum tokens. The user can no longer sign in (`403`) and existing tokens stop working (`401`).
- **Activate (`true`):** sets `is_active = true`, `deactivated_at = null`. The user can sign in again.
- An admin cannot deactivate their own account → `422`, `errors.is_active` = `You cannot deactivate your own account.`
- Writes `admin.user_deactivated` or `admin.user_activated`.
- Returns `data`: updated `UserResource` (roles, permissions, profiles loaded); message `User account deactivated and signed out.` or `User account activated.`

### 10.8 `GET /admin/roles` — `users.view`

Returns `data`: array of `RoleResource` sorted by `display_name`:

```json
{ "id": 1, "name": "super_admin", "display_name": "Super Admin", "description": "Full access to platform administration and moderation." }
```

Not paginated. Message `Roles loaded.`

### 10.9 `GET /admin/activity-logs` — `users.view`

Paginated audit trail, newest first.

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `search` | string | – | Matches description, action or actor name/email (LIKE) |
| `action` | string | – | Exact match on the action slug |
| `per_page` | integer | `15` | Clamped to 5–50 |

Response: paginated `ActivityLogResource`, message `Activity logs loaded.`

Recorded actions:

| Action | Actor | Trigger |
| --- | --- | --- |
| `farmer.registered` | new farmer | Farmer registration |
| `buyer.registered` | new buyer | Buyer registration |
| `admin.login` | super admin | Successful login by a `super_admin` |
| `auth.password_reset` | user | Password reset via emailed token |
| `admin.farmer_approved` | admin | Farmer approved |
| `admin.farmer_rejected` | admin | Farmer rejected (includes `reason` property) |
| `admin.user_activated` | admin | User reactivated |
| `admin.user_deactivated` | admin | User deactivated |
| `farm.created` | farmer | Farm added |
| `farm.updated` | farmer | Farm updated |
| `farm.deleted` | farmer | Farm deleted (includes `farm_id` property) |
| `produce.created` | farmer | Produce listing submitted for review |
| `produce.updated` | farmer | Produce listing updated while pending or approved |
| `produce.resubmitted` | farmer | Rejected produce listing edited and resubmitted (`status` returns to `pending`) |
| `produce.deleted` | farmer | Produce listing deleted (subject is the farmer profile; `properties.produce_listing_id`) |
| `admin.produce_approved` | admin | Produce listing approved from pending or rejected |
| `admin.produce_rejected` | admin | Produce listing rejected (includes `reason` property) |

### 10.10 `GET /admin/produce` — `produce.review`

Paginated moderation list of produce listings across all statuses.

| Parameter | Type | Default | Behaviour |
| --- | --- | --- | --- |
| `status` | string | `pending` | `pending`, `approved`, `rejected`; any other value (including `all`) applies no status filter |
| `search` | string | – | LIKE match on listing `title`, category `name`, farm `farm_name`, farmer `name` or farmer `email` |
| `category_id` | integer | – | Exact `product_category_id` (ignored when ≤ 0) |
| `per_page` | integer | `12` | Clamped to 5–50 |

Order: newest first (`created_at` desc, `id` desc). Response: paginated `ProduceListingResource` with review fields (`rejection_reason`, `rejected_at`) and `is_publicly_visible` on every row, message `Produce listings loaded.` Approved rows that are not publicly visible (for example an approved listing of an unverified farmer or with zero stock) are included with `is_publicly_visible: false` for oversight.

### 10.11 `PUT /admin/produce/{produce}/approve` — `produce.review`

No body required. `{produce}` is the produce listing ID.

- Approves a `pending` or `rejected` listing: sets `status = "approved"`, `rejection_reason = null`, `approved_at = now`, `rejected_at = null`, `reviewed_by = admin ID`.
- Already-approved listing → `422`, `errors.status` = `This produce listing is already approved.` Unknown listing → `404`.
- Writes `admin.produce_approved` (description `Approved produce listing "{title}" from {farmer name}.`).
- Returns `data`: updated `ProduceListingResource` (with review fields and computed `is_publicly_visible`).
- Message is `{title} is now approved and live on the marketplace.` when the listing is publicly visible; otherwise `{title} is approved. It will appear on the marketplace once the farmer is verified and stock is available.` (the listing is saved and approved but remains hidden from public endpoints until all visibility conditions hold).

### 10.12 `PUT /admin/produce/{produce}/reject` — `produce.review`

**Body:** `{ "reason": "..." }` — required string, trimmed, 5–500 characters; validation failures return `422` on `errors.reason`.

- Rejects a `pending` or `approved` listing (approved listings can be taken down): sets `status = "rejected"`, stores `rejection_reason`, sets `rejected_at = now`, clears `approved_at`, records `reviewed_by = admin ID`.
- Already-rejected listing → `422`, `errors.status` = `This produce listing is already rejected.` Unknown listing → `404`.
- Writes `admin.produce_rejected` with `properties.reason` (description `Rejected produce listing "{title}" from {farmer name}.`).
- Returns `data`: updated `ProduceListingResource`, message `Produce listing rejected.`
- The listing disappears from public endpoints immediately. The owning farmer sees the rejection reason on `GET /farmer/produce` and can edit and resubmit it (`POST /farmer/produce/{id}` with `_method=PUT`), which returns it to `pending`.

---

## 11. Endpoint index

| Method | Path | Access |
| --- | --- | --- |
| `POST` | `/register` | Public (12/min per IP) |
| `POST` | `/login` | Public (12/min per IP) |
| `POST` | `/forgot-password` | Public (12/min per IP) |
| `POST` | `/reset-password` | Public (12/min per IP) |
| `GET` | `/user` | Bearer + active |
| `POST` | `/logout` | Bearer + active |
| `GET` | `/profile` | Bearer + active |
| `PUT`, `PATCH` | `/profile` | Bearer + active (multipart via `POST` + `_method=PUT`) |
| `PUT` | `/profile/password` | Bearer + active |
| `PUT` | `/farmer/profile` | Bearer + active + role `farmer` |
| `PUT` | `/buyer/profile` | Bearer + active + role `buyer` |
| `GET` | `/locations/states` | Public |
| `GET` | `/locations/states/{state}/districts` | Public |
| `GET` | `/locations/districts/{district}/talukas` | Public |
| `GET` | `/locations/talukas/{taluka}/villages` | Public |
| `GET` | `/farmers` | Public |
| `GET` | `/farmers/{farmer}` | Public |
| `GET` | `/categories` | Public |
| `GET` | `/produce` | Public |
| `GET` | `/produce/{produce}` | Public |
| `GET` | `/farms` | Bearer + active + role `farmer` |
| `POST` | `/farms` | Bearer + active + role `farmer` |
| `GET` | `/farms/{farm}` | Bearer + active + role `farmer` (owner only) |
| `PUT`, `PATCH` | `/farms/{farm}` | Bearer + active + role `farmer` (owner only) |
| `DELETE` | `/farms/{farm}` | Bearer + active + role `farmer` (owner only) |
| `GET` | `/farmer/produce` | Bearer + active + role `farmer` + `produce.manage` |
| `POST` | `/farmer/produce` | Bearer + active + role `farmer` + `produce.manage` |
| `PUT`, `PATCH` | `/farmer/produce/{produce}` | Bearer + active + role `farmer` + `produce.manage` (owner only; multipart via `POST` + `_method=PUT`) |
| `DELETE` | `/farmer/produce/{produce}` | Bearer + active + role `farmer` + `produce.manage` (owner only) |
| `GET` | `/admin/dashboard` | Bearer + active + `reports.view` |
| `GET` | `/admin/farmers` | Bearer + active + `farmers.review` |
| `GET` | `/admin/farmers/pending` | Bearer + active + `farmers.review` |
| `PUT` | `/admin/farmers/{farmer}/approve` | Bearer + active + `farmers.review` |
| `PUT` | `/admin/farmers/{farmer}/reject` | Bearer + active + `farmers.review` |
| `GET` | `/admin/produce` | Bearer + active + `produce.review` |
| `PUT` | `/admin/produce/{produce}/approve` | Bearer + active + `produce.review` |
| `PUT` | `/admin/produce/{produce}/reject` | Bearer + active + `produce.review` |
| `GET` | `/admin/users` | Bearer + active + `users.view` |
| `PUT` | `/admin/users/{user}/status` | Bearer + active + `users.manage` |
| `GET` | `/admin/roles` | Bearer + active + `users.view` |
| `GET` | `/admin/activity-logs` | Bearer + active + `users.view` |

All API routes also pass through the `api` limiter (90/minute per user or IP). Routes not in this table return the JSON `404` envelope.
