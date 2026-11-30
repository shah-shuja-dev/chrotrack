# Working on ChroTrack

Everything here assumes Docker. You do not need PHP, Composer, Node or MariaDB
on the host.

## Get it running

```bash
docker compose up -d
docker compose exec -u www-data app bin/console chrotrack:install -n
docker compose exec -u www-data app bin/console chrotrack:user:create admin you@example.com ROLE_SUPER_ADMIN 'a-strong-password'
```

App on <http://localhost:8420>. Two containers: `app` (PHP 8.2 on Apache) and
`db` (MariaDB 10.11). The app waits on the database healthcheck, so the first
`up` takes a few seconds longer than you expect.

Fill it with something to look at:

```bash
docker compose exec -u www-data app bin/console chrotrack:seed:demo
```

That seeder is scoped to the rows it creates, so it will not touch your admin
user. `--force` reseeds.

## What is mounted and what is not

Compose bind-mounts the directories you actually edit:

```
./src          ./config       ./templates
./translations ./migrations   ./public/build   ./public/theme
```

Edit any of those on the host and the change is live. No rebuild.

`vendor/` and `public/bundles/` deliberately stay inside the image. If you add
a Composer package or a bundle that installs assets, you need a rebuild:

```bash
docker compose build app && docker compose up -d
```

`var/` is a named volume, not a bind mount, because Symfony's cache gets very
unhappy on a Windows bind mount.

## Clearing the cache

Compose runs `APP_ENV=prod`, so Twig and the container are compiled and cached.
Template and config edits will not show up until you clear it:

```bash
docker compose exec -u www-data app bin/console cache:clear --no-warmup
```

Edits to `public/theme/` (CSS, JS, SVG) are served straight off the mount, so
those only need a browser refresh.

Run the command as `-u www-data`. If you clear the cache as root, the files
end up root-owned and Apache can no longer write them, which shows as a blank
500 on the next request. If that happens:

```bash
docker compose exec app chown -R www-data:www-data /var/www/html/var
```

## The asset pipeline, and its one sharp edge

`public/build/` is committed on purpose. The project ships pre-compiled bundles
whose Subresource Integrity hashes live in `public/build/entrypoints.json`.

**If you run `yarn build`, you must commit the regenerated `entrypoints.json`
along with the new bundles.** The hashes are what the browser checks. Rebuild
the assets without updating the manifest and every script and stylesheet on
the site is blocked, with nothing in the server log to tell you why.

The theme layer in `public/theme/` is plain CSS, not SCSS, for the same reason.
It is loaded after the compiled bundles and overrides them, so it never passes
through Encore and cannot invalidate a hash.

## Theme tokens

`public/theme/chrotrack.css` starts with one token block. Light and dark both
resolve from it, which is what stops the two skins drifting apart:

- `--ct-canvas`, `--ct-surface`, `--ct-line` for surfaces
- `--ct-ink`, `--ct-ink-dim`, `--ct-ink-faint` for text
- `--ct-accent` for the one accent, used on the running timer and the primary
  action and nowhere else
- `--ct-r`, `--ct-r-lg` for radii, `--ct-rail-w` for the sidebar

Add a colour by adding a token in both the `[data-bs-theme="dark"]` and
`[data-bs-theme="light"]` blocks. Do not hardcode a hex in a component rule;
it will look fine in whichever skin you had open and wrong in the other.

Two rules worth knowing before you touch the CSS. There is no monospace font
anywhere, including durations and invoice line items, numbers align through
`font-variant-numeric: tabular-nums` instead. And both fonts are self-hosted in
`public/theme/fonts/`, so nothing reaches out to a font CDN at runtime.

## Console commands

All of them run as `docker compose exec -u www-data app bin/console <cmd>`.

| Command | What it does |
|---|---|
| `chrotrack:version` | Prints the version. `--number` gives the integer id |
| `chrotrack:install` | Creates the schema and warms the cache |
| `chrotrack:update` | Runs migrations after a code update |
| `chrotrack:user:create` | `<username> <email> [role] [password]` |
| `chrotrack:user:password` | Resets a password |
| `chrotrack:user:promote` | Grants a role |
| `chrotrack:seed:demo` | Demo data, `--force` to reseed |
| `chrotrack:invoice:create` | Renders an invoice from the CLI |
| `chrotrack:timesheet:stop-all` | Stops every running timer |
| `chrotrack:reload` | Clears and warms the cache |

`bin/console list chrotrack` gives the full set.

## Database

```bash
docker compose exec db mariadb -uchrotrack -pchrotrack chrotrack
```

After changing an entity, generate a migration rather than editing the schema
by hand:

```bash
docker compose exec -u www-data app bin/console doctrine:migrations:diff
docker compose exec -u www-data app bin/console doctrine:migrations:migrate
```

Read the generated file before you run it. Doctrine's diff picks up platform
noise as well as your actual change.

To start over, drop the volumes and reinstall:

```bash
docker compose down -v && docker compose up -d
```

## Tests

The image is built with `composer install --no-dev`, so PHPUnit and PHPStan are
not in it. Install the dev dependencies into the running container first:

```bash
docker compose exec -u www-data app composer install
docker compose exec -u www-data app vendor/bin/phpunit
docker compose exec -u www-data app vendor/bin/phpstan analyse
```

Two test files are currently broken and fail to load. They are left over from
modules that were removed and have not been cleaned up yet, so a full run will
not come back green until they are.

Code style is `.php-cs-fixer.dist.php`:

```bash
docker compose exec -u www-data app vendor/bin/php-cs-fixer fix --dry-run --diff
```

## Layout

```
src/
  Controller/      HTTP entry points
  Entity/          Doctrine entities
  Repository/      queries, including the timesheet and invoice aggregates
  Invoice/         renderers and calculators for the billing module
  Timesheet/       tracking rules, validation and rounding
  Command/         console commands
templates/
  bundles/TablerBundle/   theme overrides, keeps the vendor theme untouched
  invoice/renderer/       invoice Twig templates
public/theme/      the ChroTrack skin: tokens, fonts, icons, waves
migrations/        Doctrine migrations
```

Theme changes belong in `public/theme/` or in the `TablerBundle` override
directory. Editing the vendor theme directly means the next Composer update
silently reverts your work.

## Versioning

`src/Constants.php` holds `VERSION` and `VERSION_ID`, where the id is
`major * 10000 + minor * 100 + patch`. `tests/ConstantsTest.php` checks the two
agree, so bump both together. `VERSION_ID` also drives the asset cache-buster
and the minimum-version gate for plugins, so a bump invalidates browser caches
on the next deploy, which is what you want.

Changes are recorded in [CHANGELOG.md](CHANGELOG.md).

## Commits

One lowercase line, imperative, no prefixes or scopes, around 40 to 70
characters:

```
add worktype filter to timesheet grid
fix sidebar row width, rail toggle and user chip alignment
```

Branch off `main` only when a change spans more than about ten files or looks
risky, as `wip/<topic>`, then squash-merge.
