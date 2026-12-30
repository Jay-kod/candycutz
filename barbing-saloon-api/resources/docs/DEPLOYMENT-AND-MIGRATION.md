# CandyCutz — Production Deployment & Zero-Loss Migration Guide

This guide documents how CandyCutz is built, deployed on Railway, run via Docker Compose, backed up, and migrated across hosts without losing database records, encrypted fields, or uploaded media.

---

## 1. Live Production Architecture (Railway)

- **Project ID:** `8afff55c-3f4e-4511-9e36-34f6f9d046f6`
- **Environment:** `production` (`ee9f5feb-4c1f-42b7-8981-3df26c9cc48a`)

| Service Name | Image / Dockerfile | Persistent Storage | Exposed URL / Host |
| --- | --- | --- | --- |
| `candycutz-web` | `barbing-saloon-web/Dockerfile` (`nginx:alpine` on `:5173`) | Stateless (`dist/`) | `https://candycutz-web-production-13818471.up.railway.app` |
| `candycutz-api` | `barbing-saloon-api/Dockerfile` (FrankenPHP PHP `8.5`) | Volume `candycutz-api-volume` mounted at `/app/storage/app` | `https://candycutz-api-production-564857d3.up.railway.app` |
| `MySQL` | Official `mysql:9` container | Volume `mysql-volume` mounted at `/var/lib/mysql` | Private Railway internal TCP network (`mysql.railway.internal:3306`) |

### Container Boot Sequence (`barbing-saloon-api/docker/start.sh`)

On every container startup, `start.sh` performs these idempotent operations before starting FrankenPHP:
1. Configures FrankenPHP concurrency (`num_threads 16`, `max_threads 32` by default) and binds `$SERVER_NAME=":${PORT:-10000}"`.
2. Compiles Laravel runtime caches (`config:cache`, `route:cache`, `view:cache`, `event:cache`).
3. Initializes persistent subdirectories under `/app/storage/app/` (`public`, `private`, `receipts`, `backups`), auto-migrates any legacy root media directories into `public/`, seeds default lookbook assets (`docker/seed-storage`), and recreates the `/app/public/storage` symlink.
4. When `RUN_MIGRATIONS=true`, runs `php artisan migrate --force` and `php artisan security:encrypt-existing-records`.
5. When `RUN_QUEUE_WORKER=true`, runs a supervised `php artisan queue:work --sleep=3 --tries=3 --backoff=10 --timeout=90 --max-jobs=500 --max-time=3600 --memory=192` loop.
6. When `RUN_SCHEDULER=true`, runs a supervised `php artisan schedule:work` loop (reminders, unpaid-hold sweeper, no-show detector, automatic backups).

---

## 2. Standard Deployment Workflow

### 2.1 Pre-Deploy Verification Gate
Run from repository root:
```powershell
cd barbing-saloon-api
C:\xampp\php\php.exe vendor/bin/pint --test
C:\xampp\php\php.exe artisan test

cd ..\barbing-saloon-web
npx vitest run
npm run lint
npm run build
```

### 2.2 Clean Up Vite Sync Side-Effects Before Git Commit
`barbing-saloon-web/npm run build` automatically copies built assets into `barbing-saloon-api/public/index.html` and `barbing-saloon-api/public/theme-init.js` for local PHP serving. Always reset those before committing:
```powershell
cd ..
git checkout -- barbing-saloon-api/public/index.html
Remove-Item barbing-saloon-api/public/theme-init.js -ErrorAction SilentlyContinue
```

### 2.3 Deploy to Railway via CLI
Deploy API and Web independently from their respective subdirectories:
```powershell
# 1. Deploy Backend API
cd barbing-saloon-api
railway up --service candycutz-api --detach

# 2. Deploy Web Frontend (--no-gitignore is MANDATORY so dist/ is uploaded)
cd ..\barbing-saloon-web
npm run build
railway up --service candycutz-web --no-gitignore --detach
```

### 2.4 Post-Deploy Smoke Checks
- `GET https://candycutz-api-production-564857d3.up.railway.app/api/v1/health` → `200 OK`
- `GET https://candycutz-web-production-13818471.up.railway.app/` → `200 OK`
- Check **Super Admin → Railway Monitor** to verify active services report `SUCCESS`, probe statuses are green, and there are no startup errors in deployment logs.

---

## 3. Zero-Loss Host / Account Migration Runbook

Follow this exact sequence whenever moving CandyCutz to a new Railway account, VPS, or cloud provider with **zero loss of database records, uploaded images, private receipts, or encrypted secrets**.

### Phase A — Complete Verified Snapshot on Source Host
1. **Capture all source environment variables** (never commit to Git):
   ```powershell
   railway variables -s candycutz-api --json > source-api-env.json
   ```
   Verify you retain the exact `APP_KEY` — without the exact `APP_KEY`, encrypted `User`, `Booking`, `Appointment`, `Payment`, and `CustomerReview` fields cannot be decrypted on the destination host.
2. **Create a consistent logical MySQL dump + SHA-256 checksum**:
   - Export all tables with `--single-transaction --routines --triggers --hex-blob` using TCP connection to source MySQL (`mysqldump`).
   - Record per-table row counts from source (`INFORMATION_SCHEMA.TABLES` / exact `COUNT(*)` across all `59` tables) and generate a SHA-256 checksum of the `.sql` dump.
3. **Archive the entire persistent storage volume (`/app/storage/app`)**:
   - Compress `/app/storage/app` into a `.tar.gz` archive (preserves `public/` gallery/service/profile images, `private/` & `receipts/` proof files, and `backups/`).
   - Verify file count (`366`+ files in live volume) and archive checksum.

### Phase B — Provision Destination Infrastructure
1. Provision MySQL (`9.x` or `8.4+`), `candycutz-api`, persistent volume mounted at `/app/storage/app`, and `candycutz-web`.
2. Configure all environment variables from [`docs/ENVIRONMENTS.md`](./ENVIRONMENTS.md) on the new API service—**preserving `APP_KEY` verbatim** from the source environment and updating:
   - `APP_URL` → new API HTTPS origin
   - `FRONTEND_URL` → new Web HTTPS origin
   - `CORS_ALLOWED_ORIGINS` → new Web HTTPS origin
   - `SANCTUM_STATEFUL_DOMAINS` → new Web hostname (plus port if non-standard)
   - `GOOGLE_REDIRECT_URI` → `<new FRONTEND_URL>/auth/google/callback`
   - `RAILWAY_PROJECT_ID` / `RAILWAY_ENVIRONMENT_ID` / `RAILWAY_API_TOKEN` → new project & token

### Phase C — Update Hardcoded Web Host References (3 Files!)
Before running `npm run build` and deploying `candycutz-web`, update the live API hostname in all **three** frontend locations:
1. [`barbing-saloon-web/.env.production`](../barbing-saloon-web/.env.production) (`VITE_API_BASE_URL=https://<new-api-host>/api`)
2. [`barbing-saloon-web/index.html`](../barbing-saloon-web/index.html) (`<link rel="preconnect">` and `<link rel="dns-prefetch">` hrefs)
3. [`barbing-saloon-web/nginx.conf`](../barbing-saloon-web/nginx.conf) (`proxy_pass` and `Host` header inside `location ^~ /api/` and `location ^~ /storage/`)

### Phase D — Restore Data & Storage Safely
1. **Restore SQL dump into destination MySQL** (verify SHA-256 first, import under `SET FOREIGN_KEY_CHECKS=0`, then verify every table row count matches source `1:1`).
2. **Restore `/app/storage/app` archive** onto the destination volume, fix permissions (`chown -R www-data:www-data /app/storage/app`), and ensure `php artisan storage:link --force` resolves `/app/public/storage -> /app/storage/app/public`.
3. **Verify runtime decryption & integrity on destination API**:
   - Deploy `candycutz-api` and confirm `php artisan migrate --force` reports `Nothing to migrate`.
   - Test login, barber/customer image loads, encrypted user email lookup (blind index), and Super Admin audit chain (`AuditLogger::verifyChain()`).

### Phase E — Cutover External Integrations & Cleanup
1. Update **Google Cloud Console** OAuth 2.0 JavaScript origins & redirect URIs to the new Web domain.
2. Update **Paystack Webhook URL** to `https://<new-api-host>/api/v1/webhooks/paystack`.
3. Update **DNS CNAME / Custom Domain** if applicable, monitor HTTP `200` on `/api/v1/health`, and remove temporary local dump files cleanly.

---

## 4. Self-Hosted Docker Compose Stack

The root [`docker-compose.yml`](../docker-compose.yml) runs five isolated containers:
- `nginx` — TLS / HTTP ingress proxy
- `app` — PHP-FPM / FrankenPHP API container
- `worker` — Dedicated `queue:work` container
- `scheduler` — Dedicated cron/scheduler container
- `redis` — Cache, sessions, and queue backend

Populate root `.env` from [`.env.example`](../.env.example), then start:
```powershell
docker compose up -d --build
```

---

## 5. Disaster Recovery Commands

Execute inside `barbing-saloon-api` (`C:\xampp\php\php.exe` locally or `php` inside container):

```bash
# Create an atomic, tamper-checked DB snapshot
php artisan db:backup

# Restore from the latest snapshot and verify integrity
php artisan db:restore

# Force restore a named snapshot
php artisan db:restore storage/app/backups/<snapshot>.sql --force

# Backfill AES-256-GCM encryption + blind indexes idempotently
php artisan security:encrypt-existing-records

# Verify or repair audit hash chain if an external DB restore occurred
php artisan audit:rechain
```
