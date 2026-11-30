# Changelog

Versions are ChroTrack's own, starting at 1.0.0. The version lives in
`src/Constants.php` as `VERSION` and `VERSION_ID`.

## 1.0.0 - 2026-11-30

First release.

### The product

- Time tracking: running timers, manual entry, timesheet editing, filtering
  and approvals
- Projects and customers, with hourly rates and per-project budgets
- Worktypes, so what the time was spent on is tracked separately from what it
  is billed to
- Billing: pull unbilled entries for a customer and date range and render an
  invoice from a Twig template, with the template engine kept intact
- Users, teams and per-role permissions
- Dashboard with a seven-day breakdown, unbilled totals and budget progress

### Interface

- New light and dark theme, both driven from a single token set so the two
  skins cannot drift
- Collapsible sidebar rail, themed top bar and breadcrumbs
- Satoshi and Open Sans, self-hosted, with no font CDN contacted at runtime
- Icons are an inline SVG set rather than an icon webfont
- No monospace font anywhere; numeric columns align with tabular numerals
- Honours `prefers-reduced-motion` and `prefers-reduced-transparency`

### Removed

- Calendar, export, reporting, employment contracts and weekly-hours modules,
  with their routes, entities, permissions, translations and menu entries
- All outbound calls to upstream-controlled hosts, including update checks and
  version pings

### Tooling

- Docker Compose for local development, with source directories bind-mounted
  so edits land without a rebuild
- `chrotrack:seed:demo` generates realistic customers, projects, timesheets
  and invoices, scoped so it leaves existing accounts alone
- Deployment guide for Railway, Fly.io and a plain Docker VPS
