# CandyCutz — Environment & Configuration Reference

This document catalogues every environment template and configuration key read across the CandyCutz stack (`barbing-saloon-api/config/*.php`, `docker/start.sh`, `docker-compose.yml`, and `barbing-saloon-web`).

> **Security Rule (`AGENTS.md` §8):** Never commit real `.env` files, API tokens, OAuth client secrets, `APP_KEY` values, or database passwords. Only `.env*.example` and in-memory `.env.testing` templates belong in Git.

---

## 1. Environment Templates Inventory

| Template Path | Target Environment | Purpose |
| --- | --- | --- |
| [`barbing-saloon-api/.env.example`](../barbing-saloon-api/.env.example) | Local Native Development (XAMPP / PHP `8.5`) | Local MySQL, synchronous queue (`QUEUE_CONNECTION=sync`), Vite localhost CORS/Sanctum, local Google OAuth, test Paystack flags |
| [`barbing-saloon-api/.env.docker.example`](../barbing-saloon-api/.env.docker.example) | Production Container (Railway / FrankenPHP) | Production `APP_URL`/`FRONTEND_URL`, MySQL service DNS/Unix or TCP env vars, FrankenPHP thread tuning, `RUN_MIGRATIONS` / worker flags, Railway Monitor |
| [`.env.example`](../.env.example) | Self-Hosted Docker Compose VPS | Configures root [`docker-compose.yml`](../docker-compose.yml) (`nginx`, `app`, `worker`, `scheduler`, `redis`), ports, and optional S3/R2 storage |
| [`barbing-saloon-web/.env.example`](../barbing-saloon-web/.env.example) | Local Frontend Development | Routes Vite `/api` and `/storage` proxies to `BACKEND_URL` (`http://127.0.0.1:8000`) |
| `barbing-saloon-web/.env.production` *(tracked config)* | Production Vite Build | Supplies `VITE_API_BASE_URL` baked into `dist/` during `npm run build` |
| `barbing-saloon-api/.env.testing` *(tracked test env)* | Pest Automated Tests | Uses in-memory SQLite (`:memory:`), array cache/mail, sync queue, deterministic test `APP_KEY` |

---

## 2. Backend API Environment Variables (`barbing-saloon-api`)

### 2.1 Application Core & Timezone

| Variable | Config Key / Reader | Default / Example | Purpose |
| --- | --- | --- | --- |
| `APP_NAME` | `app.name` | `CandyCutz` | Brand title across mailers, tokens, and OpenAPI output |
| `APP_ENV` | `app.env` | `local` / `production` | Controls error detail, HTTPS enforcement, and HSTS |
| `APP_KEY` | `app.key` | `base64:...` | **CRITICAL:** AES-256-GCM encryption key for PII columns, payout bank details, and encrypted DB snapshots |
| `APP_DEBUG` | `app.debug` | `true` / `false` | Must always be `false` in production |
| `APP_URL` | `app.url` | `http://127.0.0.1:8000` | Authoritative backend origin for signed URLs and storage asset URLs |
| `FRONTEND_URL` | `app.frontend_url` | `http://localhost:5173` | **REQUIRED in production:** Target origin for password-reset links (`/reset-password?token=...`), email verification redirects, and Paystack callbacks |
| `APP_TIMEZONE` | `app.timezone` | `Africa/Lagos` | PHP runtime timezone |
| `SHOP_TIMEZONE` | `booking.shop_timezone` | `Africa/Lagos` | Salon wall-clock timezone for opening hours, slot calculation, and daily walk-in sequence resets |

### 2.2 Database & SSL

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `DB_CONNECTION` | `database.default` | `mysql` | Primary driver (`mysql` in local/prod; `sqlite` in `.env.testing`) |
| `DB_URL` | `database.connections.mysql.url` | `null` | Optional single-string DSN (auto-populated by Railway reference if bound) |
| `DB_HOST` | `database.connections.mysql.host` | `127.0.0.1` | Database host (`mysql.railway.internal` on Railway private network) |
| `DB_PORT` | `database.connections.mysql.port` | `3306` | TCP port |
| `DB_DATABASE` | `database.connections.mysql.database` | `candycutz` / `railway` | Schema name |
| `DB_USERNAME` | `database.connections.mysql.username` | `root` | Database user |
| `DB_PASSWORD` | `database.connections.mysql.password` | `""` | Database password |
| `DB_SOCKET` | `database.connections.mysql.unix_socket` | `""` | Optional Unix socket path |
| `DB_CHARSET` | `database.connections.mysql.charset` | `utf8mb4` | Unicode charset |
| `DB_COLLATION` | `database.connections.mysql.collation` | `utf8mb4_unicode_ci` | Collation |
| `DB_FOREIGN_KEYS` | `database.connections.sqlite.foreign_key_constraints` | `true` | Enforces FK constraints when using SQLite |
| `MYSQL_ATTR_SSL_CA` | `database.connections.mysql.options` | `null` | Optional SSL CA path for managed MySQL providers |

### 2.3 Sessions, Cache, Queue & Redis

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `SESSION_DRIVER` | `session.driver` | `file` / `database` | Session persistence (`database` or `redis` recommended in prod) |
| `SESSION_LIFETIME` | `session.lifetime` | `120` | Minutes before idle session expires |
| `CACHE_STORE` | `cache.default` | `file` / `database` / `redis` | Application cache, rate limiters, circuit breakers, and Railway probe cache |
| `QUEUE_CONNECTION` | `queue.default` | `sync` / `database` / `redis` | Async job execution (`database` processed by container background worker) |
| `BROADCAST_CONNECTION` | `broadcasting.default` | `log` | Event broadcasting driver |
| `REDIS_CLIENT` | `database.redis.client` | `phpredis` | PHP extension or `predis` |
| `REDIS_CLUSTER` | `database.redis.options.cluster` | `redis` | Cluster mode |
| `REDIS_URL` | `database.redis.default.url` | `null` | Full Redis connection URL |
| `REDIS_HOST` | `database.redis.default.host` | `127.0.0.1` | Redis host (`redis` in Docker Compose) |
| `REDIS_USERNAME` | `database.redis.default.username` | `null` | Redis ACL username |
| `REDIS_PASSWORD` | `database.redis.default.password` | `null` | Redis password |
| `REDIS_PORT` | `database.redis.default.port` | `6379` | Redis port |
| `REDIS_DB` | `database.redis.default.database` | `0` | Default logical Redis DB |
| `REDIS_CACHE_DB` | `database.redis.cache.database` | `1` | Cache-isolated logical DB |
| `REDIS_PREFIX` | `database.redis.options.prefix` | `candycutz_database_` | Key namespace prefix |

### 2.4 CORS, Sanctum & Account Security

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `CORS_ALLOWED_ORIGINS` | `cors.allowed_origins` | Comma-separated origins | Exact browser origins allowed for credentials/CORS (must include live `candycutz-web` HTTPS URL) |
| `SANCTUM_STATEFUL_DOMAINS` | `sanctum.stateful` | Comma-separated hostnames | Stateful cookie SPA domains (no `https://` scheme; hostnames + optional ports) |
| `SANCTUM_EXPIRATION_MINUTES` | `sanctum.expiration` | `10080` (`7` days) | Base personal access token expiration |
| `SANCTUM_TOKEN_PREFIX` | `sanctum.prefix` | `""` | Optional token prefix for secret scanning |
| `DEMO_LOGIN_ALLOWED` | `auth.demo_login_allowed` | `true` (local) / `false` (prod) | Master environment lock for demo quick-login buttons |
| `CONSENT_ENFORCE` | `consent.enforce` | `false` | When `true`, blocks API actions until required consent versions are accepted |
| `SECURITY_ENFORCE_STEP_UP` | `security.enforce_step_up` | `true` | Requires 2FA / password Step-Up token for high-risk Admin/Super Admin mutations |
| `SECURITY_STEP_UP_TTL` | `security.step_up_ttl_minutes` | `15` | Validity window of `X-Step-Up-Token` |
| `SECURITY_ADMIN_LOCKOUT_ATTEMPTS` | `security.admin_lockout_attempts` | `5` | Consecutive failed admin logins before temporary lockout |
| `SECURITY_ADMIN_LOCKOUT_MINUTES` | `security.admin_lockout_minutes` | `15` | Lockout duration |
| `SECURITY_ADMIN_TOKEN_HOURS` | `security.admin_token_ttl_hours` | `12` | Tighter token TTL for Admin / Super Admin sessions |

### 2.5 Email Delivery (Brevo Primary + SMTP Fallback + Resend)

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `MAIL_MAILER` | `mail.default` | `brevo` / `smtp` / `log` | Active mailer transport |
| `MAIL_URL` | `mail.mailers.smtp.url` | `null` | Optional SMTP DSN |
| `MAIL_HOST` | `mail.mailers.smtp.host` | `smtp-relay.brevo.com` | SMTP relay host |
| `MAIL_PORT` | `mail.mailers.smtp.port` | `587` | SMTP port (`587` TLS / `465` SSL) |
| `MAIL_USERNAME` | `mail.mailers.smtp.username` | `""` | SMTP login |
| `MAIL_PASSWORD` | `mail.mailers.smtp.password` | `""` | SMTP key / password |
| `MAIL_SCHEME` | `mail.mailers.smtp.scheme` | `tls` | Transport encryption scheme |
| `MAIL_EHLO_DOMAIN` | `mail.mailers.smtp.local_domain` | `candycutz.com` | SMTP EHLO domain |
| `MAIL_FROM_ADDRESS` | `mail.from.address` | `noreply@candycutz.com` | Verified sender email |
| `MAIL_FROM_NAME` | `mail.from.name` | `CandyCutz` | Sender display name |
| `MAIL_LOG_CHANNEL` | `mail.mailers.log.channel` | `null` | Dedicated log channel for `MAIL_MAILER=log` |
| `BREVO_API_KEY` | `services.brevo.api_key` | `""` | Transactional Brevo v3 REST API key |
| `BREVO_API_URL` | `services.brevo.api_url` | `https://api.brevo.com/v3/smtp/email` | Brevo HTTP API endpoint |
| `RESEND_API_KEY` | `services.resend.key` | `""` | Optional Resend API key |

> **Brevo Cloud Advantage:** Cloud PaaS hosts frequently block outbound SMTP ports (`25`/`587`), whereas HTTPS `BREVO_API_KEY` over port `443` delivers OTPs, password resets, and booking confirmations reliably without SMTP socket timeouts.

### 2.6 Payments (Paystack, Manual Bank Transfer, Optional Stripe)

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `PAYMENT_GATEWAY` | `payments.default_gateway` | `paystack` | Default gateway (`paystack` \| `manual_transfer` \| `stripe`) |
| `PAYSTACK_PUBLIC_KEY` | `services.paystack.public_key` | `pk_test_...` / `pk_live_...` | Exposed to authenticated checkout client |
| `PAYSTACK_SECRET_KEY` | `services.paystack.secret_key` | `sk_test_...` / `sk_live_...` | Server verification & HMAC-SHA512 webhook verification |
| `PAYSTACK_BASE_URL` | `services.paystack.base_url` | `https://api.paystack.co` | Paystack API root |
| `PAYSTACK_CALLBACK_URL` | `services.paystack.callback_url` | `""` | Optional override callback URL |
| `PAYSTACK_FAKE` | `payments.paystack_fake` | `false` | Enables local mock checkout mode in non-production environments |
| `MANUAL_TRANSFER_BANK` | `payments.manual_transfer.bank_name` | Bank name | Fallback display bank if CMS setting is unset |
| `MANUAL_TRANSFER_ACCOUNT_NAME` | `payments.manual_transfer.account_name` | Account holder | Fallback beneficiary name |
| `MANUAL_TRANSFER_ACCOUNT_NUMBER` | `payments.manual_transfer.account_number` | 10-digit NUBAN | Fallback transfer account number |
| `STRIPE_SECRET_KEY` | `services.stripe.secret` | `""` | Optional Stripe secret key |
| `STRIPE_WEBHOOK_SECRET` | `services.stripe.webhook_secret` | `""` | Optional Stripe webhook signing secret |

### 2.7 OAuth & Social Login

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `GOOGLE_CLIENT_ID` | `services.google.client_id` | `...apps.googleusercontent.com` | Primary Web OAuth 2.0 Client ID |
| `GOOGLE_CLIENT_IDS` | `services.google.client_ids` | Comma-separated Client IDs | Accepted `aud` claims across Web, Android, and iOS Google clients |
| `GOOGLE_CLIENT_SECRET` | `services.google.client_secret` | `GOCSPX-...` | Server-side OAuth code exchange secret |
| `GOOGLE_REDIRECT_URI` | `services.google.redirect` | `<FRONTEND_URL>/auth/google/callback` | Redirect URI matching Google Cloud Console exactly |
| `APPLE_CLIENT_ID` | `services.apple.client_id` | `""` | Optional Sign in with Apple Services ID |
| `APPLE_CLIENT_SECRET` | `services.apple.client_secret` | `""` | Optional Apple client secret |
| `APPLE_KEY_ID` | `services.apple.key_id` | `""` | Apple private key ID |
| `APPLE_TEAM_ID` | `services.apple.team_id` | `""` | Apple developer team ID |
| `APPLE_REDIRECT_URI` | `services.apple.redirect` | `""` | Apple callback URL |

### 2.8 Railway Infrastructure Monitor

| Variable | Config Key | Default / Example | Purpose |
| --- | --- | --- | --- |
| `RAILWAY_API_TOKEN` | `services.railway.api_token` | `""` | Railway Personal/Account API token (or Project token for scoped reads). Stored encrypted if saved via Super Admin settings |
| `RAILWAY_PROJECT_ID` | `services.railway.project_id` | UUID | Target Railway project ID (`8afff55c-3f4e-4511-9e36-34f6f9d046f6`) |
| `RAILWAY_ENVIRONMENT_ID` | `services.railway.environment_id` | UUID | Target Railway environment ID (`ee9f5feb-4c1f-42b7-8981-3df26c9cc48a`) |
| `RAILWAY_GRAPHQL_ENDPOINT` | `services.railway.graphql_endpoint` | `https://backboard.railway.com/graphql/v2` | Railway v2 GraphQL endpoint |
| `RAILWAY_MONTHLY_BUDGET_USD` | `services.railway.monthly_budget_usd` | `5.00` | Monthly spend threshold for budget utilization bar |

### 2.9 Container Runtime (`docker/start.sh`) & Docker Compose

| Variable | Reader | Default | Purpose |
| --- | --- | --- | --- |
| `PORT` | `docker/start.sh` | `10000` (injected by Railway) | Caddy/FrankenPHP listen port |
| `FRANKENPHP_NUM_THREADS` | `docker/start.sh` | `16` | Baseline PHP worker threads |
| `FRANKENPHP_MAX_THREADS` | `docker/start.sh` | `32` | Peak burst threads under load |
| `FRANKENPHP_CONFIG` | `docker/start.sh` | Auto-generated | Overrides raw FrankenPHP thread directive when set explicitly |
| `RUN_MIGRATIONS` | `docker/start.sh` | `true` | Runs `php artisan migrate --force` + `security:encrypt-existing-records` on boot |
| `RUN_SEEDERS` | `docker/start.sh` | `false` | **WARNING:** Only enable `true` for initial database bootstrap on an empty DB |
| `RUN_QUEUE_WORKER` | `docker/start.sh` | `true` | Starts supervised `queue:work` loop inside container |
| `RUN_SCHEDULER` | `docker/start.sh` | `true` | Starts supervised `schedule:work` loop inside container |
| `DB_ROOT_PASSWORD` | `docker-compose.yml` | — | Compose MySQL container root password |
| `HTTP_PORT` / `HTTPS_PORT` | `docker-compose.yml` | `80` / `443` | Host ingress ports in Docker Compose |
| `FILESYSTEM_DISK` | `filesystems.default` | `local` | Active disk (`local`, `public`, or `s3`) |
| `AWS_*` | `filesystems.disks.s3` | — | Optional S3/Cloudflare R2 credentials (`AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_URL`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT`) |

---

## 3. Frontend Web Environment Variables (`barbing-saloon-web`)

| Variable | File | Default / Value | Purpose |
| --- | --- | --- | --- |
| `VITE_API_BASE_URL` | `.env` / `.env.production` | Local: `/api` · Prod: `https://candycutz-api-production-564857d3.up.railway.app/api` | Base URL baked into `dist/` by Vite (`src/core/api/client.js` appends `/v1`) |
| `BACKEND_URL` | `.env` (Vite dev server) | `http://127.0.0.1:8000` | Proxy target used by `vite.config.js` for `/api` and `/storage` in `npm run dev` |
| `VITE_BASE_PATH` | Optional build arg | `/` | SPA base path if hosted in a subdirectory |
| `VITE_APP_NAME` | Optional build arg | `CandyCutz` | Document title / PWA label |

---

## 4. External Provider Setup Checklists

### Google Cloud OAuth 2.0 (Fixes `Error 400: origin_mismatch` / `redirect_uri_mismatch`)
When moving domains or deploying a new `candycutz-web` host:
1. Google Cloud Console → **APIs & Services → Credentials → OAuth 2.0 Client IDs**.
2. Add the exact Web origin (no trailing slash) under **Authorized JavaScript origins**:
   `https://candycutz-web-production-13818471.up.railway.app`
3. Add the exact callback under **Authorized redirect URIs**:
   `https://candycutz-web-production-13818471.up.railway.app/auth/google/callback`
4. Match `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_IDS`, `GOOGLE_CLIENT_SECRET`, and `FRONTEND_URL` on `candycutz-api`.

### Paystack Live / Test Webhooks
1. Set Webhook URL in Paystack Dashboard to:
   `https://candycutz-api-production-564857d3.up.railway.app/api/v1/webhooks/paystack`
2. Ensure `PAYSTACK_SECRET_KEY` on `candycutz-api` matches the key pair used for that webhook (Paystack signs `X-Paystack-Signature` using HMAC-SHA512 of `PAYSTACK_SECRET_KEY`).

### Railway Monitor Token (`RAILWAY_API_TOKEN`)
- **Account / Personal Token** (Railway Dashboard → Account Settings → Tokens) unlocks full **usage metrics, estimated spend/budget, service status, logs, probes, and Step-Up restart/redeploy**.
- Can also be updated encrypted at runtime in **Super Admin → Railway Monitor → Settings** (`POST /api/v1/superadmin/railway/settings`, protected by `step.up`).
