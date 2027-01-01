# CandyCutz — Release & Phase Changelog

Chronological record of major platform milestones and operational hardening releases.

---

## [Phase 10] - Infrastructure Observability, Barber Portal Redesign & Documentation Consolidation
* **Date:** December 2026
* **Scope:** Super Admin Railway Monitor, Barber Portal UX & DB-backed analytics/reports, mobile notification positioning, zero-loss migration readiness, and documentation suite overhaul.
* **Key Deliverables:**
  * **Super Admin Railway Monitor (`/superadmin/railway`):** Live service status across `MySQL`, `candycutz-api`, and `candycutz-web`, Railway Shipments & Release Counter (`shipping_stats` across cursor-paginated history with Today / 7d / 30d / delivery rate, 14-day cadence chart, and per-service ship badges), GraphQL time-series metrics (`1h`, `6h`, `24h`, `7d`), spend vs. monthly budget, persistent volume telemetry, parallel public probes, smart deployment log viewer, and `step.up`-protected restart/redeploy/token controls.
  * **Barber Portal Suite Redesign:** Facebook-style cover + bottom-right portrait header with join-date badge and persistent light/dark mode toggle, floating bottom-center dirty-state Save bar, surface-tinted appointment & schedule cards with morning/evening shift indicators, live DB-backed analytics & reports, and enhanced Express Walk-In flow.
  * **Responsive Notification Bell & Center:** Teleported `NotificationBell.vue` positioning (centered cleanly on mobile screens, anchored right on tablet/desktop), middle `Mark all read` control between filters and `Clear all`.
  * **Environment & Documentation Overhaul + Secure Vault:** Standardized all `.env*.example` blueprints, archived 18 legacy one-off reports, regenerated the `462`-route OpenAPI contract, removed public `public/openapi.json` exposure, and built the Super Admin-only **System Documentation Vault** (`/superadmin/docs`, `/api/v1/superadmin/docs*`, bundled via `php artisan docs:sync` with `no-store` / `noindex` headers and DOMPurify sanitization).
  * **High-Concurrency Hardening, Upload Activity Routing, 15-Component Operations Telemetry & Real Incident Remediation:** Eliminated duplicate `EnsureUserActive` user reloads on Sanctum tokens, added cache-lock serialization for SHA-256 `AuditLogger` chains, condensed Super Admin dashboard user counts into a single SQL aggregate, paused hidden-tab polling on Customer Dashboard, routed picture uploads & WebP optimizations to Activity Logs instead of user notifications while alerting Super Admins of uploads (`superadmin_media_upload`), expanded `/superadmin/operations` to monitor all `15` weighted components with expandable performance & effectiveness panels, added `RateLimitForensicsService` for HTTP `429` WHO/WHAT/WHY spike diagnostics + throttled Super Admin alerts, captured previously suppressed `4xx` exceptions, fixed drawer stack-trace/user/URL forensics rendering, and added contextual `IncidentRemediationService` (`POST /api/v1/admin/system/errors/{id}/remediate`) so repairs verify live health before marking incidents resolved.

---

## [Phase 9] - 7-Layer Security Hardening, Encrypted Storage & Audit Chain
* **Date:** December 2026
* **Scope:** Cryptographic field protection, privilege step-up, ingress filtering, and tamper-evident logging.
* **Key Deliverables:**
  * **AES-256-GCM + Blind Indexes:** Encrypted PII and bank payout attributes across core models paired with `security:encrypt-existing-records`.
  * **2FA Login & Step-Up Middleware (`step.up`):** Temporary `X-Step-Up-Token` verification for refunds, user governance, and infrastructure controls; 5-attempt admin login lockout (`15` min).
  * **Ingress & Media Hardening:** `BlockMaliciousIngress`, `SanitizeInputStrings`, EXIF-stripped WebP conversion, private signed receipt streaming, and `audit_logs` SHA-256 chain (`audit:rechain`).

---

## [Phase 8] - Express Walk-In Operations, Issue-Gated Refunds & Production Readiness
* **Date:** December 2026
* **Scope:** Daily-counter walk-in ticketing, customer-borne gateway fee accounting, issue-gated refunds, Brevo primary mail, and Keffi operations polish.
* **Key Deliverables:**
  * **Express Walk-In Flow:** Daily-resetting `CUS/WALK-IN/YYYY-MM-DD/HH:MM` checkout supporting optional anonymous guests and nullable `customer_id` payments.
  * **Payments & Refunds Command Center:** Customer-borne Paystack processing fees, live sync, bank-transfer SLAs, and issue-gated refund actions restricted to `no_show` / issue rows.
  * **Brevo API Email & Bulk Service Import:** Brevo HTTP API primary mailer, client-side `pdfjs-dist` + CSV service catalog import templates, and Google Maps exact shop coordinate locking.

---

## [Phase 7] - System Stabilization & Production Verification
* **Date:** October 2026
* **Scope:** Unified error handling, circuit breakers, dead-letter failed job vault, and live telemetry.
* **Key Deliverables:**
  * **Subsystem Observability:** Circuit-breaker state transitions (`closed -> open -> half-open -> closed`), admin resets, diagnostic self-tests, and failed-job retry/dismiss console.
  * **Production Readiness:** FrankenPHP concurrency scaling (`FRANKENPHP_NUM_THREADS=16`, `FRANKENPHP_MAX_THREADS=32`) and full release gates across Pest and Vitest.

---

## [Phase 6] - Admin Command Center & Governance
* **Date:** October 2026
* **Scope:** Unified operations dashboard, service catalogue management, CMS moderation, and Super Admin governance.
* **Key Deliverables:**
  * **Multi-Portal RBAC:** Isolated `admin` and `superadmin` navigation and controller guards.
  * **CMS Controls:** Hero banners, page height customization, testimonials moderation (`is_approved`, `is_featured`), gallery lookbook, and blog publishing.

---

## [Phase 5] - Barber Portal & Scheduling Operations
* **Date:** October 2026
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
  * **Notification Settings:** Configurable user delivery preferences and quiet hours.

---

## [Phase 3] - Payment Orchestration & Manual Transfers
* **Date:** September 2026
* **Scope:** Paystack gateway integration, manual bank transfers, receipt verification state machine, and audit trails.
* **Key Deliverables:**
  * **Paystack Webhook Processing:** Cryptographic HMAC-SHA512 verification with idempotent appointment confirmation.
  * **Manual Bank Transfers:** Multi-state receipt verification workflow (`awaiting_transfer -> under_review -> completed / rejected`).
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
  * **Architecture Charter:** Authoritative [`ARCHITECTURE.md`](../ARCHITECTURE.md) establishing single-backend, single-database, single-mobile principles.
  * **Consolidation:** Deprecated and archived duplicate projects.
  * **Test Baseline:** Established characterisation tests across all core domain boundaries.
