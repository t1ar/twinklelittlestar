# Twinkle Little Star: agent context

Reddit-style community app (final project). Communities, posts, nested comments, voting. The team is Indonesian; reply in the language the user writes in. The full team guide is in `PANDUAN-TIM.md` (Indonesian), read it for setup and troubleshooting details.

## Stack

- PHP 8.3+ and **Laravel 13**, Blade views, Laravel Breeze (login/register/profile already installed)
- **Tailwind CSS 3** + `@tailwindcss/forms`, **Alpine.js 3**, Vite. Do **not** add Bootstrap.
- **PostgreSQL** in a Docker container (Laravel Sail service `pgsql`)
- Development runs in **WSL2 Ubuntu + Docker (Laravel Sail)**. Config file is `compose.yaml`.

## Hard rules for running commands

- Run every command in the **WSL Ubuntu** terminal, inside the project folder (`~/projects/twinklelittlestar`).
- Prefix `artisan`, `composer`, and `npm` with Sail: `./vendor/bin/sail artisan ...`, `./vendor/bin/sail composer ...`, `./vendor/bin/sail npm ...`.
- **Never** run `php`, `composer`, or `npm` from Windows (PowerShell, CMD, Laragon) on this project. It writes `Z:\...` paths into `vendor/` and breaks the app.
- Never edit or commit `.env`. `.env.example` is the template and must stay valid for Sail + PostgreSQL.
- Do not commit local changes to `compose.yaml`.
- Database: host `pgsql`, port 5432 inside Docker, database `twinklelittlestar`, user `sail`, password `password`. From the host (DBeaver) use `127.0.0.1` and port 5432 (or `FORWARD_DB_PORT`).
- `sail down -v` deletes the local database. Ask before running it.

## Frontend

- `npm run dev` for live editing, `npm run build` for final assets. A leftover `public/hot` file makes pages unstyled; delete it.
- Write full Tailwind class names. Never build class names dynamically (`text-{{ $color }}-500`).
- Use `{{ }}` for output. Never `{!! !!}` for user data. Every POST form needs `@csrf`; use `@method('DELETE')` or `@method('PUT')` when needed.
- Reuse Breeze components (`x-app-layout`, `x-primary-button`, `x-text-input`, `x-input-label`, `x-input-error`, `x-modal`, `x-dropdown`).

## Backend

- Flow: route (`routes/web.php`) -> controller -> Eloquent model -> Blade view.
- Validate with `$request->validate([...])`. Authorize with the existing pattern: `abort_unless($user->id === $model->user_id || $isMod, 403)`.
- Route names follow `resource.action` (`posts.show`). Communities use the **slug** in URLs, posts use the id.
- Keep `$fillable` in sync with migrations. Eager load relations (`with(...)`) and use `paginate()`.
- PostgreSQL is case-sensitive: use `ILIKE`, not `LIKE`, for search.

## Database

- Change the schema **only through migrations**. Never edit a migration that was already merged; add a new one.
- `->after('column')` has no effect on PostgreSQL.
- Tables: `users` (..., `last_login_ip`, `last_login_user_agent`, `notify_social`, `notify_community`, `notify_mod_queue`), `notifications` (UUID, morphs `notifiable`, jsonb `data`, `read_at`), `communities` (name, slug, description, creator_id, visibility, require_post_approval), `community_user` (role: user or admin), `community_roles` (per-community custom mod roles with 6 boolean permissions & color), `community_role_user`, `community_bans` (reason, nullable expires_at), `community_join_requests` (status, reviewed_by, reviewed_at), `posts` (user_id, community_id, title, body, url, score, status, reviewed_by, reviewed_at, rejection_reason), `post_images` (post_id, path, thumb_path, width, height, size_bytes, position), `comments` (user_id, post_id, parent_id for nesting, body, score), `votes` (polymorphic: votable_id, votable_type, value +1/-1, unique per user and item).

## Models and relations

`User` hasMany posts/comments/communityBans/communityJoinRequests, belongsToMany communities/communityRoles, Notifiable (`notifications`). `Community` belongsTo creator, belongsToMany members (pivot `role`: `user`/`admin`), hasMany posts/roles/bans/joinRequests. `CommunityRole` belongsTo community, belongsToMany users. `CommunityBan` belongsTo community/user/bannedBy. `CommunityJoinRequest` belongsTo community/user/reviewer. `Post` belongsTo user/community/reviewer, hasMany comments/images, morphMany votes. `PostImage` belongsTo post. `Comment` belongsTo user/post/parent, hasMany replies, morphMany votes. `Vote` morphTo votable.

## Status

Done: auth (Breeze + Google OAuth via `laravel/socialite` + local Dev Google Simulator, real Forgot Password email + local Dev Mode banner & `/dev/mailbox`), communities (create, list, show, join, leave, public/private visibility, join requests), Discord-style per-community roles (`user`/`admin` + custom mod roles with 6 granular permissions, kick, temporary/permanent ban & unban, Moderation Hub `/t/{community}/manage`), posts (create, show, delete, approve-first moderation queue, image attachments with WebP conversion + thumbnails + `images:cleanup`), nested comments (create, reply, delete), notifications overhaul (in-app DB notifications + email for critical security alerts, topbar bell dropdown with 60s visibility-aware polling, `/notifications` page with category filters & mute preferences, `notifications:cleanup` command).

Next:
1. **Voting** on posts and comments (`votes` table exists): one vote per user per item, clicking again cancels, the opposite arrow switches the value; keep `score` in sync.
2. **Sorting** on community and home feeds: New (`latest()`), Top (by `score`), Hot (`score / (hours_since_post + 2)^1.5`).
3. Moderation polish: show Delete to moderators in the views, stop a community creator from leaving.
4. Seeders with demo data.
5. Production deployment: separate Dockerfile (multi-stage, build the frontend in the image, no Node on the server), 2 vCPU / 2 GB RAM VPS, `APP_DEBUG=false`, `php artisan migrate --force`. Sail is for development only.

## Production notes (images)

- Persistent volume for `storage/app/public` (images must survive container recreation) and include it in backups.
- Nginx: `client_max_body_size 25M;` and `Cache-Control: public, max-age=31536000, immutable` for hashed `/storage/posts/` assets.
- PHP: `upload_max_filesize = 6M`, `post_max_size = 26M`, `memory_limit = 256M`.

## Definition of done for a change

`sail artisan route:list` shows the routes, `sail npm run build` passes, `sail artisan test` passes, and the flow was tried as a guest, a normal user, and a moderator.