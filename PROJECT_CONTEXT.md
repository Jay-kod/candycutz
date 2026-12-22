# CandyCutz Project Context

**Status:** Verified production snapshot. Facts below are confirmed from the live repository and Railway deployments.  
**Last verified:** 2026-12-22

---

## Business Identity

- **Product name:** CandyCutz
- **Business type:** Premium grooming and barbing salon
- **Seeded business entity:** CandyCutz Enterprise (legal: CandyCutz Grooming Ltd.)
- **Branch:** Keffi Main Hub (slug: `keffi-central`)
- **Address:** Angwan Kare, BCG, beside Angwan Kare BCG Gas Station and Wealths Khort Apartments, Keffi 961101, Nasarawa, Nigeria
- **Phone:** +234 810 000 0000
- **Email:** concierge@candycutz.com

Sources: `barbing-saloon-api/database/seeders/KeffiOperationsSeeder.php`, `barbing-saloon-api/database/seeders/SettingSeeder.php`.

## Location

The `KeffiOperationsSeeder` stores coordinates as latitude `8.84710000`, longitude `7.87360000`. Shop coordinates can be updated live in Admin Contact CMS without viewport camera overwrites.

> **NOTE:** If physical pin coordinates change, confirm directly against the Google Maps place pin in Admin Contact CMS.

## Operating Hours

Default schedule per barber (from `WorkingHourSeeder`):
- **Monday – Saturday:** 08:00 – 19:00
- **Sunday:** Closed

## Home-Service Zones

Three grouped zones from `KeffiOperationsSeeder`:

1. **Keffi Central Zone:** BCG, Angwan Kare, Main Market, Total Filling Station corridor
2. **University Axis Zone:** NSUK Main Campus, High Court, Pyanku, GRA
3. **Outskirts Zone:** Akwanga Road Axis, Gidan Zakara, Keffi Bypass corridor

## Roles & Strict 1-to-1 Portal Isolation

Four roles defined in `UserRole` enum, each strictly isolated to its own login page (`AUTH_PORTAL_FORBIDDEN` `403` on mismatch):

| Role | Login Portal | Access |
| --- | --- | --- |
| `customer` | `/customer/login` (alias `/login`) | Book appointments, view history, manage `@username` profile, upload receipts, request refunds |
| `barber` | `/barber/login` | Chair appointments, express walk-ins, blocked periods, schedule, transfer verification, refund notes |
| `admin` | `/admin/login` | Operations, CMS, bulk service imports, testimonials moderation, payments/refunds command center, health diagnostics |
| `super_admin` | `/superadmin/login` | Global platform governance, user/role management, audit log inspection, security policy (audited; no silent bypass) |

## Deployables & Production Services

| Service | Technology | Directory | Live URL |
| --- | --- | --- | --- |
| `candycutz-api` | Laravel 12.68, PHP 8.5, FrankenPHP, MySQL 8, Redis | `barbing-saloon-api/` | `https://candycutz-api-production.up.railway.app` |
| `candycutz-web` | Vue 3.5, Vite 8, Pinia, Tailwind CSS 4, Nginx | `barbing-saloon-web/` | `https://candycutz-web-production.up.railway.app` |
| Standalone mobile project | Expo, React Native, TypeScript | `MOBILE/` | Maintained separately |

---

## Verified State (Command-Backed)

- **API Surface:** `429` routes registered under `/api/v1/*` (`artisan openapi:generate`).
- **Database Schema:** `68` migrations, `48` Eloquent models.
- **Backend Automated Tests:** `C:\xampp\php\php.exe artisan test` → **574 passed** (3,785 assertions).
- **Frontend Automated Tests:** `npx vitest run` → **205 test files passed** (695 tests).
- **Frontend Lint & Responsiveness:** `npm run lint` → exits `0` (`622` files scanned, `0` responsiveness violations).
- **Frontend Production Build:** `npm run build` → exits `0`.
- **Encryption & Security:** `SafeEncryptedString` / `SafeEncryptedArray` / `BlindIndex` / `EncryptedFileVault`, Admin Login 2FA + Step-Up (`X-Step-Up-Token`), admin lockout, canonical JSON-sorted HMAC hash-chained `audit_logs` (routed through `AuditLogger::log`), and strict 1-to-1 portal login isolation (`PortalLoginIsolationTest.php`, `PortalLoginIsolation.spec.js`).
- **Operations & Backups:** SuperAdmin Operations Console (`/superadmin/operations`), scheduled encrypted database backups (`db:backup --encrypt`, `default-mysql-client` + PDO fallback), signed private-media avatars with initials fallback, and real browser-cookie consent persistence (`candycutz_cookie_consent`, auto-hides after selection on Customer & Barber Profile pages and reappears on cookie reset).
- **Dashboards & Mobile UX:** Unified Porcelain Light / OLED Dark `--color-*` design contract (`docs/DESIGN-SYSTEM.md`), flush-aligned `0px`-overflow mobile layouts across Customer Dashboard (first-name hero greeting, live telemetry KPI cards) and Barber Dashboard/Profile (single conditional-aggregate API query, single-call frontend loading, equal-height KPI cards, responsive headshot/cover controls).
- **Payments & Operations:** Paystack primary gateway (customer-paid processing fees, HMAC-SHA512 webhooks), Manual Bank Transfer SLA workflow, Unified Payments & Refunds Command Center with session outcome indicators and issue-gated refunds, Express Daily-Counter Walk-In flow (`CUS/WALK-IN/YYYY-MM-DD/HH:MM`).
- **Communications:** Brevo API primary email delivery (+ SMTP fallback), immediate in-app welcome notifications, SSE/short-poll notification stream.
- **Bulk Imports:** Ready-to-use CSV and PDF templates committed under `imports/`.
- **Production Health (2026-12-18):**
  - `candycutz-api` deployment `45f52a5b-eb35-4fc7-8956-d11671d9ef54` → `SUCCESS` (`GET /api/v1/health` → HTTP `200`).
  - `candycutz-web` deployment `001705b1-e854-4653-a2cd-5bf915f14c89` → `SUCCESS` (`GET /` → HTTP `200`).

---

## Web Motion Layer

The motion layer is implemented in the Vue 3 web client using CSS and local Vue directives with zero extra runtime dependency. Pointer effects run only on fine hover pointers and respect `prefers-reduced-motion`:
- `v-magnetic`, `v-spotlight`, `v-tilt` (`src/core/motion/directives.js`)
- `useScrollReveal()` (`[data-reveal]`)
- `ActionDropdown.vue` keyboard-accessible menus & global styled light/dark dropdowns
- `BackToTop.vue`, smooth native scrolling, and centered mobile floating alert/confirm cards
