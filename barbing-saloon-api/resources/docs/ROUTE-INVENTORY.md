# CandyCutz — Route Inventory Summary

**Mount Base:** `/api/v1/*` (`462` registered routes verified via `artisan route:list --path=api/v1`)  
**Machine-Readable OpenAPI Spec:** [`openapi.json`](./openapi.json) · **Full Generated Reference:** [`API.md`](./API.md)  
**Authority:** [`ARCHITECTURE.md` §2](../ARCHITECTURE.md)

Routes are partitioned across seven versioned files in `barbing-saloon-api/routes/api/v1/`:
`auth.php`, `catalogue.php`, `booking.php`, `payments.php`, `account.php`, `admin.php`, `consent.php`.

---

## 1. Authentication & Security (`auth.php`)

| Method | Endpoint | Handler | Middleware | Notes |
| --- | --- | --- | --- | --- |
| `POST` | `/api/v1/auth/login` | `AuthApiController@login` | `throttle:auth-sensitive` | Issues Sanctum token or stateful SPA cookie |
| `POST` | `/api/v1/auth/verify-2fa` | `AdminSecurityApiController@verifyLogin2fa` | `throttle:auth-sensitive` | Completes login 2FA challenge |
| `POST` | `/api/v1/auth/register` | `AuthApiController@register` | `throttle:auth-sensitive` | Registration + immediate welcome notification |
| `POST` | `/api/v1/auth/forgot-password` | `AuthApiController@forgotPassword` | `throttle:auth-sensitive` | Dispatches reset URL targeting `FRONTEND_URL` |
| `POST` | `/api/v1/auth/reset-password` | `AuthApiController@resetPassword` | `throttle:auth-sensitive` | Consumes password reset token |
| `POST` | `/api/v1/auth/social-login` | `AuthApiController@socialLogin` | — | Google / Apple OAuth token verification |
| `POST` | `/api/v1/auth/step-up/request-otp` | `AdminSecurityApiController@requestStepUpOtp` | `auth:sanctum` | Dispatches email Step-Up OTP |
| `POST` | `/api/v1/auth/step-up/verify` | `AdminSecurityApiController@verifyStepUp` | `auth:sanctum` | Issues short-lived `X-Step-Up-Token` |
| `POST` | `/api/v1/auth/logout` | `AuthApiController@logout` | `auth:sanctum` | Revokes only the active Sanctum token |
| `GET` | `/api/v1/auth/me` | `AuthApiController@me` | `auth:sanctum` | Authenticated user identity, role & theme/preferences |

---

## 2. Public Catalogue, Booking & Webhooks (`catalogue.php`, `booking.php`, `payments.php`, `consent.php`)

| Method | Endpoint | Notes |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Live DB, storage, and service readiness probe |
| `GET` | `/api/v1/services` · `/api/v1/service-categories` · `/api/v1/services/{idOrSlug}` | Cached (`PublicCacheHeaders`) service catalog |
| `GET` | `/api/v1/barbers` · `/api/v1/barbers/{id}` | Public barber profiles, ratings & lookbooks |
| `GET` | `/api/v1/available-slots` · `/api/v1/working-hours` | Authoritative server-side booking availability |
| `GET` | `/api/v1/settings` · `/api/v1/testimonials` · `/api/v1/blog` · `/api/v1/gallery` | Hero CMS, approved reviews, published posts, lookbook |
| `POST` | `/api/v1/webhooks/paystack` | HMAC-SHA512 verified Paystack webhook receiver |
| `GET/POST` | `/api/v1/consent/*` | Cookie & privacy consent recording |

---

## 3. Customer Portal (`account.php`, `booking.php`, `payments.php`)

Guard: `auth:sanctum`, `check.role:customer` (or authorized self-scoped routes)
- `GET /api/v1/customer/dashboard` · `GET /api/v1/customer/analytics` · `GET/POST /api/v1/customer/profile`
- `GET/POST /api/v1/customer/bookings` · `PATCH /api/v1/customer/bookings/{id}/cancel` · `GET /api/v1/customer/my-codes`
- `GET/POST /api/v1/customer/notifications` · SSE / cursor notification feeds & preferences
- Payment checkout initialization, Paystack verification, manual receipt upload, and refund request submission

---

## 4. Barber Portal (`account.php`, `booking.php`)

Guard: `auth:sanctum`, `check.role:barber,admin,super_admin`
- `GET /api/v1/barber/dashboard` · `GET /api/v1/barber/analytics` · `GET /api/v1/barber/reports`
- `GET /api/v1/barber/appointments` · `PATCH /api/v1/barber/appointments/{id}/complete` · `/no-show`
- `GET /api/v1/barber/appointments/walk-in/next-ticket` · `POST /api/v1/barber/appointments/walk-in` (daily counter ticket + immediate ledger integration)
- `GET/PUT /api/v1/barber/schedule` · `PATCH /api/v1/barber/my-status` · `GET/POST /api/v1/barber/profile`

---

## 5. Admin Operations & Finance (`admin.php`)

Guard: `auth:sanctum`, `check.role:admin,super_admin` (+ `step.up` on sensitive mutations)
- `GET /api/v1/admin/dashboard` · `GET /api/v1/admin/analytics` · `GET /api/v1/admin/reports` · `POST /api/v1/admin/reports/log`
- `GET/POST /api/v1/admin/appointments` · `GET/POST /api/v1/admin/appointments/walk-in*` · `PATCH .../approve`
- Full CRUD & moderation across barbers, customers, services, service categories, gallery, testimonials, blog, settings, facilities
- `GET /api/v1/admin/payments` · `POST /api/v1/admin/payments/{id}/verify` · `/reassign-barber` · `/sync-paystack` · issue-gated refunds (`step.up`)
- `GET /api/v1/admin/security/status` · `GET /api/v1/admin/system/health/detail` · `GET /api/v1/admin/system/errors` · `POST /api/v1/admin/system/errors/bulk-update` · `POST /api/v1/admin/system/failed-jobs/retry-all` · `DELETE /api/v1/admin/system/failed-jobs` · circuit breaker resets
- `GET /api/v1/admin/notifications/analytics` · email console test/broadcast endpoints

---

## 6. Super Admin Governance & Railway Monitor (`admin.php`)

Guard: `auth:sanctum`, `check.role:super_admin`
- `GET /api/v1/superadmin/dashboard` · `GET/POST /api/v1/superadmin/users` · `PATCH .../activate` · `/deactivate`
- `GET /api/v1/superadmin/audit-logs` · `GET /api/v1/superadmin/settings`
- **Railway Monitor** (available under both `/api/v1/superadmin/railway/*` and `/api/v1/super-admin/railway/*`):
  - `GET .../overview` · `GET .../metrics` (`throttle:30,1`) · `POST .../probe` (`throttle:20,1`)
  - `GET .../deployments/{deploymentId}/logs` (`throttle:30,1`) · `POST .../test-connection` (`throttle:15,1`)
  - `POST .../deployments/{deploymentId}/restart` (`throttle:10,1`, `step.up`)
  - `POST .../services/{serviceId}/redeploy` (`throttle:10,1`, `step.up`)
  - `POST .../settings` (`step.up`)
- **Secure Documentation Vault** (available under `/api/v1/superadmin/docs*` and `/api/v1/super-admin/docs*`, emitting `no-store` + `X-Robots-Tag: noindex, nofollow`):
  - `GET .../docs` (`throttle:60,1`) — searchable 14-document catalog & category index
  - `GET .../docs/openapi` (`throttle:30,1`) — authenticated OpenAPI `3.0.3` JSON download
  - `GET .../docs/{slug}` (`throttle:60,1`) — rendered HTML, headings TOC, and raw markdown
