# CandyCutz Platform

**Enterprise grooming, chair scheduling, express walk-in desk, and omnichannel booking platform for CandyCutz Grooming Ltd. (Keffi, Nasarawa State, Nigeria).**

All web and mobile-responsive client surfaces—the public marketing & booking storefront and the isolated four-role portal PWA—are served by a single hardened Laravel 12 REST API under `/api/v1/*` backed by a single MySQL database (`462` endpoints).

---

## Live Production Topology

| Service | Runtime & Host | Live Endpoint |
| --- | --- | --- |
| **Web Frontend (`candycutz-web`)** | Vue 3 + Vite SPA behind Nginx (`5173`) | https://candycutz-web-production-13818471.up.railway.app |
| **Backend API (`candycutz-api`)** | Laravel 12 + FrankenPHP (PHP `8.5`) | https://candycutz-api-production-564857d3.up.railway.app |
| **API Health Probe** | Live DB + storage + readiness JSON | https://candycutz-api-production-564857d3.up.railway.app/api/v1/health |
| **Primary Database (`MySQL`)** | MySQL `9` on private network volume | Managed internal service (`59` live tables) |

```mermaid
flowchart LR
    Web["Web Storefront & Portals\n(Vue 3 + Pinia + Tailwind / Nginx)"] -->|"/api/v1/* & Sanctum"| Api
    Mobile["Mobile App\n(React Native / Expo src/)"] -->|"/api/v1/* & Bearer Token"| Api
    Api["Laravel 12 API\n(FrankenPHP Workers + Queue + Scheduler)"]
    Api --> Db[("MySQL 9\n59 Live Tables")]
    Api --> Vol[("Persistent Volume\n/app/storage/app")]
    Api --> Paystack["Paystack API & HMAC Webhooks"]
    Api --> Mail["Brevo API / SMTP"]
    Api --> OAuth["Google OAuth 2.0"]
    Api --> Railway["Railway GraphQL Monitor"]
```

---

## Repository Structure

| Path | Purpose | Stack |
| --- | --- | --- |
| [`barbing-saloon-api/`](./barbing-saloon-api) | Authoritative REST API, Domain services, FrankenPHP container, DB migrations & Pest suite | PHP `8.5`, Laravel `12`, Sanctum, FrankenPHP |
| [`barbing-saloon-web/`](./barbing-saloon-web) | Responsive PWA storefront and 4-role dashboard portal + Vitest suite | Vue `3`, Pinia, Vite, Tailwind CSS |
| [`docs/`](./docs) | System manual, environment spec, security, DB, API, and migration runbooks | Markdown, OpenAPI `3.0` |
| [`imports/`](./imports) | Official CSV & PDF service catalogue bulk-upload templates | CSV / PDF |
| [`infrastructure/`](./infrastructure) | Nginx reverse-proxy templates and deployment configs | Nginx |
| [`scripts/`](./scripts) | Repository sanity and operational verification scripts | Shell / PowerShell / PHP |
| [`ARCHITECTURE.md`](./ARCHITECTURE.md) | Authoritative engineering & security charter (source of truth) | Markdown |
| [`PROJECT_CONTEXT.md`](./PROJECT_CONTEXT.md) | Shop location, Keffi zones, working hours, and live state reference | Markdown |

---

## Role & Portal Matrix

Every role maps to a strict isolated portal and API guard:

| Role | Guard & Prefix | Web Portal Focus |
| --- | --- | --- |
| **Public / Guest** | Unauthenticated `/api/v1/*` | Hero CMS, service catalogue, barber lookbooks, blog, verified testimonials, Google OAuth, privacy & cookie policy |
| **Customer** | `check.role:customer` · `/api/v1/customer/*` | Booking engine, live slot availability, verification codes (`CC-*`), Paystack & manual receipt uploads, notifications, wishlist |
| **Barber** | `check.role:barber,admin,super_admin` · `/api/v1/barber/*` | Live chair status, redesigned appointments queue, working schedule shifts, express daily-counter walk-in desk, live analytics, financial reports, cover/avatar profile |
| **Admin** | `check.role:admin,super_admin` · `/api/v1/admin/*` | Shop KPI dashboard, Payments & Issue-Gated Refunds command center, bank-transfer queue, barbers/customers/services/CMS CRUD, bulk PDF/CSV import, Brevo email console |
| **Super Admin** | `check.role:super_admin` · `/api/v1/superadmin/*` | Multi-portal live operations, **Railway Infrastructure Monitor** (GraphQL metrics, spend, probes, smart logs, 2FA step-up restarts), **System Documentation Vault** (`/superadmin/docs`, private searchable docs & OpenAPI download), tamper-evident audit chain, RBAC, backups |

---

## Core Platform Capabilities

- **Concurrency-Safe Booking Engine:** `BookingService` wraps slot allocation in `DB::transaction` with `lockForUpdate()` across barber shifts, blocked intervals, shop holidays, Keffi home-service zones, and unpaid hold expiration (`bookings:release-unpaid`).
- **Barber Portal & Walk-In Desk:** Mobile-first barber cards (appointments, schedule shifts, cover/portrait profile header with persistent day/night preference toggle, floating dirty-state save bar, database-backed analytics & reports, and daily-resetting `CUS/WALK-IN/YYYY-MM-DD/HH:MM` express checkout).
- **Unified Payments & Issue-Gated Refunds:** Customer-borne Paystack processing fees preserve 100% service principal, HMAC-SHA512 webhook verification with event idempotency, SLA-timed manual bank-transfer review, and issue-gated refund payouts protected by 2FA Step-Up verification.
- **7-Layer Security Posture:** AES-256-GCM field-level encryption with deterministic HMAC-SHA256 blind indexes (`User`, `Booking`, `Appointment`, `Payment`, `CustomerReview`), append-only SHA-256 audit log chain, 5-attempt admin lockout, 2FA Step-Up middleware (`step.up`), EXIF-stripped WebP media hardening, private signed receipt access, **Super Admin-only System Documentation Vault** (`no-store`, `noindex`, zero public `openapi.json` exposure), and strict CSP/HSTS headers.
- **Infrastructure & Health Observability:** Super Admin Railway Monitor integrates Railway GraphQL telemetry, deployment/build log inspection, service health probes, budget tracking, circuit-breaker controls (`closed → open → half-open`), and dead-letter job retry/dismissal.

---

## Local Development Quickstart

> **Windows Prerequisite:** Always invoke `C:\xampp\php\php.exe` for Artisan, Pest, Pint, and PHPStan so PHP `8.5` is used consistently.

### 1. Backend API (`barbing-saloon-api`)

```powershell
cd barbing-saloon-api
Copy-Item .env.example .env
composer install
C:\xampp\php\php.exe artisan key:generate
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan storage:link
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

### 2. Web Storefront & Portal (`barbing-saloon-web`)

```powershell
cd barbing-saloon-web
Copy-Item .env.example .env
npm install
npm run dev
```

Vite serves the frontend on `http://localhost:5173` and proxies `/api` and `/storage` requests to `BACKEND_URL` (`http://127.0.0.1:8000`).

### 3. Monorepo Workspace Runner (Root `package.json`)

You can also start or audit the local stack from the repository root (`candycutz-root`):

```powershell
npm run dev:api
npm run dev:web
npm run test:responsive
```

For Docker Compose (`nginx`, `app`, `worker`, `scheduler`, `redis`), copy root [`.env.example`](./.env.example) to `.env` and follow [`docs/DEPLOYMENT-AND-MIGRATION.md`](./docs/DEPLOYMENT-AND-MIGRATION.md).

---

## Environment & Deployment Links

- **All Environment Templates & 84+ Variable Definitions:** [`docs/ENVIRONMENTS.md`](./docs/ENVIRONMENTS.md)
  - API Local: [`barbing-saloon-api/.env.example`](./barbing-saloon-api/.env.example)
  - API Docker / Railway: [`barbing-saloon-api/.env.docker.example`](./barbing-saloon-api/.env.docker.example)
  - Docker Compose Stack: [`.env.example`](./.env.example)
  - Web Local Vite Proxy: [`barbing-saloon-web/.env.example`](./barbing-saloon-web/.env.example)
- **Railway Deployment & Zero-Loss Migration Runbook:** [`docs/DEPLOYMENT-AND-MIGRATION.md`](./docs/DEPLOYMENT-AND-MIGRATION.md)

---

## Quality Gates & Verified Metrics (2026-12-30)

| Check | Command | Latest Verified Result |
| --- | --- | --- |
| **API Route Inventory** | `C:\xampp\php\php.exe artisan route:list --path=api/v1` | `462` registered endpoints under `/api/v1/*` |
| **Database Schema** | `barbing-saloon-api/database/migrations` & models | `70` migrations · `48` Eloquent models · `43` HTTP controllers |
| **Backend Test Suite** | `C:\xampp\php\php.exe artisan test` | `595 passed` (`3,993 assertions`, `0` failures) |
| **Frontend Test Suite** | `npx vitest run` | `218 files passed` · `740 tests passed` (`0` failures) |
| **Frontend Lint & Build** | `npm run lint` & `npm run build` | Exits `0` cleanly (`646` `.vue` files) |
| **OpenAPI Contract** | `C:\xampp\php\php.exe artisan openapi:generate` | Synced across `barbing-saloon-api/` and `docs/openapi.json` |

---

## Documentation Hub

| Document | Audience & Scope |
| --- | --- |
| [`ARCHITECTURE.md`](./ARCHITECTURE.md) | Authoritative rules, single-backend / single-DB boundaries, Domain/Action/Service pattern, DoD gates |
| [`PROJECT_CONTEXT.md`](./PROJECT_CONTEXT.md) | Shop identity, Keffi zones, working hours, and current live service coordinates |
| [`docs/SYSTEM-DOCUMENTATION.md`](./docs/SYSTEM-DOCUMENTATION.md) | Full end-to-end engineering manual across all modules, UI portals, emails, and background jobs |
| [`docs/ENVIRONMENTS.md`](./docs/ENVIRONMENTS.md) | Every `.env` variable, template matrix, third-party setup (Google OAuth, Paystack, Brevo, Railway) |
| [`docs/DEPLOYMENT-AND-MIGRATION.md`](./docs/DEPLOYMENT-AND-MIGRATION.md) | Railway build/deploy steps, Docker Compose, zero-loss host migration runbook, and disaster recovery |
| [`docs/DATABASE.md`](./docs/DATABASE.md) | Entity groups, encrypted columns, blind indexes, cascading policies, and key composite indexes |
| [`docs/SECURITY.md`](./docs/SECURITY.md) | 7-Point Security Hardening, Step-Up 2FA, encryption lifecycle, ingress shield, and CSP/HSTS headers |
| [`docs/ROLE-PERMISSIONS.md`](./docs/ROLE-PERMISSIONS.md) | RBAC capabilities matrix across Guest, Customer, Barber, Admin, and Super Admin |
| [`docs/API.md`](./docs/API.md) | Generated API reference with authentication, error formats, and endpoint catalog |
| [`docs/ROUTE-INVENTORY.md`](./docs/ROUTE-INVENTORY.md) | Curated route guide organized by portal and middleware stack |
| [`docs/openapi.json`](./docs/openapi.json) | Machine-readable OpenAPI `3.0.3` specification (`462` `/api/v1/*` routes, served online strictly to Super Admins) |
| [`docs/DESIGN-SYSTEM.md`](./docs/DESIGN-SYSTEM.md) | Typography, surface tokens (`--color-*`), responsive breakpoints, light/dark parity rules |
| [`docs/DEVELOPMENT.md`](./docs/DEVELOPMENT.md) | Day-to-day workflows, Windows PHP `8.5` usage, build sync cleanup, and PR checklist |
| [`docs/CHANGELOG.md`](./docs/CHANGELOG.md) | Chronological release and phase delivery history |
