# CandyCutz — Agent Rules

**Authoritative architecture:** [`ARCHITECTURE.md`](./ARCHITECTURE.md) in this repository root.

All autonomous agents and engineers working on this codebase must read `ARCHITECTURE.md` in full before their first action in every session. That document defines the target state; where the codebase disagrees with it, the codebase is wrong.

## Core Rules

1. **Never rewrite working code to match stylistic preference.** Preserve correct business logic (BookingService locking, PaymentService idempotency, PaymentWebhookApiController signature verification, Base*.vue components, mobile `src/`).
2. **Never delete code without a test capturing its behaviour first.**
3. **One phase per session.** Each phase ends with a working, deployable system.
4. **Ask before assuming business rules.** Do not infer policy from archived documentation.
5. **Security fixes are never deferred.** Report immediately.
6. **Report honestly.** If an exit criterion does not pass, say so and say why.
7. **No AI-related references** in code, UI, or commit messages.
8. **No raw secrets** in code. All credentials via environment variables.
9. **One backend, one database, one mobile app.** See `ARCHITECTURE.md` §1.
10. **`/api/v1/*` is the only API mount point.** See `ARCHITECTURE.md` §2.
11. **Mandatory pre-completion retrace & load-hardening check.** Before finishing any task or giving final feedback, retrace every changed file, query, and UI flow to confirm:
    - The build is solid and efficient under load (no redundant polling, no N+1 or duplicate DB queries, no duplicate API calls on mount, clean interval/listener cleanup).
    - Nothing previously built is broken (run relevant Pest/Vitest suites, Pint/PHPStan, `npm run lint`, `npm run build`, and verify affected live pages on mobile `390×844` and desktop `1440×900` in both dark and light modes with `0px` horizontal overflow and `0` console errors).

## Operational Truths

- **Windows PHP 8.5 binary:** Always invoke `C:\xampp\php\php.exe` for Artisan, Pest, Pint, and PHPStan (default `php` on `PATH` may be older).
- **Web build sync cleanup:** `npm run build` in `barbing-saloon-web/` syncs `dist/` into `barbing-saloon-api/public/index.html`; run `git checkout -- barbing-saloon-api/public/index.html` before committing.
- **Railway web deploy:** Deploy `candycutz-web` from `barbing-saloon-web/` using `railway up --service candycutz-web --no-gitignore --detach` (without `--no-gitignore`, Railway ignores `dist/`).
- **Single UI design contract:** Follow [`docs/DESIGN-SYSTEM.md`](./docs/DESIGN-SYSTEM.md) and the live `--color-*` tokens in `barbing-saloon-web/src/assets/css/main.css` (including documented `main.css` justification and `.pointer-events-none` caveats).

## Forbidden Practices

See `ARCHITECTURE.md` §5 (Security) and the original archived `docs/archive/AGENTS.md` for the full forbidden-practices list. Key items:

- Do not create a second backend, database, or mobile project.
- Do not wipe all user tokens on login.
- Do not commit un-hashed passwords or live API secrets.
- Do not leave scratch scripts in application roots.
