# CandyCutz — Developer Workflow & Quality Standards

**Windows PHP Binary Requirement:** Always invoke `C:\xampp\php\php.exe` for Artisan, Pest, Pint, and PHPStan so PHP `8.5` is used instead of older system `PATH` binaries.

---

## 1. Local Environment Setup

Follow [`ENVIRONMENTS.md`](./ENVIRONMENTS.md) for all environment variables and third-party setup:

### Backend API (`barbing-saloon-api`)
```powershell
cd barbing-saloon-api
Copy-Item .env.example .env
composer install
C:\xampp\php\php.exe artisan key:generate
C:\xampp\php\php.exe artisan migrate --seed
C:\xampp\php\php.exe artisan storage:link
C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
```

### Web Frontend (`barbing-saloon-web`)
```powershell
cd barbing-saloon-web
Copy-Item .env.example .env
npm install
npm run dev
```

### Root Workspace Runners (`package.json`)
```powershell
npm install
npm run dev:api
npm run dev:web
npm run test:responsive
```

---

## 2. Verification & Linting Commands

Run before every commit or deployment:

```powershell
# Backend Style, Static Analysis & Full Pest Suite
cd barbing-saloon-api
C:\xampp\php\php.exe vendor/bin/pint --test
C:\xampp\php\php.exe vendor/bin/phpstan analyse --memory-limit=1G
C:\xampp\php\php.exe artisan routes:audit
C:\xampp\php\php.exe artisan test

# Frontend Tests, Lint & Production Build
cd ..\barbing-saloon-web
npx vitest run
npm run lint
npm run build
```

> **Mandatory Build Cleanup:** `npm run build` in `barbing-saloon-web/` syncs `dist/index.html` into `barbing-saloon-api/public/index.html` (and copies `theme-init.js`). Run `git checkout -- barbing-saloon-api/public/index.html` and delete `barbing-saloon-api/public/theme-init.js` before committing.

---

## 3. Keeping API & UI Contracts Synchronized

1. Whenever routes or request/response shapes change under `barbing-saloon-api/routes/api/v1/`, regenerate OpenAPI and mirror into root `docs/`:
   ```powershell
   cd barbing-saloon-api
   C:\xampp\php\php.exe artisan openapi:generate
   Copy-Item docs/openapi.json ..\docs\openapi.json -Force
   Copy-Item docs/API.md ..\docs\API.md -Force
   ```
2. Follow [`DESIGN-SYSTEM.md`](./DESIGN-SYSTEM.md) and test affected pages across:
   - Mobile `390x844` and Desktop `1440x900`
   - Light and Dark themes (`0px` horizontal overflow, `0` console errors)
   - No duplicate API requests on component mount; clean up all timers and event listeners on unmount.

---

## 4. Production Deployment

Complete step-by-step Railway deploy and host-migration instructions are maintained in [`DEPLOYMENT-AND-MIGRATION.md`](./DEPLOYMENT-AND-MIGRATION.md).
