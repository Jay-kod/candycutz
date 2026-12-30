# CandyCutz — Security & Compliance Manual

**Authoritative Policy:** [`ARCHITECTURE.md` §5](../ARCHITECTURE.md)  
**Last Verified:** December 30, 2026

CandyCutz implements a defense-in-depth security model across transport, ingress filtering, authentication, privilege escalation, storage encryption, media sanitization, and immutable audit logging.

---

## 1. Seven-Layer Security Architecture

| Layer | Mechanism | Enforcement Point |
| --- | --- | --- |
| **1. Ingress & Payload Shield** | Suspicious payload/path blocking + recursive string sanitization + strict transport headers (HSTS, CSP, `X-Frame-Options: DENY`, `nosniff`) | `BlockMaliciousIngress`, `SanitizeInputStrings`, `ForceHttps`, `SecurityHeaders` (`bootstrap/app.php` & `nginx.conf`) |
| **2. Authentication & Session Isolation** | Laravel Sanctum tokens + stateful SPA cookies; selective logout preserves other active devices; Admin/Super Admin tokens expire after `12h` (`SECURITY_ADMIN_TOKEN_HOURS`) | `AuthApiController`, `config/sanctum.php` |
| **3. Account Lockout & Login 2FA** | `5` consecutive failed admin logins trigger a `15`-minute lockout (`SECURITY_ADMIN_LOCKOUT_ATTEMPTS` / `MINUTES`); 2FA code challenge completes via `/api/v1/auth/verify-2fa` | `AuthApiController`, `AdminSecurityApiController` |
| **4. 2FA Step-Up Privilege Elevation** | High-risk mutations (refund payouts, Railway restarts/redeploys, monitor settings, privileged user actions) require a short-lived `X-Step-Up-Token` (`15` min TTL) verified via password or email OTP | `RequireStepUpAuth` (`step.up` middleware), `/api/v1/auth/step-up/*` |
| **5. Field-Level Encryption & Blind Indexes** | AES-256-GCM encryption on PII and bank payout columns paired with deterministic HMAC-SHA256 blind indexes (`email_hash`, `phone_hash`, `username_hash`) | Eloquent encrypted casts + `security:encrypt-existing-records` |
| **6. Private Media & Receipt Isolation** | Uploaded avatars/gallery photos stripped of EXIF and re-encoded to WebP; payment receipts stored privately outside `public/` and accessed only via short-lived signed URLs | `SecureImageUpload`, `privatize:user-media`, signed controller streams |
| **7. Tamper-Evident Audit Chain** | Every privileged mutation writes an append-only row linked by `prev_hash` -> `entry_hash` (`SHA-256`), verified by `AuditLogger::verifyChain()` | `CheckRole`, `AuditLogger`, `audit:rechain` |

---

## 2. Role & Endpoint Authorization (`check.role`)

- Every authenticated endpoint specifies explicit role bounds (`customer`, `barber`, `admin`, `super_admin`).
- Technical documentation and the OpenAPI `3.0.3` contract are served exclusively inside the Super Admin portal (`/superadmin/docs`, backed by private `resources/docs/` and `/api/v1/superadmin/docs*` with `Cache-Control: private, no-store, max-age=0` and `X-Robots-Tag: noindex, nofollow`). Unauthenticated `public/openapi.json` serving is disabled so internal endpoints and security controls are never leaked publicly.
- Unauthorized role requests fail closed before controller execution with HTTP `403` JSON (`{ "success": false, "message": "Forbidden", "code": 403 }`).
- Non-`GET`/non-`HEAD` requests executed by `super_admin` automatically emit high-detail audit trail records.
- `php artisan routes:audit` (`AuditRoutesCommand`) verifies every registered route against the public whitelist and security gate rules.

---

## 3. Payment & Webhook Cryptography

- **Paystack Webhooks (`POST /api/v1/webhooks/paystack`):** Validated via constant-time HMAC-SHA512 signature comparison (`hash_equals()`) against `PAYSTACK_SECRET_KEY`.
- **Double-Processing Prevention:** Webhook `event_id` and `Idempotency-Key` headers prevent duplicate appointment confirmations or double wallet/payment credits.
- **No Trust in Client Prices or Status:** Booking prices, fees, and service totals are computed strictly server-side from database catalog records (`SalonCalculationEngine`).
- **Issue-Gated Refunds:** Direct admin refunds are restricted strictly to `no_show` or recorded-issue appointments and require active `step.up` verification.

---

## 4. Database Backups & `APP_KEY` Stewardship

- `APP_KEY` encrypts every AES-256-GCM database field as well as customer payout details. Rotating `APP_KEY` without first migrating encrypted columns renders stored PII and payout metadata unreadable.
- Follow [`DEPLOYMENT-AND-MIGRATION.md`](./DEPLOYMENT-AND-MIGRATION.md) when transferring hosts to preserve `APP_KEY` alongside atomic database dumps and `/app/storage/app` volume archives.
- Use `php artisan db:backup` and `php artisan db:restore` for verified snapshots; transient SQLite/journal files are automatically excluded from backup listings.
