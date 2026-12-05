# CandyCutz Project Context

**Status:** Phase 0 verified document. Facts below are confirmed from the current codebase unless explicitly marked as requiring business confirmation.
**Last verified:** 2026-09-17 against the live working tree.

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

The `KeffiOperationsSeeder` stores coordinates as latitude `8.84710000`, longitude `7.87360000`.

> **REQUIRES BUSINESS CONFIRMATION:** The remediation requirements specify `8.8486, 7.8736`. This ~150m discrepancy must be confirmed against the physical shop location before updating.

## Operating Hours

Default schedule per barber (from `WorkingHourSeeder`):
- **Monday – Saturday:** 08:00 – 19:00
- **Sunday:** Closed

Source: `barbing-saloon-api/database/seeders/WorkingHourSeeder.php`.

## Home-Service Zones

Three grouped zones from `KeffiOperationsSeeder`:

1. **Keffi Central Zone:** BCG, Angwan Kare, Main Market, Total Filling Station corridor
2. **University Axis Zone:** NSUK Main Campus, High Court, Pyanku, GRA
3. **Outskirts Zone:** Akwanga Road Axis, Gidan Zakara, Keffi Bypass corridor

Source: `barbing-saloon-api/database/seeders/KeffiOperationsSeeder.php`.

## Roles

Four roles defined in `UserRole` enum:

| Role | Access |
|------|--------|
| `customer` | Book appointments, view history, manage profile, upload receipts |
| `barber` | View/manage chair appointments, walk-ins, blocked periods, schedule |
| `admin` | CMS, services, gallery, testimonials, blog, verification, reports |
| `super_admin` | Elevated admin — currently bypasses all authorization checks without audit |

Source: `barbing-saloon-api/app/Core/Enums/UserRole.php`, route files, controllers.

## Deployables

| Deployable | Technology | Directory |
|-----------|------------|-----------|
| `barbing-saloon-api` | Laravel 12, PHP 8.5, MySQL, Redis | `barbing-saloon-api/` |
| `barbing-saloon-web` | Vue 3, Vite, Pinia, Tailwind CSS | `barbing-saloon-web/` |
| Standalone mobile project | Expo, React Native, TypeScript, TanStack Query, Zustand | `MOBILE/` |

Infrastructure: `docker-compose.yml` defines Nginx, PHP-FPM, queue worker, scheduler, MySQL, and Redis services.

---

---

## Remediation Status — Verified State

Every item below is verified by an automated command per `ARCHITECTURE.md` §0:

### 1. Password Exposure (RESOLVED)
`User` model declares `$hidden = ['password', 'remember_token', 'provider_id']`.
- **Command:** `php artisan test --filter=AuthTest` (exits 0)

### 2. Global `strip_tags()` Middleware (RESOLVED)
`SanitizeInput` middleware removed from the global pipeline. Rich text in TipTap editor preserves markup.
- **Command:** `php artisan test` (exits 0)

### 3. CORS Hardcoded IPs (RESOLVED)
CORS configured via `CORS_ALLOWED_ORIGINS` environment variable without hardcoded private IPs.
- **File:** `config/cors.php`

### 4. Token Lifetime (RESOLVED)
Sanctum token expiration configured (30 days customer, 12 hours admin).
- **File:** `config/sanctum.php`

### 5. Mass Assignment Privileges (RESOLVED)
`role`, `status`, `is_active` removed from `User::$fillable`. Role modifications gated by domain actions.
- **Command:** `php artisan test --filter=AuthTest` (exits 0)

### 6. Upload Security & Receipts Storage (RESOLVED)
Receipts uploaded to private storage disk, served through signed and authorized routes.
- **Command:** `php artisan test --filter=PaymentTest` (exits 0)

### 7. Dependency Security (RESOLVED)
`spatie/laravel-permission` uninstalled. Zero composer security advisories.
- **Command:** `composer audit` in `barbing-saloon-api` (exits 0)

### 8. API Surface Harmonization (RESOLVED)
Single `/api/v1/*` mount point. Legacy routes deprecated.
- **Command:** `php artisan route:list --path=api/v1` (exits 0)

### 9. Database Migrations (RESOLVED)
All migrations squashed into `0001_01_01_000000_create_base_schema.php` plus integrity constraints.
- **Command:** `php artisan test --filter=AllFactoriesTest` (exits 0)

### 10. Automated Test Harness & Linters (RESOLVED)
- **Backend Tests:** `php artisan test` exits 0 (47 tests, 88 assertions)
- **Backend Code Style:** `./vendor/bin/pint --test` exits 0
- **Backend Static Analysis:** `./vendor/bin/phpstan analyse` exits 0 at level 6
- **Web Lint & Type Check:** `npm run lint` in `barbing-saloon-web` exits 0
- **Web Unit Tests:** `npm run test:unit -- --run` in `barbing-saloon-web` exits 0 (3 tests)
- **Web Production Build:** `npm run build` in `barbing-saloon-web` exits 0
- **Mobile Type Check:** `npx tsc --noEmit` in `MOBILE/` exits 0

## Web Motion Layer

The motion layer is implemented in the Vue 3 web client using CSS and local Vue directives; it adds no runtime dependency. Pointer effects run only on fine hover pointers and are disabled for `prefers-reduced-motion`. Scroll reveals are visible by default and become pending only after JavaScript successfully initializes.

- **Magnetic CTA:** `v-magnetic` from `barbing-saloon-web/src/core/motion/directives.js`. Defaults are an 80px radius and 24px/10px translation caps. The pull tracks pointer offset proportionally and eases back outside the radius, keeping the CTA clickable. Pass `{ radius, maxX, maxY }` to tune it; use `v-magnetic="false"` or remove the directive to disable.
- **Spotlight card:** `v-spotlight` tracks `--mx`/`--my` and adds a subtle accent border/radial highlight. Use `v-spotlight="false"` or remove the directive to disable.
- **Tilt card:** `v-tilt` defaults to 5deg/3deg. Pass `{ maxX, maxY }` to tune it; use `v-tilt="false"` or remove the directive to disable.
- **Scroll reveal:** `useScrollReveal()` observes `[data-reveal]` elements once, with optional `data-reveal-delay="150"` milliseconds. Remove the attribute to disable reveal for an element; without JavaScript, content remains visible.
- **Header and parallax:** the public header shrinks as its scroll state changes. Parallax is limited to hero decoration and the portal constellation. Remove the header’s `public-nav-shell--scrolled` binding or the `data-scroll-parallax` attribute to disable the corresponding effect.
- **Hover feedback:** add `motion-feedback` to a public interactive control or card. Remove the class to disable the shared lift/press treatment. Focus-visible indicators remain available.
- **Dropdowns:** `ActionDropdown.vue` provides click-away, Escape, arrow/Home/End navigation, ARIA menu semantics, and trigger focus restoration. Remove the transition wrapper/classes to disable animation without removing keyboard behavior.
- **Smooth scrolling:** native CSS and Vue Router anchor scrolling are used; scroll margins account for the fixed public header. Set `scroll-behavior: auto` in `main.css` and remove smooth hash behavior from the router to disable.
- **Back to top:** the shared `BackToTop.vue` appears after 400px. Remove its `BackToTop` entry from `App.vue` to disable the control.
- **Custom cursor:** intentionally omitted for the responsive installable PWA and its touch use.

Manual checks: verify pointer effects on desktop and that touch does not trigger them; repeat with reduced motion enabled; navigate between public routes and confirm reveals and controls continue working without duplicate listeners. Check anchors under the fixed header, dropdown keyboard/focus behavior, and the back-to-top button on both page and dashboard scroll containers.
