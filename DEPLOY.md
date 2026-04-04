# Deploying ChroTrack

## Read this first

ChroTrack is a **PHP 8.2 / Symfony application with a MariaDB database and a
persistent filesystem**. That rules out two hosts people usually reach for:

| Host | Works? | Why |
|---|---|---|
| **GitHub Pages** | **No** | Serves static files only. It cannot execute PHP and has no database. There is no configuration that makes this work. |
| **Vercel** | **Not realistically** | No managed database, and PHP only exists via unofficial community runtimes. Symfony needs a writable `var/` for its cache, which a read-only serverless filesystem does not provide. |

Everything below *does* work and has a free tier.

---

## Option 1 — Railway (easiest)

Railway reads the `Dockerfile` and can provision MySQL alongside it.

1. Push the repo to GitHub (already done).
2. Sign in at railway.app with GitHub → **New Project → Deploy from GitHub repo** → pick `chrotrack`.
3. Railway detects the `Dockerfile` and builds. Let the first build finish.
4. **Add the database:** in the project, **New → Database → MySQL**.
5. Open the ChroTrack service → **Variables**:

   ```
   APP_ENV=prod
   APP_SECRET=<32 random hex chars>
   DATABASE_URL=mysql://${{MySQL.MYSQL_USER}}:${{MySQL.MYSQL_PASSWORD}}@${{MySQL.MYSQL_PRIVATE_URL}}/${{MySQL.MYSQL_DATABASE}}?charset=utf8mb4&serverVersion=mariadb-10.11.0
   MAILER_FROM=noreply@yourdomain.tld
   MAILER_URL=null://null
   CORS_ALLOW_ORIGIN=^https://your-app\.up\.railway\.app$
   ```

   Generate the secret with `openssl rand -hex 32`.

6. **Settings → Networking → Generate Domain** for a public URL.
7. Install the schema and create your account:

   ```
   railway run php bin/console chrotrack:install -n
   railway run php bin/console chrotrack:user:create admin you@example.com ROLE_SUPER_ADMIN 'a-strong-password'
   ```

**Caveat:** Railway's free tier is a monthly usage credit, not a permanently
free instance. A low-traffic app fits inside it, but it is not unlimited.

---

## Option 2 — Fly.io (free allowance, real filesystem)

1. Install `flyctl`, then `fly auth login`.
2. From the repo root: `fly launch --no-deploy` — accept the detected Dockerfile,
   decline the Postgres offer (ChroTrack uses MySQL).
3. Database: `fly mysql create`, or attach an external MySQL (Aiven and
   PlanetScale both have free tiers).
4. Secrets:

   ```
   fly secrets set APP_ENV=prod \
     APP_SECRET="$(openssl rand -hex 32)" \
     DATABASE_URL="mysql://user:pass@host:3306/chrotrack?charset=utf8mb4&serverVersion=mariadb-10.11.0" \
     MAILER_URL="null://null"
   ```

5. Give `var/` a volume so it survives restarts:

   ```
   fly volumes create chrotrack_var --size 1
   ```

   and in `fly.toml`:

   ```toml
   [[mounts]]
     source = "chrotrack_var"
     destination = "/var/www/html/var"
   ```

6. `fly deploy`
7. `fly ssh console -C "php bin/console chrotrack:install -n"`

---

## Option 3 — Any VPS with Docker (most control, ~$4-5/mo)

Hetzner, Vultr, DigitalOcean. The compose file in this repo already works.

```bash
git clone https://github.com/shah-shuja-dev/chrotrack.git
cd chrotrack
cp .env.example .env
# edit .env: set a real APP_SECRET, and a strong DB password in BOTH
# .env and docker-compose.yml
docker compose up -d
docker compose exec -u www-data app bin/console chrotrack:install -n
docker compose exec -u www-data app bin/console chrotrack:user:create admin you@example.com ROLE_SUPER_ADMIN 'strong-password'
```

Then put Caddy in front for automatic TLS:

```
chrotrack.yourdomain.tld {
    reverse_proxy localhost:8420
}
```

---

## Before any public deployment

Not optional:

1. **Change `APP_SECRET`.** The compose default is literally
   `dev_only_not_a_production_secret`. It signs session cookies.
2. **Change the database password** in `docker-compose.yml` — it ships as
   `chrotrack`/`chrotrack` for local development only.
3. **Tighten `CORS_ALLOW_ORIGIN`** to your real domain; the default allows localhost.
4. **Configure a real mailer** if password resets matter. `null://null` silently
   discards all mail.
5. **Serve over HTTPS.** Login credentials and session cookies travel in plain
   text otherwise.

## Note on the asset pipeline

`public/build/` is committed deliberately. The project ships pre-compiled assets
whose Subresource Integrity hashes are recorded in `public/build/entrypoints.json`.
If you rebuild them with `yarn build`, you **must** regenerate those hashes or the
browser will block every script and stylesheet on the site.
