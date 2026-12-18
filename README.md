# CandyCutz

**CandyCutz** is a unified salon booking, express walk-in, payments/refunds, content-management, and operations platform built for **CandyCutz Enterprise** in Keffi, Nasarawa State, Nigeria. It connects customers, barbers, administrators, and platform super administrators through a single authoritative Laravel 12 API (`/api/v1/*`, 429 registered routes), a Vue 3 installable PWA, and a separately maintained Expo mobile project under `MOBILE/`.

---

## System Topology

```mermaid
flowchart LR
    Web["Vue 3 Web / PWA\n(candycutz-web · Nginx)"]
    Mobile["Expo Mobile App\n(MOBILE/ · Standalone)"]
    API["Laravel 12 API\n(candycutz-api · FrankenPHP)\n/api/v1/* (429 routes)"]
    Auth["Sanctum + Strict 1-to-1\nPortal Isolation + 2FA Step-Up"]
    Booking["Booking Engine\n& Daily Walk-In Counter"]
    Payments["Paystack + Manual Transfer\n+ Refunds Command Center"]
    DB[("MySQL 8 (InnoDB)\nField Encryption + Blind Indexes")]
    Redis[("Redis\nCache · Queue · Rate Limits")]
    Worker["Queue Worker & Scheduler\n(unpaid hold sweeper, mail, push)"]
    External["Paystack · Brevo API / SMTP\nGoogle OAuth & People API · Stripe (opt.)"]

    Web --> API
    Mobile --> API
    API --> Auth
    API --> Booking
    API --> Payments
    API --> DB
    API --> Redis
    Worker --> Redis
    Worker --> External
    Payments --> External
    External -. HMAC-SHA512 webhooks .-> API
```

---

## Live Portals & Strict 1-to-1 Login Isolation

Every web login portal is strictly isolated to a single role. Attempting to sign in from the wrong portal returns HTTP `403` (`AUTH_PORTAL_FORBIDDEN`, `"You do not have access to log in here."`), issues **zero** tokens or 2FA challenges, logs an `auth.portal_mismatch` audit record, displays an error toast, and redirects the user to `/`.

| Portal | Login Route | Workspace Prefix | Allowed Role Only | Social Auth / Demo Login |
| --- | --- | --- | --- | --- |
| **Public Website** | — | `/`, `/services`, `/gallery`, `/about`, `/contact`, `/blog` | Public | — |
| **Customer Portal** | `/customer/login` (alias: `/login`), `/customer/register` | `/customer/dashboard/*` | `customer` | Google OAuth + People API |
| **Barber Portal** | `/barber/login` | `/barber/dashboard/*` | `barber` | Google OAuth (existing barber accounts only) |
| **Admin Portal** | `/admin/login` | `/admin/*` | `admin` | Demo Login (when enabled) + Login 2FA |
| **Super Admin Portal** | `/superadmin/login` | `/superadmin/*` | `super_admin` | Demo Login (when enabled) + Login 2FA |

---

## Core Capabilities

### Authoritative Slot Booking & Concurrency Locking
- Backend-calculated availability covering branch operating hours, holidays, barber working hours, blocked periods, multi-service durations, cleanup buffers, and Keffi home-service travel zones.
- Double-booking protection via `DB::transaction` and pessimistic row locking (`lockForUpdate()`).
- Automatic unpaid hold cleanup via `php artisan bookings:release-unpaid`.
- Standard lifecycle: `draft → pending → confirmed → checked_in → in_progress → completed` (plus `cancelled` and `no_show`).

### Express Daily-Counter Walk-In Flow
- Built for both **Admin** (`/admin/walk-in`, `/superadmin/walk-in`) and **Barber** portals.
- Supports two fast entry modes:
  - **Named Client:** captures client contact details, selected service/style, barber, and payment status.
  - **Quick Anonymous Walk-In:** assigns a daily resetting sequence and label (`CUS/WALK-IN/YYYY-MM-DD/HH:MM`) so barbers can log the style and payment status in seconds without slowing down the chair queue.

### Unified Payments & Issue-Gated Refunds Command Center
- **Primary Gateway — Paystack:** Naira-native cards, bank transfers, and USSD with HMAC-SHA512 webhook verification (`hash_equals()`), event-ID idempotency, and live gateway reconciliation.
- **Fee Allocation:** Customers bear Paystack processing charges during checkout; CandyCutz records the net salon service principal separately from gateway fees.
- **Manual Bank Transfers:** Structured verification workflow (`awaiting_transfer → receipt_uploaded → under_review → verified | rejected`) with SLA expiration monitoring and private-disk receipt delivery.
- **Stripe (Optional):** Retained in gateway abstraction for future international card scenarios.
- **Session Outcome Indicators & Issue-Gated Refunds (`/admin/payments`, `/superadmin/payments`):** Clean completed and active sessions are clearly separated from `no_show` or issue rows. Direct refund controls are displayed **only** on eligible issue/no-show rows; admins finalize all refunds behind 2FA Step-Up verification.

### Multi-Layer Security & Data Protection
- **Encryption at Rest:** Sensitive PII and payout fields (`users.phone`, `users.real_name`, `users.provider_id`, `barbers.account_name`, `barbers.account_number`, `addresses.landmark`, and refund payout bank details) are encrypted at rest via `SafeEncryptedString` / `SafeEncryptedArray` and `EncryptedFileVault`.
- **Blind Indexing:** Searchable lookups on encrypted identifiers (`phone_bidx`, `provider_id_bidx`) use keyed HMAC-SHA256 hashes via `BlindIndex`.
- **Admin Hardening:** Failed-attempt lockout, optional login 2FA email OTP, Step-Up verification (`X-Step-Up-Token`) on sensitive actions (including refunds and payouts), and strict role middleware + policy checks.
- **Tamper-Evident Audit Chain:** Privileged actions write to `audit_logs` linked via `prev_hash` / `entry_hash` (`AuditLogger::verifyChain()`).
- **Identity Rules:** Sanctum bearer tokens with role-scoped expirations (30 days customer, shorter admin lifetimes), selective single-session logout, `@`-prefixed customer usernames, and strict `CORS_ALLOWED_ORIGINS` / CSP security headers.

### Google OAuth & Profile Enrichment
- Google Sign-In popup flow powered by Google Identity Services with audience verification against configured Client IDs.
- Extended profile enrichment via Google People API (full name, mobile phone number, bio, high-resolution avatar, gender, and primary address) when permitted by the user.

### CMS, Bulk Service Import & Public Performance
- Live CMS controls for homepage hero sections, brand identity, service catalogue, gallery, blog posts (HTML-purified rich text), testimonials (previewing only live approved/featured items with automatic cache busting on moderation), and Google Maps shop pin coordinates.
- Bulk service import supporting selectable-text PDF tables, wrapped lines, and CSV/TXT files with downloadable templates under `imports/`.
- `PublicCacheHeaders` (`stale-while-revalidate`) on public catalogue GET routes, service-worker caching, lazy background prefetching, and automatic WebP conversion with EXIF stripping.
- Light/dark theme switching (barber profile page + admin header), global styled dropdowns, and responsive mobile floating alert/confirmation cards.

### Communications & Observability
- **Email Delivery:** Brevo API primary delivery with SMTP fallback support, delivery tracking table with search/sort/pagination, and optional Resend mailer support.
- **Notifications:** Immediate in-app welcome and transactional notifications with SSE / short-poll streaming and preference controls.
- **Mission Control Observability:** Dynamic `GET /api/v1/health` probe, circuit breakers around external providers, failed-job dead-letter queue retry/dismiss endpoints, diagnostic self-tests, and transactional `db:backup` / `db:restore` commands.

---

## Technology Stack

| Layer | Technologies |
| --- | --- |
| **Backend API** | PHP 8.5, Laravel 12.68, Laravel Sanctum 4, FrankenPHP (production container), `ezyang/htmlpurifier`, `firebase/php-jwt`, `resend/resend-php`, `stripe/stripe-php`, `league/flysystem-aws-s3-v3` |
| **Web Client (PWA)** | Vue 3.5, Vue Router 4.4, Pinia 2.1, Axios 1.7, Vite 8, Tailwind CSS 4.3, `vite-plugin-pwa`, Leaflet, `pdfjs-dist`, `html2pdf.js`, `dompurify`, `vee-validate`, `yup` |
| **Mobile Project** | Standalone Expo / React Native TypeScript project in `MOBILE/` |
| **Data & Caching** | MySQL 8.0 (InnoDB, utf8mb4), SQLite 3 (automated tests), Redis |
| **Payments & Email** | Paystack (primary), Manual Bank Transfer, Stripe (optional), Brevo API + SMTP fallback |
| **Testing & Static Analysis** | Pest 3, Larastan 3 (level 6), Laravel Pint, Vitest 5, `@vue/test-utils`, Playwright, ESLint, `vue-tsc` |
| **Infrastructure** | Railway (`candycutz-api` + `candycutz-web`), Docker Compose, Nginx |

---

## Repository Map

```text
candycutz/
├── barbing-saloon-api/          # Authoritative Laravel 12 API (/api/v1/*)
│   ├── app/
│   │   ├── Domain/              # 11 domains: Admin, Booking, Catalogue, Content, Gate,
│   │   │                        # Identity, Media, Notification, Payment, Shared, System
│   │   ├── Http/                # Controllers, FormRequests, Resources, Middleware, ApiResponse
│   │   ├── Models/              # 48 Eloquent models
│   │   └── Support/Crypto/      # BlindIndex, EncryptedFileVault, SafeEncryptedString/Array
│   ├── database/migrations/     # 68 schema migrations
│   ├── routes/api/v1/           # account, admin, auth, booking, catalogue, consent, payments
│   ├── docs/                    # Generated openapi.json and API.md (mirrored to root docs/)
│   ├── public/openapi.json      # Served OpenAPI 3.0 specification
│   ├── tests/                   # Pest unit & feature suites (548 tests)
│   ├── Dockerfile               # Production FrankenPHP container
│   ├── railway.json             # Railway API service configuration
│   └── railway.worker.json      # Railway worker configuration
├── barbing-saloon-web/          # Vue 3 SPA / PWA
│   ├── src/
│   │   ├── core/                # API client, guards, theme, alerts, security, layouts
│   │   ├── features/            # appointments, analytics, finance, refunds, no-shows, services, etc.
│   │   ├── modules/             # auth, public, customer, barber, admin, superadmin
│   │   ├── portals/             # Route composition & layouts (6 portal directories)
│   │   └── shared/              # Reusable UI components, composables, API helpers
│   ├── scripts/                 # audit-responsiveness.mjs, sync-to-public.mjs
│   ├── Dockerfile               # Production Nginx static SPA container
│   └── nginx.conf               # SPA routing, security headers, .mjs MIME types, API proxy
├── MOBILE/                      # Standalone Expo mobile app (separate release workflow)
├── docs/                        # Authoritative system documentation & OpenAPI specs
├── imports/                     # Ready-to-use CSV and PDF bulk service catalogue templates
├── infrastructure/              # Container and deployment configs
├── docker-compose.yml           # Local full-stack Docker Compose setup
├── ARCHITECTURE.md              # Target architecture charter
├── AGENTS.md                    # Repository engineering rules
└── PROJECT_CONTEXT.md           # Verified business & deployment context
```

---

## Local Development

### Prerequisites
- **PHP 8.5+** (on Windows with XAMPP, invoke `C:\xampp\php\php.exe` if default `php` on `PATH` is older)
- **Composer 2.6+**
- **Node.js 20+** and **npm 10+**
- **MySQL 8.0** (or SQLite for rapid local setup and tests)
- **Docker Desktop** (optional, for containerized full stack)

### Option 1: Native / XAMPP Setup

1. **Backend API (`barbing-saloon-api`):**
   ```powershell
   cd barbing-saloon-api
   composer install
   copy .env.example .env
   C:\xampp\php\php.exe artisan key:generate
   C:\xampp\php\php.exe artisan migrate --seed
   C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
   ```
   Health check: `http://127.0.0.1:8000/api/v1/health`

2. **Web Client (`barbing-saloon-web`):**
   ```powershell
   cd ..\barbing-saloon-web
   npm install
   copy .env.example .env
   # Set VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1
   npm run dev
   ```
   Web app: `http://localhost:5173`

3. **Optional Background Services:**
   ```powershell
   cd ..\barbing-saloon-api
   C:\xampp\php\php.exe artisan queue:work
   C:\xampp\php\php.exe artisan bookings:release-unpaid
   ```

### Option 2: Docker Compose

Build the web bundle first, then start the containerized stack:

```powershell
cd barbing-saloon-web
npm install
npm run build

cd ..
docker compose up -d --build
docker compose logs -f app worker scheduler
```

### Demo Login Accounts (Development & Seeded Environments)

When `DEMO_LOGIN_ALLOWED` and the per-role demo settings are enabled, the **Admin** and **Super Admin** login pages display a **Demo Login** button. All seeded accounts can be provisioned via `UserSeeder` / `WebUserSeeder`:

| Role | Email | Portal |
| --- | --- | --- |
| Customer | `kefas@customer.com` | `/customer/login` |
| Barber | `obo@barber.com` or `mark@barber.com` | `/barber/login` |
| Admin | `webadmin@candycutz.com` | `/admin/login` |
| Super Admin | `superadmin@candycutz.com` | `/superadmin/login` |

> Demo passwords are defined in the local seeders and should be disabled or rotated in production environments via `DEMO_LOGIN_ALLOWED=false` and the Admin settings panel.

---

## Configuration & Environment Variables

Never commit raw secrets or `.env` files. Configure the following through your host environment or Railway service variables:

- **Core & Database:** `APP_KEY`, `APP_ENV`, `APP_DEBUG=false`, `APP_URL`, `DB_*`, `REDIS_*`, `QUEUE_CONNECTION`
- **Security & CORS:** `CORS_ALLOWED_ORIGINS`, `SANCTUM_STATEFUL_DOMAINS`, `SECURITY_ENFORCE_STEP_UP`, `ADMIN_TOKEN_HOURS`, `DEMO_LOGIN_ALLOWED`
- **Payments:** `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET`, optional `STRIPE_*`
- **Email & Push:** `BREVO_API_KEY`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, SMTP fallback credentials (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`), optional `RESEND_API_KEY`
- **Google OAuth:** `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_IDS`
- **Web Build:** `VITE_API_BASE_URL`

---

## Production Deployment (Railway)

CandyCutz runs as two Railway production services:
- **`candycutz-api`** (`barbing-saloon-api/Dockerfile` — FrankenPHP): `https://candycutz-api-production.up.railway.app`
- **`candycutz-web`** (`barbing-saloon-web/Dockerfile` — Nginx serving `dist/`): `https://candycutz-web-production.up.railway.app`

```powershell
# Deploy API
cd barbing-saloon-api
railway up -s candycutz-api --detach

# Build & deploy Web (from dist/ staging folder)
cd ..\barbing-saloon-web
npm run build
railway up -s candycutz-web --detach
```

Verify after deployment:
- `GET https://candycutz-api-production.up.railway.app/api/v1/health` → HTTP `200`
- `GET https://candycutz-web-production.up.railway.app/` → HTTP `200`

---

## Verified Quality Gates

Run these checks before merging or deploying. Counts below reflect the last verified run on `2026-12-18`:

| Gate | Command | Last Verified Result |
| --- | --- | --- |
| **Backend Tests (Pest)** | `cd barbing-saloon-api && C:\xampp\php\php.exe artisan test` | **548 passed** (3,561 assertions) |
| **Frontend Tests (Vitest)** | `cd barbing-saloon-web && npx vitest run` | **201 files passed** (674 tests) |
| **Frontend Lint & Types** | `cd barbing-saloon-web && npm run lint` | **0 errors** (613 files scanned for responsiveness) |
| **Frontend Production Build** | `cd barbing-saloon-web && npm run build` | Exit `0` |
| **OpenAPI Spec Generation** | `cd barbing-saloon-api && C:\xampp\php\php.exe artisan openapi:generate` | **429 `/api/v1/*` routes** documented |

Additional operational Artisan commands:
```powershell
C:\xampp\php\php.exe artisan routes:audit
C:\xampp\php\php.exe artisan security:encrypt-existing-records
C:\xampp\php\php.exe artisan bookings:release-unpaid
C:\xampp\php\php.exe artisan db:backup
C:\xampp\php\php.exe artisan db:restore
```

---

## Documentation Index

| Document | Purpose |
| --- | --- |
| [System Documentation](docs/SYSTEM-DOCUMENTATION.md) | Complete end-to-end platform operations and subsystem manual |
| [Architecture Charter](ARCHITECTURE.md) | Authoritative target architecture and invariants |
| [Project Context](PROJECT_CONTEXT.md) | Verified business identity, Keffi zones, roles, and live status |
| [API Reference](docs/API.md) & [OpenAPI Spec](docs/openapi.json) | Generated documentation for all 429 `/api/v1/*` routes |
| [Database Guide](docs/DATABASE.md) | Schema, encryption/blind-index columns, indexes, and backup runbook |
| [Security Policy](docs/SECURITY.md) | Portal isolation, 2FA step-up, encryption at rest, audit chain, headers |
| [Role & Permission Matrix](docs/ROLE-PERMISSIONS.md) | Strict 1-to-1 portals and capability matrix for all 4 roles |
| [Development Guide](docs/DEVELOPMENT.md) | Local setup, commands, quality gates, and release workflow |
| [Changelog](docs/CHANGELOG.md) | Dated release history and shipped milestones |

---

## License

CandyCutz is proprietary software. All rights reserved.
