# CandyCutz Development & Contributor Guide

**Last verified:** 2026-12-22

This guide provides local setup instructions, operational Artisan commands, quality gates, and the Railway deployment workflow for CandyCutz.

---

## 1. Repository Layout

```text
candycutz/
├── barbing-saloon-api/      # Canonical Laravel 12 API (/api/v1/*)
├── barbing-saloon-web/      # Vue 3 + Vite 8 + Tailwind CSS 4 SPA / PWA
├── MOBILE/                  # Standalone Expo / React Native project
├── docs/                    # Authoritative system documentation & OpenAPI specs
├── imports/                 # Bulk service catalogue CSV/PDF templates
└── docker-compose.yml       # Local full-stack container topology
```

---

## 2. Prerequisites

- **PHP:** >= 8.5 (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `xml`, `bcmath`, `intl`, `gd`)
  - *Windows/XAMPP note:* If default `php` on `PATH` is older than 8.5, always invoke `C:\xampp\php\php.exe`.
- **Composer:** >= 2.6
- **Node.js:** >= 20.0.0 (LTS) and **npm:** >= 10.0.0
- **MySQL 8.0** (or SQLite 3 for quick local setup and automated tests)

---

## 3. Quickstart Setup

### 3.1 Backend API (`barbing-saloon-api`)

```powershell
cd barbing-saloon-api
composer install
copy .env.example .env
C:\xampp\php\php.exe artisan key:generate
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

Health check: `http://127.0.0.1:8000/api/v1/health`

### 3.2 Frontend Web (`barbing-saloon-web`)

```powershell
cd barbing-saloon-web
npm install
copy .env.example .env
# Set VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1
npm run dev
```

Web client: `http://localhost:5173`

### 3.3 Standalone Mobile Project (`MOBILE`)

```powershell
cd MOBILE
npm install
copy .env.example .env
# Set EXPO_PUBLIC_API_URL=http://<YOUR_LOCAL_IP>:8000/api/v1
npx expo start
```

---

## 4. Quality Gates & Definition of Done

Run all relevant checks before pushing or deploying:

### Backend (`barbing-saloon-api/`)
```powershell
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe vendor/bin/pint --test
C:\xampp\php\php.exe vendor/bin/phpstan analyse --memory-limit=2G
```

### Frontend (`barbing-saloon-web/`)
```powershell
npm run lint         # Responsiveness audit + ESLint + vue-tsc --noEmit
npx vitest run       # Full unit & component test suite
npm run build        # Production Vite bundle + sync to barbing-saloon-api/public
```

### Mobile (`MOBILE/`)
```powershell
npx tsc --noEmit
npm test
```

Last verified baseline (2026-12-22):
- Backend Pest: **574 passed** (3,785 assertions)
- Frontend Vitest: **205 files passed** (695 tests)
- Frontend Lint & Responsiveness: **0 errors** (622 files scanned)
- OpenAPI Spec: **429 `/api/v1/*` routes**

---

## 5. Operational Artisan Commands

| Command | Purpose |
| --- | --- |
| `artisan openapi:generate` | Regenerates `public/openapi.json`, `barbing-saloon-api/docs/openapi.json`, and `barbing-saloon-api/docs/API.md` (mirror to root `docs/` afterwards) |
| `artisan routes:audit` | Audits all registered API routes against public whitelist and security middleware gates |
| `artisan security:encrypt-existing-records` | Idempotently encrypts existing sensitive PII/bank records and backfills blind indexes |
| `artisan bookings:release-unpaid` | Releases slot holds and cancels expired unpaid pending bookings |
| `artisan db:backup` | Creates a consistent database backup snapshot |
| `artisan db:restore` | Restores a backup snapshot and checks data integrity |

---

## 6. Deployment Workflow (Railway)

CandyCutz deploys as two Railway services in project `production`:
- **`candycutz-api`**: `barbing-saloon-api/` (FrankenPHP Dockerfile)
- **`candycutz-web`**: `barbing-saloon-web/dist/` (Nginx Dockerfile)

```powershell
# 1. Build web frontend (syncs dist to barbing-saloon-api/public/index.html)
cd barbing-saloon-web
npm run build

# 2. Restore tracked API index.html before committing
cd ..
git checkout -- barbing-saloon-api/public/index.html

# 3. Deploy API
cd barbing-saloon-api
railway up --service candycutz-api --detach

# 4. Deploy Web (--no-gitignore is mandatory so gitignored dist/ is uploaded)
cd ..\barbing-saloon-web
railway up --service candycutz-web --no-gitignore --detach
```

Verify both services reach `SUCCESS` and return HTTP `200` on:
- `https://candycutz-api-production.up.railway.app/api/v1/health`
- `https://candycutz-web-production.up.railway.app/`
