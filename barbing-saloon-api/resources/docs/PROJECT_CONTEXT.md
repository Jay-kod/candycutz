# CandyCutz — Live Project Context & Operational Snapshot

> **Purpose:** Fast, accurate orientation document for engineers working in this repository. Keep business rules and counts strictly synchronized with verified outputs.

**Last Verified:** December 30, 2026  
**Authoritative Architecture:** [`ARCHITECTURE.md`](./ARCHITECTURE.md)

---

## 1. Business & Location Profile

| Attribute | Authoritative Value |
| --- | --- |
| **Brand / Entity** | CandyCutz Enterprise / CandyCutz Grooming Ltd. |
| **Primary Branch Slug** | `keffi-central` |
| **Physical Address** | Angwan Kare BCG, Keffi 961101, Nasarawa State, Nigeria |
| **Exact Coordinates** | Latitude `8.84710000`, Longitude `7.87360000` |
| **Operating Hours** | Monday – Saturday: `08:00 – 19:00` (`Africa/Lagos`); Sunday: Closed |
| **Currency** | Nigerian Naira (`NGN` / `₦`) |
| **Home-Service Zones** | 1. Keffi Central Zone (BCG, Angwan Kare, Main Market, Total Filling Station)<br>2. University Axis Zone (NSUK Main Campus, High Court, Pyanku, GRA)<br>3. Outskirts Zone (Akwanga Road Axis, Gidan Zakara, Keffi Bypass) |

---

## 2. Repository & Client Surfaces

| Surface | Root Path | Framework | Role |
| --- | --- | --- | --- |
| **API Backend** | [`barbing-saloon-api/`](./barbing-saloon-api) | Laravel `12`, PHP `8.5`, FrankenPHP | Single authoritative REST API under `/api/v1/*` |
| **Web & Mobile PWA** | [`barbing-saloon-web/`](./barbing-saloon-web) | Vue `3`, Pinia, Vite, Tailwind CSS | Public storefront + Customer, Barber, Admin, Super Admin portals |
| **Workspace Scripts** | [`scripts/`](./scripts) | Node / PowerShell (`package.json`) | Local `dev:api`, `dev:web`, and responsive audit runners |
| **Docs & Contracts** | [`docs/`](./docs) | Markdown + OpenAPI `3.0` | Architecture, env, security, DB, deployment, and API specs |

---

## 3. Verified Live Production Infrastructure (Railway)

| Service | Container | Live URL / Endpoint |
| --- | --- | --- |
| `candycutz-web` | Nginx (`5173`) | https://candycutz-web-production-13818471.up.railway.app |
| `candycutz-api` | FrankenPHP (`PORT`) | https://candycutz-api-production-564857d3.up.railway.app |
| `candycutz-api` Health | `GET /api/v1/health` | https://candycutz-api-production-564857d3.up.railway.app/api/v1/health |
| `MySQL` | Official `mysql:9` | Private Railway network (`mysql.railway.internal:3306`, `59` tables) |

- **Railway Project ID:** `8afff55c-3f4e-4511-9e36-34f6f9d046f6`
- **Production Environment ID:** `ee9f5feb-4c1f-42b7-8981-3df26c9cc48a`
- **API Persistent Volume:** `candycutz-api-volume` mounted at `/app/storage/app`
- **Frontend Host References:** Synced across `barbing-saloon-web/.env.production`, `barbing-saloon-web/index.html`, and `barbing-saloon-web/nginx.conf`.

---

## 4. Verified Codebase Metrics (2026-12-30)

- **API Endpoints (`/api/v1/*`):** `459` registered routes (`7` route files in `barbing-saloon-api/routes/api/v1/`)
- **Backend Components:** `70` migrations · `48` Eloquent models · `43` HTTP controllers · `11` domain directories
- **Frontend Components:** `645` `.vue` files inside `barbing-saloon-web/src/`
- **Automated Test Verification:**
  - Pest (`C:\xampp\php\php.exe artisan test`): `592 passed` (`3,950 assertions`)
  - Vitest (`npx vitest run`): `217 files passed` (`736 tests passed`)
  - Frontend ESLint + Vite production build: Exit `0`
