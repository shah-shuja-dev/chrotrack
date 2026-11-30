<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/cover-dark.png">
  <source media="(prefers-color-scheme: light)" srcset="docs/cover-light.png">
  <img src="docs/cover-dark.png" alt="ChroTrack">
</picture>

# ChroTrack

Self-hosted time tracking and invoicing. You run a timer against a project, the
hours land on a timesheet, and at the end of the month you turn the unbilled
ones into an invoice. That is the whole product.

It is a PHP 8.2 / Symfony app with a MariaDB database. It runs on your own
server, there is no hosted plan, and it does not call home. Everything stays in
your database.

I built it because the tools in this space either charge per seat for a timer
and a table, or they ship forty modules when I wanted four. ChroTrack is the
four: time, projects, customers, billing.

## Walkthrough

**[Watch the walkthrough](https://www.loom.com/share/64df12de223343cc82c49fd680d5e538)** - a quick tour of the app.

## What it does

- **Timers and timesheets.** Start a timer from the top bar, or enter time by
  hand after the fact. Edit, filter and approve entries.
- **Projects and customers.** Hourly rates, budgets and a per-project view of
  where the time went.
- **Worktypes.** Tag what the time was actually spent on, separate from which
  project it was billed to.
- **Billing.** Pick a customer and a date range, pull in the unbilled entries,
  and render an invoice from a Twig template you control.
- **Users, teams and roles.** Permissions are per-role, and teams scope who
  sees which customer.
- **Light and dark.** Both are first class, and the switch is in the top bar.

## Run it

You need Docker. That is the only dependency.

```bash
git clone https://github.com/shah-shuja-dev/chrotrack.git
cd chrotrack
docker compose up -d
```

The compose file ships working defaults, so there is nothing to configure for a
local run. Wait for the database healthcheck, then install the schema and
create your account:

```bash
docker compose exec -u www-data app bin/console chrotrack:install -n
docker compose exec -u www-data app bin/console chrotrack:user:create admin you@example.com ROLE_SUPER_ADMIN 'a-strong-password'
```

Open <http://localhost:8420> and log in as `admin`.

Those defaults are for your laptop only. The compose file has a throwaway
`APP_SECRET` and a `chrotrack`/`chrotrack` database password, both of which you
must change before putting this anywhere public. [DEPLOY.md](DEPLOY.md) covers
that and walks through Railway, Fly.io and a plain Docker VPS.

### Want data to look at

An empty install is hard to judge. This fills it with a few months of
plausible customers, projects, timesheets and invoices:

```bash
docker compose exec -u www-data app bin/console chrotrack:seed:demo
```

It only touches the records it creates, so your admin account survives. Run it
again with `--force` to reseed.

## Screenshots

Everything below is the app running on the seeded data.

| | |
|---|---|
| ![Dashboard](docs/shots/dashboard-dark.png) | ![Timesheet](docs/shots/my-times-dark.png) |
| Dashboard, dark | Timesheet, dark |
| ![Dashboard](docs/shots/dashboard-light.png) | ![Invoice](docs/shots/invoice.png) |
| Dashboard, light | Rendered invoice |

## Built with

Symfony 6, Doctrine, MariaDB 10.11, Twig and Tabler, bundled with Webpack
Encore. Satoshi and Open Sans are self-hosted, so no font CDN is contacted at
runtime. Charts are Chart.js, invoices render through mPDF, and the icons are
an inline SVG set rather than a webfont.

## Working on it

[DEVELOPMENT.md](DEVELOPMENT.md) covers the local setup, how the bind mounts
work, the asset pipeline and its one sharp edge, the console commands and how
to run the tests.
