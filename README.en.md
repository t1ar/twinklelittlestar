# Twinkle

**English** | [Bahasa Indonesia](README.md)

A community discussion platform, interact and chat with each other, create votes and tierlists. 

---

## Features

- **Communities**: Public & private communities, join requests, custom Discord-style roles with 6 granular permissions, community moderation hub (`/t/{slug}/manage`), custom rules, sidebar links, flairs, avatars, and banners.
- **Posts & Feeds**: Text, link, and multi-image posts (automatic WebP conversion, EXIF orientation fix, and thumbnails), approve-first moderation queue, post flairs, votes, tierlists, **New / Top / Hot** sorting, and upvoting/downvoting.
- **Nested Comments**: Threaded replies and comment voting.
- **Messaging & Blocking**: Direct messages and community group chat with a floating drawer and full-page view, plus user blocking.
- **Notifications**: In-app notification bell with visibility-aware polling, category filters, mute preferences, and security alert emails.
- **Authentication & Safety**: Laravel Breeze auth, optional Google OAuth , Forgot Password (with a local Dev Mailbox), automated content moderation (OpenAI `omni-moderation-latest`), and a Developer Superadmin Console (`/dev`) with audit logging.
- **UI Preferences**: Light/dark themes and feed layout preferences.


## Setup

### Local Dev Ver.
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

### VPS Setup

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

## Screenshots

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/login_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/login_light.png">
  <img alt="login page" src="./imgs/login_light.png">
</picture>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/post_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/post_light.png">
  <img alt="post page" src="./imgs/post_light.png">
</picture>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/user_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/user_light.png">
  <img alt="user page" src="./imgs/user_light.png">
</picture>