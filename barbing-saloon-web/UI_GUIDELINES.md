# CandyCutz UI & Dashboard Guidelines

**Authoritative specification:** [`../docs/DESIGN-SYSTEM.md`](../docs/DESIGN-SYSTEM.md)  
**Authoritative tokens:** `src/assets/css/main.css` (`--color-*` variables)

This file aligns with `docs/DESIGN-SYSTEM.md` so all portals share one consistent contract.

## Quick Checklist Before Shipping Any UI View

1. **Use live `--color-*` tokens only** (`bg-[var(--color-bg-secondary)]`, `border-[var(--color-border)]`, `text-[var(--color-text-primary)]`, `text-[var(--color-accent)]`). Do not use deprecated `bg-theme-surface`, `border-theme-border`, `text-theme-text`, or `--cc-*` classes.
2. **Avoid duplicate outer padding** — `DashboardLayout.vue` already applies `p-3 xs:p-4 sm:p-6 lg:p-8` and `max-w-7xl mx-auto`.
3. **One flush alignment rail & zero horizontal overflow** — Apply `w-full` and `min-w-0` on grid/flex children; verify `overflow_px === 0` at `390×844`.
4. **Guard against `main.css` global rules:**
   - Short subtitles, hints, and empty states need `style="text-align: left; hyphens: none;"`.
   - Ambient card glows must use CSS `radial-gradient(...)` on the container, never `.pointer-events-none` combined with `blur-*`.
5. **KPI card symmetry:** Use `grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4`, `h-full`, truncated labels, inline `tabular-nums` values (`Intl.NumberFormat('en-NG')`), and uniform `h-[28px] sm:h-[32px]` bottom footers.
6. **Verify both dark & light themes** via `candycutz_dashboard_theme` / `candycutz_website_theme` plus `.dark`/`.light` and `data-theme` on `<html>`.
