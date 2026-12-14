# Twinkle Little Star

A Reddit-style community discussion platform built with **Laravel 13**, **Blade**, **Tailwind CSS 3**, **Alpine.js 3**, and **PostgreSQL 18**.

---

## Features

- **Communities (`/t/{slug}`)**: Public & private communities, join requests, custom Discord-style roles with 6 granular permissions, community moderation hub (`/t/{slug}/manage`), custom rules, sidebar links, flairs, avatars, and banners.
- **Posts & Feeds**: Text, link, and multi-image posts (automatic WebP conversion, EXIF orientation fix, and thumbnails), approve-first moderation queue, post flairs, **New / Top / Hot** sorting, and upvoting/downvoting.
- **Nested Comments**: Threaded replies and comment voting.
- **Messaging & Blocking (`/messages`)**: Direct messages and community group chat with a floating drawer and full-page view, plus user blocking.
- **Global Search (`/search`)**: PostgreSQL `pg_trgm` fuzzy search across posts, communities, and users with live suggestions.
- **Notifications (`/notifications`)**: In-app notification bell with visibility-aware polling, category filters, mute preferences, and security alert emails.
- **Authentication & Safety**: Laravel Breeze auth, optional Google OAuth (with a local Dev Simulator), Forgot Password (with a local Dev Mailbox), automated content moderation (OpenAI `omni-moderation-latest` with local keyword fallback), and a Developer Superadmin Console (`/dev`) with audit logging.
- **UI Preferences**: Light/dark themes and feed layout preferences.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+ / 8.5, Laravel 13 |
| Frontend | Blade, Tailwind CSS 3 (`@tailwindcss/forms`), Alpine.js 3, Vite |
| Database | PostgreSQL 18 (`pg_trgm` extension) |
| Local Dev | Docker + Laravel Sail (`compose.yaml`) |
| Production | Multi-stage Docker (`serversideup/php:8.5-fpm-nginx`), Caddy 2 (auto HTTPS), `scheduler` container |

---

## Local Development Setup

### Prerequisites

- **Git**
- **Docker Desktop** (with WSL 2 Ubuntu integration on Windows) or **Docker Engine + Docker Compose v2** on Linux/macOS
- A **Bash** terminal (on Windows, use **WSL2 Ubuntu** and keep the repo under `~/projects/`, **not** `/mnt/c/...`)

> **Important for Windows/WSL2 users:** Never run `php`, `composer`, or `npm` directly from Windows (PowerShell, CMD, Laragon). Always use `./vendor/bin/sail ...` inside WSL2 Ubuntu.

### Quick Setup (1 Command)

```bash
git clone <repo-url> twinklelittlestar
cd twinklelittlestar
./scripts/setup-dev.sh
```

The script copies `.env.example` to `.env`, sets `WWWUSER`/`WWWGROUP`, installs Composer dependencies via Docker if needed, starts Sail, waits for PostgreSQL, generates `APP_KEY`, runs migrations, links `public/storage`, installs npm packages, and builds Vite assets.

Open **[http://localhost](http://localhost)** once it finishes.

### Manual Setup

If you prefer running each step yourself:

```bash
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail ps                  # wait until pgsql reports "healthy"
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

### Daily Workflow

Optional shell alias so you can type `sail` instead of `./vendor/bin/sail`:

```bash
echo "alias sail='./vendor/bin/sail'" >> ~/.bashrc && source ~/.bashrc
```

| Task | Command |
|---|---|
| Start / stop containers | `sail up -d` / `sail down` |
| Live-reload CSS & JS while editing | `sail npm run dev` |
| Build final assets | `sail npm run build` |
| Fix unstyled page after stopping `dev` | `rm -f public/hot && sail npm run build` |
| Run test suite | `sail artisan test` |
| List routes | `sail artisan route:list` |
| Grant `/dev` superadmin locally | `sail artisan dev:grant <email-or-username>` |

**Local dev helpers:**
- **Dev Mailbox**: When `APP_ENV=local` and `MAIL_MAILER=log`, password reset and security emails are captured at `/dev/mailbox`.
- **Google Sign-In Simulator**: Leave `GOOGLE_CLIENT_ID` blank in `.env` to use the local simulator at `/auth/google/dev`.
- **Port conflicts**: If ports `80` or `5432` are already in use, set `APP_PORT=8080`, `APP_URL=http://localhost:8080`, and `FORWARD_DB_PORT=5433` in `.env`, then run `sail down && sail up -d`.

For the full Indonesian team guide and troubleshooting reference, see [PANDUAN-TIM.md](PANDUAN-TIM.md).

---

## Production Deployment (VPS)

The production stack in `compose.prod.yaml` is tuned for a **2 vCPU / 2 GB RAM VPS** and runs four containers on an internal Docker network:

```text
Internet (:80 / :443)
  └── caddy (Caddy 2 — automatic HTTPS, compression, immutable asset caching)
        └── app:8080 (Nginx + PHP-FPM 8.5 + OPcache, runs migrate/storage:link/optimize on boot)
        └── scheduler (php artisan schedule:work — daily cleanup jobs)
              └── pgsql (PostgreSQL 18 — never exposed to the internet)
```

### 1. VPS Prerequisites

- Ubuntu/Debian VPS with **Docker Engine** and the **Docker Compose v2** plugin (`docker compose version`)
- A domain name with an **A / AAAA** DNS record pointing to your VPS IP
- Firewall allowing ports **22** (SSH), **80** (HTTP), and **443** (HTTPS/HTTP3)
- **Recommended on 2 GB RAM VPS — add a 2 GB swap file** so Composer/Vite builds never run out of memory:

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

### 2. First-Time VPS Setup

1. Clone the repository on the VPS:

   ```bash
   git clone <repo-url> twinklelittlestar
   cd twinklelittlestar
   ```

2. Create `.env` from the production template and generate secrets:

   ```bash
   cp .env.production.example .env
   echo "APP_KEY=base64:$(openssl rand -base64 32)"
   openssl rand -hex 24   # use this for DB_PASSWORD
   nano .env
   ```

   At minimum, set:
   - `APP_KEY` and `DB_PASSWORD` (generated above)
   - `APP_URL` (e.g. `https://twinkle.example.com`) and `SITE_ADDRESS` (e.g. `twinkle.example.com`, or `:80` with `SESSION_SECURE_COOKIE=false` if testing over plain HTTP)
   - `MAIL_*` SMTP credentials (for Forgot Password and security alerts)

3. Build and start the stack:

   ```bash
   ./scripts/deploy.sh --no-pull
   ```

4. Register your user account on the live site, then grant Developer superadmin access:

   ```bash
   docker compose -f compose.prod.yaml exec app php artisan dev:grant you@example.com
   ```

### 3. Deploying Updates

Whenever new commits are pushed to your branch:

```bash
./scripts/deploy.sh
```

This pulls fast-forward changes, rebuilds the production image, restarts the stack, waits for the `/up` healthcheck, and prunes dangling images.

### 4. Optional Integrations

- **SMTP Email**: Configured via `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp` (STARTTLS on port `587`, or `smtps` for implicit SSL/TLS on port `465`), `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. Works with Helipod Email, Gmail App Passwords, Brevo, Resend SMTP, or Mailgun.
- **Google OAuth**: Create OAuth credentials in Google Cloud Console with authorized redirect URI `https://<your-domain>/auth/google/callback`, then set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in `.env`.
- **AI Content Moderation**: Set `OPENAI_API_KEY` in `.env` to enable `omni-moderation-latest` scanning on posts/comments/images. Leave blank to use the local keyword filter (`CONTENT_MODERATION_BLOCKED_KEYWORDS`).

### 5. Automated Maintenance, Backups & Restore

The `scheduler` container automatically runs:
- `notifications:cleanup` daily at **03:00**
- `images:cleanup` daily at **03:30**

#### Backups

Run a full backup (PostgreSQL dump + `storage/app/public` media archive, 14-day retention by default) into `./backups/`:

```bash
./scripts/backup.sh
```

To run nightly at 02:30 via host `crontab -e`:

```cron
30 2 * * * /path/to/twinklelittlestar/scripts/backup.sh >> /var/log/twinkle-backup.log 2>&1
```

#### Restore

```bash
# Restore PostgreSQL dump (into a fresh/empty database)
gunzip -c backups/db-YYYYMMDD-HHMMSS.sql.gz | docker compose -f compose.prod.yaml exec -T pgsql psql -U twinkle twinklelittlestar

# Restore uploaded media
docker compose -f compose.prod.yaml exec -T app tar -xzf - -C /var/www/html/storage/app < backups/media-YYYYMMDD-HHMMSS.tar.gz
```

### 6. Useful Production Commands

| Task | Command |
|---|---|
| Service status | `docker compose -f compose.prod.yaml ps` |
| Follow app / Caddy logs | `docker compose -f compose.prod.yaml logs -f app caddy` |
| Run Artisan command | `docker compose -f compose.prod.yaml exec app php artisan <cmd>` |
| Open Postgres shell | `docker compose -f compose.prod.yaml exec pgsql psql -U twinkle twinklelittlestar` |
| Grant / revoke / list `/dev` admins | `docker compose -f compose.prod.yaml exec app php artisan dev:grant\|dev:revoke\|dev:list` |
