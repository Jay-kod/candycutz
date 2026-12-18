# CandyCutz Security Policy & Architecture

**Last verified:** 2026-12-18  
**Authoritative Architecture:** [`../ARCHITECTURE.md`](../ARCHITECTURE.md)

This document defines the security controls, threat mitigations, authentication isolation rules, field-level encryption standards, and operational safeguards enforced across the CandyCutz platform.

---

## 1. Threat Model & Security Controls

| Threat Category | Primary Risk | Mitigation Control |
| --- | --- | --- |
| **Broken Authentication** | Credential stuffing, token leakage | Laravel Sanctum personal access tokens with role-scoped expirations; rate-limited auth routes (`throttle:auth-sensitive`); admin failed-attempt lockout; optional login 2FA email OTP. |
| **Cross-Portal Sign-In** | Role confusion or unauthorized portal access | Strict 1-to-1 portal enforcement across password, 2FA, demo, and social login returning `403 AUTH_PORTAL_FORBIDDEN` (`"You do not have access to log in here."`) with zero token/OTP issuance and `auth.portal_mismatch` audit logging. |
| **Role Enumeration** | Inferring account privileges via error responses | `AuthenticateUser` validates credentials **before** checking `portal`; wrong passwords always return `401 AUTH_INVALID_CREDENTIALS`. |
| **Broken Access Control** | Privilege escalation across user tiers | Middleware (`check.role:*`, `EnsureUserActive`) + resource policies (`AppointmentPolicy`, `manage-customers` Gate). |
| **Sensitive Data Exposure at Rest** | Database dump leaking PII or bank details | `SafeEncryptedString` / `SafeEncryptedArray` encryption at rest + `BlindIndex` HMAC-SHA256 searchable hashes + `EncryptedFileVault`. |
| **Unauthorized Sensitive Executions** | Hijacked admin session issuing refunds or changing critical settings | Short-lived Step-Up verification (`X-Step-Up-Token`) via 6-digit email OTP (or password fallback where enabled). |
| **Financial Replay Attacks** | Duplicate payment confirmation | Paystack HMAC-SHA512 signature validation with `hash_equals()`; unique event/reference constraints; idempotent ledger updates. |
| **Injection & XSS** | SQL injection, unsafe rich text | Parameter-bound Eloquent queries; HTMLPurifier on CMS rich text; DOMPurify on frontend rendering; strict CSP headers in Nginx. |
| **Arbitrary File Upload** | Malicious media uploads | MIME/extension validation, max file size caps, WebP re-encoding with EXIF stripping, private-disk storage for transfer receipts served via signed routes. |
| **Audit Tampering** | Unrecorded or altered privileged actions | Append-only `audit_logs` hash chain (`prev_hash` / `entry_hash`) verified via `AuditLogger::verifyChain()`. |

---

## 2. Authentication, Session Isolation & Portal Enforcement

### 2.1 Token Lifecycle & Tab Isolation
- Authentication is issued by **Laravel Sanctum** using `Authorization: Bearer <token>`.
- Token lifetimes are role-scoped (30 days customer, shorter lifetimes for administrative tokens).
- Web sessions are tab-isolated via `src/core/auth/tabSession.js`.
- **Selective Revocation:** `POST /api/v1/auth/logout` deletes only the current access token. Users can revoke other devices via `POST /api/v1/auth/sessions/revoke-others` or `DELETE /api/v1/auth/sessions/{id}`.

### 2.2 Strict 1-to-1 Portal Isolation
Each web login portal sends an explicit `portal` field (`customer`, `barber`, `admin`, `super_admin`):
- `/customer/login` (alias `/login`) and `/customer/register` accept **only** `customer`.
- `/barber/login` accepts **only** `barber`.
- `/admin/login` accepts **only** `admin`.
- `/superadmin/login` accepts **only** `super_admin`.
- Mismatches return `403 AUTH_PORTAL_FORBIDDEN`, issue zero tokens/2FA challenges, record `auth.portal_mismatch`, show an error toast, and redirect to `/`.
- On Google social login, non-`customer` portals refuse to auto-register unknown accounts, and existing accounts with a mismatched role are rejected before modifying `auth_provider` or `provider_id`.

### 2.3 Password Security
- Passwords are hashed via Bcrypt/Argon2id and never serialized (`$hidden = ['password', 'remember_token', 'provider_id']` on `User`).

---

## 3. Admin Hardening: Lockout, 2FA & Step-Up Verification

1. **Failed-Attempt Lockout:** Repeated failed password attempts on `admin` / `super_admin` accounts trigger a temporary lockout (`admin_login_lockout:{user_id}`) and emit an `auth.admin_lockout` audit record.
2. **Login 2FA (`POST /api/v1/auth/verify-2fa`):** When enabled (`users.two_factor_enabled` or `admin_login_2fa_enabled` setting), valid admin password sign-ins receive a short-lived challenge token requiring a 6-digit email OTP before any Sanctum token is minted.
3. **Step-Up Verification (`X-Step-Up-Token`):** High-impact admin actions (including finalizing refunds and payouts) require Step-Up confirmation via `POST /api/v1/auth/step-up/request-otp` and `POST /api/v1/auth/step-up/verify`.

---

## 4. Encryption at Rest & Blind Indexing

Encryption helpers live under `barbing-saloon-api/app/Support/Crypto/`:
- `SafeEncryptedString` / `SafeEncryptedArray`: Encrypts sensitive fields at rest using Laravel's `APP_KEY`-derived encryption while gracefully handling legacy plaintext prior to backfill.
- `BlindIndex`: Computes keyed HMAC-SHA256 hashes for exact lookups and uniqueness on encrypted columns (`users.phone_bidx`, `users.provider_id_bidx`).
- `EncryptedFileVault`: Protects private uploaded documents at rest.

Protected columns:
- `users`: `phone`, `real_name`, `provider_id`
- `barbers`: `account_name`, `account_number`
- `addresses`: `landmark`
- `refund_requests`: `payout_account_number`, `payout_account_name`

Existing plaintext rows can be encrypted idempotently with:
```powershell
C:\xampp\php\php.exe artisan security:encrypt-existing-records
```

---

## 5. Role-Based Access Control (RBAC)

CandyCutz defines four roles:
1. **`customer`** — Bookings, profile, addresses, receipts, reviews, refund requests.
2. **`barber`** — Assigned chair bookings, walk-ins, schedule/blocked periods, payment receipt verification, refund recommendations, own blog posts/gallery.
3. **`admin`** — Salon operations, CMS, services, testimonials moderation, customer/barber management, unified payments/refunds execution (with Step-Up), health diagnostics.
4. **`super_admin`** — Platform governance, user/role management, audit log inspection, global security and settings control (audited; never silently bypassed).

See [ROLE-PERMISSIONS.md](ROLE-PERMISSIONS.md) for the complete capability matrix.

---

## 6. Payment Gateway & Webhook Security

- **Paystack (Primary):** Webhooks verify `x-paystack-signature` using HMAC-SHA512 and `hash_equals()` against the raw request body. Duplicate events are ignored idempotently.
- **Stripe (Optional):** Signature verification retained inside the gateway abstraction.
- **Manual Bank Transfer Receipts:** Stored on private disk and accessed only through authorized, signed routes.
- **Issue-Gated Refunds:** Direct refund actions in the Payments Monitor are disabled/hidden for clean completed sessions and restricted to `no_show` or issue rows, finalized only by admins behind 2FA Step-Up verification.

---

## 7. Network, Headers & Secrets Hygiene

- **CORS (`config/cors.php`):** Explicit origin allow-list via `CORS_ALLOWED_ORIGINS` (no wildcards in production).
- **CSP & Security Headers (`barbing-saloon-web/nginx.conf`):** Enforces security headers, blob-worker allowance for browser PDF parsing, and proper `application/javascript` MIME type for `.mjs` worker modules.
- **Zero Raw Secrets:** All credentials (DB, Redis, Paystack, Brevo/SMTP, Google OAuth, optional Stripe) are loaded exclusively from environment variables.
