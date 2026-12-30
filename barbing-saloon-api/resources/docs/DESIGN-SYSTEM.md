# CandyCutz — Design System & UI Token Specification

**Last verified:** 2026-12-22  
**Authoritative Stylesheet:** `barbing-saloon-web/src/assets/css/main.css`  
**Framework:** Vue 3.5 + Tailwind CSS 4 + Pinia  
**Design Philosophy:** Calm, flush-aligned Luxury Grooming craftsmanship in Porcelain Light and True OLED Dark modes.

---

## 1. Authoritative Color Tokens (`main.css`)

Always use the live `--color-*` CSS variables defined in `barbing-saloon-web/src/assets/css/main.css` (never invent stale `--cc-*` or `bg-theme-surface` tokens).

| Token | Light Mode (Porcelain) | Dark Mode (OLED Obsidian) | Usage |
| :--- | :--- | :--- | :--- |
| `--color-bg-primary` | `#FAF9F6` | `#060608` | Page canvas |
| `--color-bg-secondary` | `#FFFFFF` | `#0D0E13` | Cards, panels, modals |
| `--color-bg-tertiary` | `#F4F1EA` | `#161820` | Nested tiles, subtle wells, hover fills |
| `--color-bg-input` | `#FFFFFF` | `#101118` | Inputs, selects, textareas |
| `--color-text-primary` | `#111827` | `#FAFAF8` | Headings, KPI values, body emphasis |
| `--color-text-secondary` | `#4B5563` | `#A1A1AA` | Subtitles, secondary descriptions |
| `--color-text-muted` | `#6B7280` | `#71717A` | Micro labels, hints, metadata |
| `--color-border` | `#E8E5DF` | `rgba(255, 255, 255, 0.11)` | Standard 1px hairline card border |
| `--color-border-subtle` | `rgba(0, 0, 0, 0.06)` | `rgba(255, 255, 255, 0.06)` | Internal card dividers |
| `--color-accent` | `#E67600` | `#FF8800` | Primary CandyCutz amber/gold accent |
| `--color-accent-hover` | `#FF8800` | `#FFA726` | Interactive hover state |
| `--color-success` | `#059669` | `#00DC8A` | Verified, active, completed states |
| `--color-warning` | `#EA580C` | `#FFB000` | Pending, on-leave, attention states |
| `--color-danger` | `#E11D48` | `#FF3B5C` | Errors, no-shows, destructive actions |

---

## 2. Critical `main.css` & Theme Caveats (Do Not Repeat)

1. **Global justified text on `<p>` (`main.css` lines 199–206):**
   - `main.css` applies `text-align: justify; hyphens: auto;` to most `<p>` elements globally.
   - **Rule:** Always apply `style="text-align: left; hyphens: none;"` to short UI subtitles, card helper copy, toast text, and empty-state messages so words never stretch or awkwardly hyphenate on mobile.
2. **Global `filter: none !important` on `.pointer-events-none` (`main.css` lines 376–380):**
   - Putting `pointer-events-none` and `blur-*` on the same decorative orb div strips the blur completely, rendering a hard flat semicircle.
   - **Rule:** Never use `.pointer-events-none` + `blur-*` orbs for card ambient glows. Apply a subtle CSS `radial-gradient(...)` directly on the card container (`style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"`).
3. **Split theme persistence (`src/core/composables/useTheme.js`):**
   - Website pages read `candycutz_website_theme`; dashboard portals read `candycutz_dashboard_theme`.
   - `applyThemeToDom()` sets `data-theme` **and** toggles both `.dark` and `.light` classes on `<html>`. Automated tests and Playwright checks must update the context-specific key and both classes together.

---

## 3. Layout, Alignment & Mobile-First Standards

- **No duplicate outer padding:** `DashboardLayout.vue` already wraps portal content in `p-3 xs:p-4 sm:p-6 lg:p-8` and `mx-auto max-w-7xl`. Portal pages must **not** add nested `px-4 sm:px-6 lg:px-8` wrappers.
- **Single vertical rail (`0px` delta):** Every section inside a dashboard page (hero card, KPI grid, lower cards, form cards) must align flush edge-to-edge with `w-full` and `min-w-0` on every flex/grid child so mobile (`390×844`) produces `0px` horizontal overflow.
- **Calm luxury card surface:**
  - Standard card: `rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm`.
  - Section spacing: `space-y-3.5 sm:space-y-5 lg:space-y-6`.
  - Avoid competing neon outer borders, oversized rounded-3xl shells, giant empty placeholder boxes, and loud gradient text headers.
- **Hero cards:**
  - Lead directly with a concise heading (personalized first-name greeting `Hey, <FirstName>` on user overview dashboards; falling back to `@username` only if `name` is empty).
  - Keep subtitles to 1 concise left-aligned line.
  - Use balanced equal-width controls (`grid grid-cols-2 gap-2.5 sm:flex`) on mobile.
- **KPI cards:**
  - `grid w-full grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4`, each card `h-full min-w-0 p-2.5 sm:p-4`.
  - Muted uppercase truncated label (`text-[10px] sm:text-xs`), tinted semantic icon badge (`h-7 w-7 sm:h-9 sm:w-9 rounded-lg sm:rounded-xl`), bold `tabular-nums` metric value inline with a compact status/delta pill, and a uniform `h-[28px] sm:h-[32px]` bottom micro-widget separated by `border-t border-[var(--color-border-subtle)]` so all cards share identical height (`0px` spread).
- **Number formatting:** Format currency and quantities with `Intl.NumberFormat('en-NG')` and apply `tabular-nums`.

---

## 4. Typography Hierarchy

| Role | Font Family | Size / Weight | Usage |
| :--- | :--- | :--- | :--- |
| **Display / Hero Heading** | `Playfair Display` (`font-display`) | `text-xl sm:text-2xl lg:text-3xl font-semibold` | Hero card greeting / page title |
| **Section Heading** | `Playfair Display` or `Inter` | `text-base sm:text-lg font-semibold` | Card headers |
| **KPI Metric** | `font-display` / `tabular-nums` | `text-2xl sm:text-3xl font-bold leading-none` | Card primary metrics |
| **Body Primary** | `Inter` (`font-sans`) | `text-xs sm:text-sm` | Lists, inputs, descriptions |
| **Micro Label** | `Inter` (`font-sans`) | `text-[10px] sm:text-xs font-semibold uppercase tracking-wider` | KPI titles, form labels |
| **Pills / Chips** | `Inter` (`font-sans`) | `text-[9px] sm:text-[10px] font-semibold tabular-nums` | Deltas, status indicators |

---

## 5. Shared UI Components

- `src/shared/ui/StatusBadge.vue` — Standardized booking, payment, and account statuses.
- `src/shared/ui/DataTable.vue` — Responsive sticky-header table with mobile card fallback.
- `src/shared/ui/ActionDropdown.vue` — Styled light/dark keyboard-accessible dropdowns.
- `src/components/ThemeToggleSwitch.vue` — Unified light/dark switch (Customer header on mobile, Barber Profile page, Admin/SuperAdmin header).
