# CandyCutz System Documentation

**Last verified:** 2026-12-18  
**Authoritative Architecture:** [`../ARCHITECTURE.md`](../ARCHITECTURE.md)  
**Production Platform:** `candycutz-api` (Laravel 12 / PHP 8.5 on FrankenPHP) + `candycutz-web` (Vue 3 PWA on Nginx)  
**Location:** Keffi, Nasarawa State, Nigeria

This manual documents every operational subsystem, workflow, security control, and deployment procedure of the CandyCutz platform as implemented in this repository.

---

## 1. Architecture Overview & Domain Boundaries

CandyCutz uses a single backend API surface (`/api/v1/*`) with **429 registered routes**, **48 Eloquent models**, and **68 schema migrations**. All business rules — availability, pricing, permissions, encryption, payment reconciliation, and refunds — are owned exclusively by `barbing-saloon-api`.

### 1.1 Backend Route Modules (`barbing-saloon-api/routes/api/v1/`)

| Module | Responsibility |
| --- | --- |
| `auth.php` | Registration, login, demo login, 2FA login verification, step-up OTP/verify, social login, password reset, email verification, sessions, logout |
| `catalogue.php` | Services, categories, barbers, service zones, gallery, blog, testimonials, facilities, public settings & theme |
| `booking.php` | Customer appointments, authoritative slot availability, barber chair operations, express daily-counter walk-ins |
| `payments.php` | Paystack checkout & webhooks, manual bank transfer receipt upload/review, refunds & payouts, unified payments ledger |
| `account.php` | Customer profile, `@username`, addresses, wishlist, notifications, preferences, device tokens |
| `admin.php` | Operations, CMS (hero, brand, blog, gallery, testimonials, working hours, contact map pin), bulk service imports, Brevo/email setup, feature flags, backups, health diagnostics, failed jobs, audit logs |
| `consent.php` | Customer legal consent status and versioned acceptance gate |

### 1.2 Backend Domains (`barbing-saloon-api/app/Domain/`)

The backend separates domain rules across 11 focused domains:

`Admin` · `Booking` · `Catalogue` · `Content` · `Gate` · `Identity` · `Media` · `Notification` · `Payment` · `Shared` · `System`

Every controller returns the standardized `ApiResponse` envelope:

```json
{ "success": true, "message": "...", "data": {}, "meta": {} }
{ "success": false, "message": "...", "error": { "code": "ERROR_CODE", "details": {} } }
```

### 1.3 Frontend Portal Structure (`barbing-saloon-web/src/`)

- **`src/portals/`**: `public`, `auth`, `customer`, `barber`, `admin`, `superadmin` (layout and route composition).
- **`src/features/`**: Shared feature slices (`appointments`, `analytics`, `finance`, `refunds`, `no-shows`, `customers`, `barbers`, `services`, `gallery`, `directions`, `verification`).
- **`src/modules/`**: Portal-specific pages, stores, and composables.
- **`src/core/`**: Single Axios API client (`ApiError`, request tracing, step-up token injection), route guards, theme switcher, floating alert/confirm system, tab-isolated session storage.
- **`src/shared/`**: Reusable UI primitives, dropdown styling, brand wordmark, and API utilities.

---

## 2. Authentication, Session Isolation & Strict 1-to-1 Portal Enforcement

### 2.1 Strict Portal-to-Role Matrix

Every login screen passes an explicit `portal` identifier (`customer`, `barber`, `admin`, or `super_admin`) to the API:

| Login Page | Component | `portal` Value | Permitted Role |
| --- | --- | --- | --- |
| `/login`, `/customer/login`, `/customer/register` | `LoginPage.vue`, `RegisterPage.vue` | `customer` | `customer` only |
| `/barber/login` | `BarberLoginPage.vue` | `barber` | `barber` only |
| `/admin/login` | `AdminLoginPage.vue` | `admin` | `admin` only |
| `/superadmin/login` | `AdminLoginPage.vue` | `super_admin` | `super_admin` only |

### 2.2 Enforcement Flow (Defense-in-Depth)

1. **Password Validation First (No Role Enumeration):** `AuthenticateUser` verifies account existence, admin lockout status, password hash, and active status **before** checking the `portal` field. Invalid passwords always return `401 AUTH_INVALID_CREDENTIALS` so attackers cannot probe account roles.
2. **Backend Portal Rejection:** When the authenticated user's role does not match `portal`, the API logs `auth.portal_mismatch` to `audit_logs` and throws `AuthException::forbiddenPortal()` (`403`, `AUTH_PORTAL_FORBIDDEN`, `"You do not have access to log in here."`). Zero Sanctum tokens and zero 2FA OTP challenges are created.
3. **2FA, Demo & Social Login Enforcement:**
   - `POST /api/v1/auth/verify-2fa` verifies both the request `portal` and the cached challenge `portal`.
   - `POST /api/v1/auth/demo-login` rejects mismatched `portal` vs requested `role` / resolved user role.
   - `POST /api/v1/auth/social-login` rejects existing users whose role does not match `portal` **before** modifying `auth_provider`/`provider_id` or issuing tokens, and refuses to auto-register unknown Google accounts from non-`customer` portals.
4. **Frontend Guard & Redirect:** `auth.store.js` runs `assertPortalMatches()` as defense-in-depth before storing any session state, revoking the token immediately if a mismatch ever occurs. Login pages invoke `handlePortalForbiddenRedirect()` from `src/modules/auth/utils/portalAccess.js`, displaying an error toast (`"You do not have access to log in here."`) and redirecting the user to `/`.
5. **Backward Compatibility:** When raw API requests omit `portal`, existing API behavior is preserved for non-portal clients and legacy contract tests.

### 2.3 Tab-Isolated Web Sessions & Selective Token Revocation

- Web auth tokens are scoped per browser tab via `src/core/auth/tabSession.js` and cleared immediately on logout (`POST /api/v1/auth/logout` deletes only the current Sanctum token).
- Customers and barbers can manage active sessions via `GET /api/v1/auth/sessions`, `POST /api/v1/auth/sessions/revoke-others`, and `DELETE /api/v1/auth/sessions/{id}`.

### 2.4 Google OAuth & People API Enrichment

- Configured in **Admin → Google Authentication** and/or via `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_IDS`.
- Uses Google Identity Services OAuth 2.0 popup flow (`useSocialAuth.js`).
- Backend verifies tokens via Google `tokeninfo` (checking audience match) and fetches OpenID `userinfo`.
- Best-effort enrichment via the Google People API imports **full name**, **mobile phone number**, **bio**, **high-resolution avatar**, **gender**, and **primary street address** without failing sign-in if optional scopes are declined.

### 2.5 Customer Usernames & Profile Structure

- Customer handles require a leading `@` (kept in the profile username input by default).
- Customer profile supports inclusive gender values (`male`, `female`, `prefer_not_to_say`), collapsible Email and Privacy cards, enlarged rounded-square avatar, and inline edit toggle showing `"Not set yet"` for unset fields.

---

## 3. Data Encryption at Rest, Blind Indexing & Security Controls

### 3.1 Field-Level Encryption (`app/Support/Crypto/`)

| Utility | Purpose |
| --- | --- |
| `SafeEncryptedString` | Eloquent cast encrypting string PII/financial fields with Laravel `Crypt` while safely reading legacy plaintext during migration |
| `SafeEncryptedArray` | Eloquent cast encrypting structured array/JSON fields |
| `BlindIndex` | Deterministic keyed HMAC-SHA256 hash generation for exact-match lookups and unique constraints on encrypted columns (e.g., `phone_bidx`, `provider_id_bidx`) |
| `EncryptedFileVault` | Encrypted storage helper for sensitive uploaded documents (receipts and private attachments) |

Encrypted columns introduced by `2026_12_17_000001_add_encryption_security_and_refund_workflow_columns.php`:
- `users`: `phone`, `real_name`, `provider_id` (plus `phone_bidx`, `provider_id_bidx`, and `two_factor_enabled`).
- `barbers`: `account_name`, `account_number`.
- `addresses`: `landmark`.
- `refund_requests`: `payout_account_number`, `payout_account_name`.

To backfill existing plaintext rows idempotently:
```powershell
C:\xampp\php\php.exe artisan security:encrypt-existing-records
```

### 3.2 Admin Login 2FA, Step-Up Auth & Lockout

- **Login Lockout:** Admin and Super Admin accounts lock out temporarily after repeated failed password attempts (`admin_login_lockout:{id}` cache key, configured via `security.admin_lockout_attempts` / `security.admin_lockout_minutes`).
- **Admin Login 2FA:** Optional email OTP challenge issued after password verification (`POST /api/v1/auth/verify-2fa`). Never triggered on wrong-portal attempts.
- **Step-Up Verification (`X-Step-Up-Token`):** Sensitive admin executions (such as finalizing refunds/payouts and high-impact security changes) require short-lived Step-Up verification via `POST /api/v1/auth/step-up/request-otp` and `POST /api/v1/auth/step-up/verify` (6-digit email OTP or password fallback when allowed).

### 3.3 Tamper-Evident Audit Chain

Every privileged or security-critical action is recorded in `audit_logs` with `prev_hash` and `entry_hash` forming an append-only hash chain verified via `AuditLogger::verifyChain()` and exposed on the Admin Security status endpoint.

---

## 4. Booking Engine & Express Daily-Counter Walk-In Operations

### 4.1 Authoritative Availability & Concurrency Locking

- Slot calculation is performed strictly server-side combining branch operating hours, holidays, barber working hours, blocked periods, multi-service durations, cleanup buffers, and Keffi home-service zone rules.
- `BookingService` wraps booking creation inside `DB::transaction` with `lockForUpdate()` to prevent double-booking races.
- Unpaid pending holds are automatically released by `php artisan bookings:release-unpaid` (recording sweeper heartbeat telemetry).

### 4.2 Keffi Home-Service Zones

Seeded zones from `KeffiOperationsSeeder`:
1. **Keffi Central Zone** (BCG, Angwan Kare, Main Market, Total Filling Station corridor)
2. **University Axis Zone** (NSUK Main Campus, High Court, Pyanku, GRA)
3. **Outskirts Zone** (Akwanga Road Axis, Gidan Zakara, Keffi Bypass corridor)

### 4.3 Appointment Lifecycle

```text
draft → pending → confirmed → checked_in → in_progress → completed
                                        ↘ cancelled
                                        ↘ no_show
```

### 4.4 Express Daily-Counter Walk-In Flow

Available on **Admin** (`/admin/walk-in`, `/superadmin/walk-in`) and **Barber** portals to eliminate chair-side bottlenecks:
- **Daily Counter Reset:** Tracks a per-day sequence (`walk_in_sequence`) that resets daily.
- **Mode A — Quick Anonymous Walk-In:** Skips personal data collection and generates a structured label `CUS/WALK-IN/YYYY-MM-DD/HH:MM` so staff only choose the **style/service** and **payment status**.
- **Mode B — Named Client Walk-In:** Captures optional client name/contact details alongside style, barber assignment, and payment status.
- Records integrate directly into the **Unified Payments Ledger** (with nullable `customer_id` supported by `2026_12_17_150000_add_walk_in_sequence_and_nullable_payment_customer.php`).

---

## 5. Payments, Fee Allocation & Issue-Gated Refunds Workflow

### 5.1 Payment Gateways

- **Paystack (Primary):** Naira-native checkout with server-side reference verification, HMAC-SHA512 webhook signature validation (`hash_equals()`), and event-ID idempotency.
- **Manual Bank Transfer:** Upload-and-verify receipt workflow (`awaiting_transfer → receipt_uploaded → under_review → verified | rejected`) with SLA expiration timers and signed private-disk viewing.
- **Stripe (Optional):** Retained inside the gateway abstraction and disabled by default.

### 5.2 Fee Allocation Policy

During Paystack checkout, **gateway processing charges are borne by the customer**. CandyCutz retains the full service principal, and the Payments Monitor tracks:
- **Service Principal** (net salon revenue)
- **Customer Paystack Fee**
- **Total Paid by Client**
- **Refunded Amount**
- **Net Salon Revenue**

### 5.3 Unified Payments & Refunds Command Center (`/admin/payments`, `/superadmin/payments`)

Consolidates four live operational views:
1. **Live Payments Ledger:** Real-time DB records with Paystack verification status, channel badge, walk-in tag, barber reassignment, and **Sync with Paystack** action.
2. **Transfer Queue:** Pending manual bank-transfer receipts awaiting approval/rejection.
3. **Refunds & Payouts:** End-to-end refund queue connecting customer requests, optional barber recommendations/notes, and admin-finalized gateway payout execution (with encrypted customer payout bank fields when bank payout applies).
4. **Gateway Webhooks:** Visibility into webhook delivery health and verification state.

### 5.4 Session Outcome Indicators & Issue-Gated Refunds

To prevent accidental refunds of clean, completed services:
- Each row in the Payments Monitor displays a **session outcome indicator** separating **successful / clean completed** sessions from **`no_show` or issue** rows.
- The direct **Refund** action is **hidden** for clean completed/active sessions and shown **only** on rows with a `no_show` or recorded issue status.
- Executing a refund requires Admin / Super Admin authority and passes through **2FA Step-Up verification** when enabled.

---

## 6. CMS, Media Pipeline, Bulk Service Import & Performance

- **Hero & Brand Identity CMS:** Live admin edits immediately reflect on public pages after cache invalidation.
- **Testimonials Moderation:** Admin preview renders **only live approved and featured** testimonials (deleted/unapproved items are excluded), supports bulk delete, and busts both server and service-worker caches upon moderation.
- **Bulk Service Import:** Supports selectable-text PDF tables, wrapped PDF lines, and CSV/TXT files via browser-side `pdfjs-dist` parsing (served with proper `.mjs` `application/javascript` MIME type in `nginx.conf` and blob-worker CSP allowance). Ready-to-use templates live in [`../imports/`](../imports/).
- **Google Maps Shop Pin:** Admin Contact CMS resolves exact Google Maps embed place pins without letting viewport camera panning overwrite the authoritative shop coordinates.
- **Media Hardening:** Uploaded images are validated, EXIF-stripped, and converted to WebP with thumbnails.
- **Caching & Load Speed:** Public catalogue GET routes emit `PublicCacheHeaders` (`stale-while-revalidate`); the web app pairs service-worker caching, preconnect hints, and idle background prefetching to keep initial paints fast.
- **UI & Theme Parity:** Light and dark mode toggles live on the **Barber profile page** and in the **Admin / Super Admin dashboard header**; global styled dropdowns and centered mobile floating alert/confirmation cards apply across both themes.

---

## 7. Notifications & Email Delivery Pipeline

- **Email Transport:** **Brevo API** is the primary transactional email provider, with configurable **SMTP fallback** and optional **Resend** support.
- **Admin Email Console:** Tracks delivery statuses and analytics with search, sorting, counts, avatars, copy-email actions, pagination, and responsive mobile cards.
- **In-App Notifications:** New account registration dispatches an idempotent **welcome notification** directly without depending on an external queue worker. Real-time updates stream via SSE with zero-cursor short-poll fallback.
- **User Preferences:** Supports per-channel preferences, mandatory transactional locks, quiet hours for non-urgent push notifications, and mobile device token registration.

---

## 8. Observability, Circuit Breakers & Disaster Recovery

- **Live Health Check (`GET /api/v1/health`):** Dynamically verifies database connectivity, storage writability, and runtime readiness.
- **Circuit Breakers:** External integrations (including Paystack) are wrapped with circuit-breaker state transitions (`closed → open → half-open → closed`) with admin reset and diagnostic self-tests.
- **Failed Jobs Dead-Letter Vault:** Admins can list, retry, and dismiss failed queue jobs from the dashboard API.
- **Route Audit:** `php artisan routes:audit` validates every registered route against the public whitelist and security gate rules.
- **Database Backups & Restore:**
  ```powershell
  # Create consistent snapshot
  C:\xampp\php\php.exe artisan db:backup

  # Restore latest snapshot and verify integrity
  C:\xampp\php\php.exe artisan db:restore
  ```
  Temporary/journal files are automatically excluded from backup listings.

---

## 9. Production Deployment & Operations (Railway)

| Service | Container | Live URL |
| --- | --- | --- |
| `candycutz-api` | `barbing-saloon-api/Dockerfile` (FrankenPHP, OPcache, event cache) | `https://candycutz-api-production.up.railway.app` |
| `candycutz-web` | `barbing-saloon-web/Dockerfile` (Nginx serving `dist/`) | `https://candycutz-web-production.up.railway.app` |

### Release Checklist

1. Backend verification: `C:\xampp\php\php.exe artisan test` (must exit `0`).
2. Frontend verification: `npx vitest run`, `npm run lint`, and `npm run build` (must all exit `0`).
3. Regenerate OpenAPI contract when routes/schemas change: `C:\xampp\php\php.exe artisan openapi:generate` (sync `barbing-saloon-api/docs/*` to `docs/*`).
4. Push clean commit to `origin/main`.
5. Deploy `candycutz-api` and `candycutz-web` via Railway CLI (`railway up`).
6. Confirm both deployments report `SUCCESS` and verify:
   - `GET https://candycutz-api-production.up.railway.app/api/v1/health` → `200`
   - `GET https://candycutz-web-production.up.railway.app/` → `200`
