# CandyCutz Platform Changelog

All notable changes, architectural consolidations, and production hardening milestones across the CandyCutz platform are documented herein.

---

## [Production Hardening, Payments Command Center, Walk-In & Portal Isolation] - December 2026
* **Scope:** Railway production deployment (`candycutz-api` + `candycutz-web`), strict portal isolation, encryption at rest, unified payments/refunds workflow, express walk-in flow, Brevo email, Google OAuth enrichment, and UI polish.
* **Key Deliverables:**
  * **Strict 1-to-1 Portal-Role Login Isolation (`6b91f7e7`):** Enforced exact role matching on `/customer/login`, `/barber/login`, `/admin/login`, and `/superadmin/login` across password, 2FA, demo, and Google social login. Mismatches return `403 AUTH_PORTAL_FORBIDDEN` (`"You do not have access to log in here."`), issue zero tokens/2FA challenges, log `auth.portal_mismatch`, display an error toast, and redirect to `/`. Verified with `PortalLoginIsolationTest.php` (27 cases) and `PortalLoginIsolation.spec.js`.
  * **Session Outcome Indicators & Issue-Gated Refunds (`545c21ca`):** Separated clean completed/active sessions from `no_show`/issue rows in the Payments Monitor and hid direct refund buttons on successful sessions.
  * **Unified Payments & Refunds Command Center + Express Daily-Counter Walk-In (`f8d7569e`):** Delivered `/admin/payments` & `/superadmin/payments` live Paystack ledger sync, transfer queue, refunds/payouts pipeline, and webhook health view; added daily-resetting Express Walk-In flow supporting quick anonymous (`CUS/WALK-IN/YYYY-MM-DD/HH:MM`) and named clients with nullable payment `customer_id`.
  * **Multi-Layer Encryption, Admin 2FA Step-Up & Refunds Pipeline (`887cd781`):** Added `SafeEncryptedString`, `SafeEncryptedArray`, `BlindIndex`, and `EncryptedFileVault`; encrypted PII/bank columns with `*_bidx` blind indexes; added `security:encrypt-existing-records`; enabled Admin login lockout, optional login 2FA, Step-Up verification (`X-Step-Up-Token`), and hash-chained `audit_logs`; wired customer-paid Paystack fee accounting and admin-finalized refunds.
  * **Testimonials Live-Only Preview & Cache Busting (`f913848c`, `8bbf0477`):** Fixed moderation cache invalidation across API and service worker, added bulk delete, and restricted admin preview to live approved/featured reviews.
  * **Bulk Service Import & Templates (`1d35b7ce`, `ef91fc4f`):** Added PDF table/wrapped-line parsing, CSV/TXT import support, downloadable templates in `imports/`, and proper `.mjs` worker MIME/CSP headers.
  * **Brevo Email & Welcome Notifications:** Implemented Brevo API email transport with SMTP fallback, upgraded Admin email delivery table with search/sort/pagination/mobile cards, and fixed immediate in-app welcome notifications for new accounts.
  * **Google OAuth & People API Enrichment (`be88f2d1`, `5569a5bb`):** Hardened Google OAuth token verification and Client ID management; added best-effort import of full name, mobile phone, bio, high-res photo, gender, and primary address.
  * **Performance & UI Polish:** Scaled FrankenPHP + OPcache + `PublicCacheHeaders` (`stale-while-revalidate`) + idle background prefetching; fixed exact Google Maps embed place pins; added `@`-prefixed username default and redesigned Customer Profile with collapsible Email/Privacy cards and inclusive gender; placed theme toggles on Barber profile and Admin header; rolled out global styled dropdowns and centered mobile floating alert/confirm cards for light and dark modes.
  * **Documentation & OpenAPI Refresh:** Regenerated `openapi.json` and `API.md` across **429 `/api/v1/*` routes**, added `docs/SYSTEM-DOCUMENTATION.md`, overhauled `README.md`, and committed bulk import templates under `imports/`.
  * **Verified Baseline:** `548` backend Pest tests (`3,561` assertions), `201` frontend Vitest files (`674` tests), `0` lint/responsiveness errors across `613` files.

---

## [Our Shop CMS] - November 2026
* **Scope:** Shop facilities CMS, public “Our Shop” page, service tool associations, and web CMS integration.
* **Key Deliverables:**
  * Added facility and facility-service database structures with active-status and sort ordering.
  * Added public and admin `/api/v1/facilities` routes with role policies, resources, validation, caching, and secure WebP uploads.
  * Added admin management for facility create/edit/toggle/reorder/delete and service links.
  * Added the public `/our-shop` facility gallery and service “Tools used” API data.
  * Mobile integration remains blocked because no standalone Expo project exists in this checkout.

## [Phase 9] - Production Readiness, Disaster Recovery & Governance
* **Date:** September 2026
* **Scope:** Disaster recovery, health checks, CI hardening, and authoritative documentation.
* **Key Deliverables:**
  * **Dynamic Health Check:** Connected `GET /api/v1/health` dynamically verifying live database queries and storage disk write availability with versioned JSON envelopes (`status: "healthy"`).
  * **Disaster Recovery Runbook & Commands:** Built `php artisan db:backup` and `php artisan db:restore` commands supporting transactional SQLite and MySQL backups with post-restore data integrity validation.
  * **Disaster Recovery Automated Drill:** Implemented automated test `tests/Feature/DatabaseBackupRestoreTest.php` proving canary state recovery after database mutation.
  * **Hardened CI Workflow:** Updated `.github/workflows/ci.yml` removing all `continue-on-error: true` flags, enabling strict branch coverage (`remediation/**`), adding web unit tests, production build verification, and mobile test suites.
  * **Authoritative Documentation Suite:** Created `docs/DATABASE.md`, `docs/SECURITY.md`, `docs/DEVELOPMENT.md`, and `docs/CHANGELOG.md`.

---

## [Phase 8] - Mobile Architecture, Contract Enforcement & Push Notifications
* **Date:** September 2026
* **Scope:** React Native / Expo mobile application, OpenAPI 3.0 specification, contract testing, and device token management.
* **Key Deliverables:**
  * **OpenAPI 3.0 Specification:** Generated comprehensive `docs/openapi.json` and `public/openapi.json` encompassing 113 routes across the platform.
  * **Full API Documentation:** Published exhaustive `docs/API.md` documenting request/response payloads, authentication, and error codes.
  * **Device Token Management:** Built `POST` and `DELETE /api/v1/notifications/device-token` endpoints backed by 11 unit/feature tests.
  * **Mobile Client Type Generation:** Synchronized `src/api/types.ts` with the OpenAPI spec, eliminating ad-hoc types and achieving 0 TypeScript errors.
  * **Automated Mobile Verification:** Authored `__tests__/contract.test.js` validating schema adherence, client exports, and notification services (5/5 tests passing).

---

## [Phase 7] - Web Frontend Architecture & Unified Design System
* **Date:** September 2026
* **Scope:** Vue 3 + Vite web application refactoring, component modularity, and automated E2E tests.
* **Key Deliverables:**
  * **Unified Design System:** Implemented atomic Base components (`BaseButton`, `BaseInput`, `BaseModal`, `BaseBadge`, `BaseCard`, `BaseAlert`) in `src/core/components`.
  * **Vue Router & RBAC Navigation Guards:** Structured routing with dynamic title tags, meta descriptions, and role-based redirects (`customer`, `barber`, `admin`).
  * **State Management:** Standardized Pinia stores for authentication, appointments, and notification management.
  * **Automated Testing Suite:** Implemented Vitest component unit tests and Playwright end-to-end user flows for service booking and payment checkout.
  * **Lint & Type Hygiene:** Clean `npm run lint` and `vue-tsc --noEmit` across all pages.

---

## [Phase 6] - Admin Governance, CMS Control Plane & Static Analysis
* **Date:** September 2026
* **Scope:** Salon governance, financial reporting, CMS management, and Larastan Level 6 certification.
* **Key Deliverables:**
  * **Administrative Control Plane:** Added endpoints for salon working hours, service catalog CRUD, user management, and revenue analytics.
  * **CMS Endpoints:** Structured gallery management, blog publishing, and customer testimonial moderation.
  * **Strict Static Analysis:** Eliminated all PHPStan warnings across 210 backend classes, achieving 0 errors at Level 6.

---

## [Phase 5] - Barber Workspace & Chair Management
* **Date:** September 2026
* **Scope:** Barber scheduling, chair status, and appointment management.
* **Key Deliverables:**
  * **Chair Status Engine:** Real-time chair state transitions (`available`, `busy`, `on_break`, `offline`).
  * **Barber Operating Schedules:** Day-of-week working hours and blocked period calendar management.
  * **Barber Appointment Operations:** Assigned appointment status transitions and walk-in customer booking.

---

## [Phase 4] - Customer Lifecycle & Notifications
* **Date:** September 2026
* **Scope:** Customer profiles, booking history, reviews, and notification preferences.
* **Key Deliverables:**
  * **Customer History & Reviews:** Rating and review submission for completed bookings.
  * **In-App Notification Center:** Endpoints for retrieving, marking as read, and deleting notifications.
  * **Notification Settings:** Configurable user delivery preferences.

---

## [Phase 3] - Payment Orchestration & Manual Transfers
* **Date:** September 2026
* **Scope:** Paystack gateway integration, manual bank transfers, receipt verification state machine, and audit trails.
* **Key Deliverables:**
  * **Paystack Webhook Processing:** Cryptographic HMAC-SHA512 verification with idempotent appointment confirmation.
  * **Manual Bank Transfers:** Multi-state receipt verification workflow (`awaiting_transfer` -> `under_review` -> `completed` / `rejected`).
  * **Payment Audit Logging:** Immutable record of receipt verification, rejection reasons, and reviewer tracking.

---

## [Phase 2] - Booking Engine & Concurrency Locking
* **Date:** September 2026
* **Scope:** Appointment scheduling, availability algorithm, and race condition prevention.
* **Key Deliverables:**
  * **Pessimistic Row Locking:** Implemented `lockForUpdate()` in `BookingService` to eliminate double-booking hazards.
  * **Dynamic Slot Computation:** Algorithm factoring in barber operating hours, blocked intervals, existing bookings, and service durations.
  * **Appointment State Machine:** Enforced legal appointment status transitions.

---

## [Phase 1] - Authentication & RBAC Hardening
* **Date:** September 2026
* **Scope:** Personal access token lifecycle, secure password hashing, and role policies.
* **Key Deliverables:**
  * **Sanctum Authentication:** Selective token revocation on logout (`delete()` on active token rather than wiping all user sessions).
  * **RBAC Infrastructure:** Middleware and policies securing customer, barber, and admin resources.

---

## [Phase 0] - Ground Truth Audit & Architectural Remediation
* **Date:** September 2026
* **Scope:** Repository inventory, consolidation to target architecture, and characterisation test baseline.
* **Key Deliverables:**
  * **Architecture Charter:** Authoritative `ARCHITECTURE.md` establishing single-backend, single-database, single-mobile principles.
  * **Consolidation:** Deprecated and archived duplicate projects (`frontend/`, `server/`, duplicate roots).
  * **Test Baseline:** Established characterisation tests across all core domain boundaries.
