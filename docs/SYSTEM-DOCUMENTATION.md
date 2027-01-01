# CandyCutz Platform — Complete Technical System Documentation

**Last Verified:** December 30, 2026  
**Authoritative Architecture:** [`ARCHITECTURE.md`](../ARCHITECTURE.md)  
**Design System Contract:** [`DESIGN-SYSTEM.md`](./DESIGN-SYSTEM.md)  
**Environment & Deployment Guides:** [`ENVIRONMENTS.md`](./ENVIRONMENTS.md) · [`DEPLOYMENT-AND-MIGRATION.md`](./DEPLOYMENT-AND-MIGRATION.md)

---

## 1. Platform Overview & Single-Backend Topology

CandyCutz serves all client experiences from one unified backend, database, and mobile codebase:

1. **Public Storefront & Multi-Role Web / Mobile PWA (`barbing-saloon-web/`):** Vue `3`, Pinia, Vue Router, Vite, Tailwind CSS (`646` `.vue` single-file components across the mobile-responsive public storefront and 4 isolated portals).
2. **Backend REST API (`barbing-saloon-api/`):** PHP `8.5`, Laravel `12`, Laravel Sanctum, FrankenPHP worker pool (`462` registered routes under `/api/v1/*`, `70` migrations, `48` Eloquent models, `43` HTTP controllers, organized across `11` domain directories under `app/Domain/`).
3. **Workspace Scripts & Contracts (`scripts/`, `package.json`, `docs/`):** Node/Playwright dev & responsive runners plus OpenAPI `3.0` API contracts shared by web and external mobile clients.
4. **Live Production Infrastructure (Railway):**
   - Web SPA: `https://candycutz-web-production-13818471.up.railway.app`
   - Backend API: `https://candycutz-api-production-564857d3.up.railway.app`
   - MySQL `9` primary database (`59` active tables) + persistent storage volume at `/app/storage/app`

### API Modular Architecture (`app/Domain/`)
Business logic lives inside `app/Domain/*` rather than fat controllers:
`Admin`, `Booking`, `Catalogue`, `Content`, `Gate`, `Identity`, `Media`, `Notification`, `Payment`, `Shared`, `System`.

Route definitions are split into seven versioned files under `barbing-saloon-api/routes/api/v1/`:
`auth.php`, `catalogue.php`, `booking.php`, `payments.php`, `account.php`, `admin.php`, `consent.php`.

---

## 2. Authentication, Portal Isolation & Session Security

### 2.1 Dual-Transport Sanctum Authentication
- **Web Clients:** HttpOnly session/cookie support paired with CSRF protection and configurable `SANCTUM_STATEFUL_DOMAINS` + `CORS_ALLOWED_ORIGINS`.
- **Mobile & API Clients:** Personal access tokens via `Authorization: Bearer <token>`, selective single-session logout (`DELETE` current token only without wiping other devices), and `logout-all` when needed.
- **Role-Differentiated Token TTL:** Customers and barbers use `SANCTUM_EXPIRATION_MINUTES` (`10080` min = 7 days), while Admin and Super Admin tokens follow the tighter `SECURITY_ADMIN_TOKEN_HOURS` (`12` hours).

### 2.2 Portal & Role Isolation (`check.role`)
`App\Http\Middleware\CheckRole` enforces role authorization at route boundaries:
- Rejects unauthorized roles with HTTP `403` JSON (`{ "success": false, "message": "Forbidden", "code": 403 }`).
- Automatically logs all non-`GET`/non-`HEAD` mutations executed by `super_admin` into the immutable audit chain.

### 2.3 Password Reset & Email Verification Redirects
- Password reset links dispatch to `${FRONTEND_URL}/reset-password?token=...&email=...` using the Brevo primary mailer. Ensuring `FRONTEND_URL` matches the live web deployment guarantees users never land on stale hosts.
- Google OAuth supports ID-token verification (`GOOGLE_CLIENT_IDS` across Web, Android, and iOS) and server-side OAuth callbacks (`GOOGLE_REDIRECT_URI`).

---

## 3. Seven-Layer Security & Encryption Architecture

Detailed security controls are documented in [`SECURITY.md`](./SECURITY.md); core runtime protections include:

1. **AES-256-GCM Encrypted Fields + Blind Indexes:** Transparent cast encryption across PII (`User`, `Booking`, `Appointment`, `CustomerReview`) and payout bank fields (`Payment`) with deterministic HMAC-SHA256 blind indexes (`email_hash`, `phone_hash`, `username_hash`) for exact lookups without exposing plaintext in SQL.
2. **Request Hardening Middleware Stack (`bootstrap/app.php`):** `BlockMaliciousIngress` (prepended globally), `RequestContextMiddleware`, `ClientGateMiddleware`, `SanitizeInputStrings`, `ForceHttps`, `SecurityHeaders` (HSTS, CSP, `X-Frame-Options: DENY`, `nosniff`), `CheckAppVersion`, `EnsureUserActive`, `EnsureConsentAccepted`, and `IdempotencyMiddleware`.
3. **Admin Lockout & Login 2FA:** `5` consecutive failed admin logins trigger a `15`-minute lockout (`SECURITY_ADMIN_LOCKOUT_ATTEMPTS` / `SECURITY_ADMIN_LOCKOUT_MINUTES`); login 2FA completes via `/api/v1/auth/verify-2fa`.
4. **Privilege Step-Up (`step.up`):** High-risk Admin / Super Admin actions (refund payouts, Railway container restart/redeploy, Railway monitor credential changes, user privilege changes) require an active `X-Step-Up-Token` issued via password or email OTP (`/api/v1/auth/step-up/request-otp`, `/api/v1/auth/step-up/verify`).
5. **Private Media & Signed Receipt Streams:** Bank transfer receipts and identity artifacts reside outside `public/` and stream exclusively through signed temporary URLs with RBAC verification.
6. **EXIF-Stripped WebP Upload Pipeline:** Uploads undergo strict MIME sniffing, image re-encoding to WebP, EXIF stripping, and thumbnail generation.
7. **Tamper-Evident Audit Chain:** Every sensitive mutation writes `prev_hash` + `entry_hash` (`SHA-256`) verified by `AuditLogger::verifyChain()` and repairable after authorized DB maintenance via `php artisan audit:rechain`.

---

## 4. Booking Engine, Shop Schedule & Keffi Zones

### 4.1 Server-Side Slot Computation & Pessimistic Locking
- Slot availability combines shop operating hours, public holidays, individual barber shifts, blocked intervals, service durations + cleanup buffers, and travel offsets.
- `BookingService` wraps slot reservations inside `DB::transaction` with `lockForUpdate()` to eliminate double-booking races under concurrent demand.
- Unpaid booking holds expire cleanly via `php artisan bookings:release-unpaid`, logging sweeper telemetry.

### 4.2 Keffi Home-Service Zones
Seeded via `KeffiOperationsSeeder` with `SHOP_TIMEZONE=Africa/Lagos`:
1. **Keffi Central Zone** (BCG, Angwan Kare, Main Market, Total Filling Station corridor)
2. **University Axis Zone** (NSUK Main Campus, High Court, Pyanku, GRA)
3. **Outskirts Zone** (Akwanga Road Axis, Gidan Zakara, Keffi Bypass corridor)

### 4.3 Appointment Lifecycle State Machine

```text
draft -> pending -> confirmed -> checked_in -> in_progress -> completed
                                            \-> cancelled
                                            \-> no_show
```

- Automated no-show sweeps (`bookings:auto-mark-no-shows`) and reminders (`bookings:send-reminders`) run via Laravel Scheduler.

---

## 5. Barber Portal Suite & Express Daily-Counter Walk-In Desk

All barber portal views are responsive across `390x844` mobile and `1440x900` desktop viewports with consistent light and dark modes:

- **Barber Dashboard (`/barber/dashboard`):** Live chair status switcher (`Available` / `Break / Leave`), real-time queue KPIs, today's appointments feed, and one-tap walk-in shortcut.
- **Redesigned Appointments & Schedule Views (`/barber/appointments`, `/barber/schedule`):** Full-surface tinted semantic cards (removing side-border stripes), daily shift active/closed toggles, morning/evening period icons, filter chips, and inline completion / no-show actions.
- **Barber Profile (`/barber/profile`):** Full-bleed cover image with dark bottom gradient + bottom-right portrait avatar, join date badge, interactive signature style pills + custom specialties, floating bottom-center **Save Changes** bar (revealed only on dirty state), and persistent **Light / Dark theme selector** synced cleanly per session without clobbering sibling portals.
- **Database-Backed Analytics & Reports (`/barber/analytics`, `/barber/reports`):** Live database aggregation covering revenue, completion rates, service mix, and exportable barber reports protected by `check.role:barber,admin,super_admin`.
- **Express Daily-Counter Walk-In Desk (`/barber/walk-in`, `/admin/walk-in`, `/superadmin/walk-in`):**
  - Sequence counter (`GET .../appointments/walk-in/next-ticket`) resets daily in `Africa/Lagos`.
  - **Quick Anonymous Mode:** Issues structured ticket `CUS/WALK-IN/YYYY-MM-DD/HH:MM` requiring only service + payment method (`Cash`, `Transfer`, `POS`).
  - **Named Client Mode:** Captures optional client name and phone/email while posting straight to the Unified Payments Ledger (`nullable customer_id`).

---

## 6. Payments, Customer Fee Allocation & Issue-Gated Refunds

### 6.1 Gateways & Fee Allocation
- **Paystack (Primary):** Server-verified transactions, HMAC-SHA512 webhook signature validation (`hash_equals()`), and event-ID idempotency. Gateway fees are borne by the customer so CandyCutz retains 100% of the service principal (`Service Principal`, `Customer Fee`, `Total Paid`, `Refunded`, `Net Salon Revenue`).
- **Manual Bank Transfer:** Multi-stage receipt verification (`awaiting_transfer -> receipt_uploaded -> under_review -> verified | rejected`) with SLA expiration.
- **Stripe (Optional):** Included in gateway abstraction; disabled by default.

### 6.2 Payments & Issue-Gated Refunds Command Center
Located at `/admin/payments` and `/superadmin/payments`:
1. **Live Payments Ledger:** Real-time transaction rows, channel/walk-in badges, barber reassignment, and **Sync with Paystack** manual reconciliation.
2. **Transfer Queue:** Private signed receipt preview with approve/reject workflow and reason tracking.
3. **Issue-Gated Refunds & Payouts:** Direct **Refund** action is intentionally **hidden** on clean completed/active rows and surfaced **only** on `no_show` or recorded-issue appointments, gated by `step.up` 2FA confirmation and encrypted customer payout bank fields when applicable.
4. **Gateway Webhooks:** Delivery audit log and signature verification health.

---

## 7. CMS, Media Pipeline, Maps & Bulk Service Import

- **Hero, Brand Identity & Page Heights CMS:** Edits invalidate server caches (`PublicCacheHeaders` with `stale-while-revalidate`) and propagate across public pages immediately.
- **Testimonials Moderation:** Public and admin preview feeds render only approved, featured reviews, support bulk deletion, and bust client/SW caches on change.
- **Bulk Service Import (`imports/`):** Browser-side parsing of selectable-text PDFs (`pdfjs-dist` with `.mjs` MIME config in `nginx.conf` and `worker-src 'self' blob:` CSP) plus CSV/TXT batch validation.
- **Google Maps Pin Locking:** Contact CMS resolves exact place markers without letting casual camera panning alter saved shop coordinates (`8.84710000`, `7.87360000`).

---

## 8. Notifications, Mobile Bell Positioning & Email Delivery

- **Email Transport:** **Brevo v3 REST API** primary transport (`BREVO_API_KEY`), with SMTP fallback (`MAIL_HOST`) and optional Resend support, monitored in the Admin Email Console.
- **Real-Time In-App Notifications & Upload Activity Routing:** Registration dispatches an idempotent welcome notification synchronously; active clients subscribe via SSE with zero-cursor short-poll fallback. Picture uploads (`media.uploaded`) and background WebP optimizations (`media.optimized`) are recorded cleanly in `audit_logs` and user-scoped `account_activities` (via `MediaUploadActivityRecorder`) rather than uploader notifications, while active Super Admins receive real-time `superadmin_media_upload` alerts naming the exact uploader and role.
- **Responsive Teleported Notification Dropdown:** `NotificationBell.vue` teleports its panel cleanly (`fixed` centered horizontally on small mobile viewports, right-aligned beneath the trigger icon on tablet/desktop) so it never clips off-screen.
- **Notification Center:** Includes **All / Unread**, one-tap **Mark all read**, **Clear all**, per-channel preference locks, quiet hours, and progressive pagination.

---

## 9. Super Admin Operations & Railway Infrastructure Monitor

The Super Admin portal (`/superadmin/*`) governs multi-portal operations, RBAC, audit trails, and live hosting observability:

### 9.1 Railway Infrastructure Monitor (`/superadmin/railway`)
Powered by `RailwayAnalyticsApiController` and `RailwayAnalyticsService` (`/api/v1/superadmin/railway/*` & `/api/v1/super-admin/railway/*` aliases):
- **Overview & Cost Budget (`/overview`):** Live deployment state across `MySQL`, `candycutz-api`, and `candycutz-web`, spend vs. `RAILWAY_MONTHLY_BUDGET_USD`, CPU/Memory/Network/Disk rollups, and persistent volume telemetry.
- **Release & Ship Counter (`shipping_stats`):** Aggregates deployment history via bounded Railway GraphQL cursor pagination (up to `500` deployments across `100`-item pages, cached for `45s` inside `/overview`) into total ship counts, Today / 7d / 30d / Month-to-Date rollups, delivery success rate (`SUCCESS` live + `REMOVED`/`SLEEPING` superseded vs. `FAILED`/`CRASHED`), `14`-day release cadence bars, per-service ship totals (`candycutz-api`, `candycutz-web`, `MySQL`), and recent rollout counts.
- **Time-Series Metrics (`/metrics`):** Interactive usage breakdowns across `1h`, `6h`, `24h`, and `7d` windows, filterable by `service_id`.
- **Parallel Live Service Probes (`/probe`):** Probes public HTTP endpoints concurrently for latency and status verification.
- **Smart Deployment Logs (`/deployments/{id}/logs`):** Fetches build/runtime logs with error highlighting and log-level filtering.
- **Step-Up Infrastructure Actions (`/deployments/{id}/restart`, `/services/{id}/redeploy`, `/settings`):** Rate-limited (`throttle:10,1`) and protected by `step.up` 2FA verification.

### 9.2 Secure Online System Documentation Vault (`/superadmin/docs`)
Powered by `DocumentationCatalogService` (`barbing-saloon-api/resources/docs/`, synchronized via `php artisan docs:sync`) and `DocumentationApiController`:
- **Strict Super Admin Access:** Served exclusively via `/api/v1/superadmin/docs*` (`auth:sanctum`, `check.role:super_admin`) with `Cache-Control: private, no-store, max-age=0` and `X-Robots-Tag: noindex, nofollow`. Public `openapi.json` exposure in `public/` is completely disabled.
- **Allowlisted Catalog & Search:** Exposes the curated 14-document suite and OpenAPI `3.0.3` export with zero arbitrary file reads or path traversal, full-text search with contextual excerpts, intra-doc routing, collapsible Table of Contents, and DOMPurify HTML sanitization.

### 9.3 System Health, Circuit Breakers, Auto-Fix Operations & Incident Triage
- `GET /api/v1/health` & `/api/v1/admin/system/health/detail` check DB connectivity, storage writability, cache health, sweeper heartbeats, and circuit-breaker states (`closed -> open -> half-open -> closed`).
- **Operations Center Batch Auto-Fix & 15-Component Expandable Telemetry (`/superadmin/operations`):** `OperationsHealthService` inspects all **15** weighted core subsystems (`100%` total weight across DB, Booking, Payments, Security, Mail/Notifications, Cache, Queue, Errors, API Gate/429 Shield, Cloud Runtime/Railway, Storage/Backups, Media/WebP Pipeline, Catalogue/Barbers, Storefront CMS, and Governance/Feature Flags/Docs Vault) with click-to-expand performance cards showing weighted contribution, diagnostic latency, efficiency verdicts, sub-check breakdowns, impacted pillars, and `how_to_fix` guides. `OperationsRemediationService` supports one-click `auto_fix_all`, `resolve_all_open_errors`, `clear_all_failed_jobs`, and `rechain_audit_logs` under distributed cache locks.
- **Incident Response, Contextual Remediation & Rate-Limit Forensics (`/superadmin/system-errors`, `/admin/system-errors`):** Captures all exceptions (`ValidationException`, `AuthorizationException`, `TokenMismatchException`, `NotFoundHttpException`, `MethodNotAllowedHttpException`, `5xx`, and client errors) plus all HTTP `429` throttle blocks via a zero-DB JSONL spool (`RateLimitForensicsService` inside `RequestContextMiddleware`, drained atomically on incident/health reads and `errors:sync-rate-limits`) with WHO / WHAT / WHY spike diagnostics and throttled Super Admin alerts (`superadmin_rate_limit_spike`). `IncidentRemediationService` (`POST /api/v1/admin/system/errors/{id}/remediate`) executes real contextual fixes (Paystack/Mail breaker resets, payment reconciliation, cache flushes, pending migration verification, rate-limit cooldown clearing, health probes) and refuses false auto-closure on code bugs (`code_fix_required`), alongside paginated inspection, request tracing (`?trace=...`), and failed queue job `Retry All` / `Clear Queue`.

---

## 10. Performance & Load-Hardening Standards

Every release adheres to `AGENTS.md` Rule 11:
- **Zero Duplicate Mount Requests & Intervals:** Shared composables deduplicate dashboard fetches and strictly clean up timers/listeners inside `onUnmounted()`. Background tabs pause polling cleanly (`Customer DashboardPage.vue`).
- **High-Concurrency API & Locking:** `EnsureUserActive` skips duplicate `user->refresh()` lookups on Sanctum token requests, `AuditLogger` serializes SHA-256 chain writes via distributed cache locks, `DashboardService` computes role KPIs in one aggregate SQL pass, and FrankenPHP runs `FRANKENPHP_NUM_THREADS=16` / `FRANKENPHP_MAX_THREADS=32`.
- **Zero-Overflow Responsive UI:** Verified across `390x844` mobile and `1440x900` desktop viewports in both light and dark modes (`0px` horizontal overflow).
- **Automated Regression Floor (`2026-12-30`):** `595` Pest tests (`3,993` assertions) + `218` Vitest files (`740` tests) + ESLint + Vite production build must all pass before deployment.
