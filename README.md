# Twinkle

[English](README.en.md) | **Bahasa Indonesia**

Platform diskusi komunitas untuk saling berinteraksi dan mengobrol, membuat voting, serta menyusun tierlist.

---

## Fitur

- **Komunitas**: Komunitas publik & privat, permintaan bergabung (*join requests*), role kustom ala Discord dengan 6 izin granular, hub moderasi komunitas (`/t/{slug}/manage`), aturan kustom, tautan sidebar, flair, avatar, dan banner.
- **Postingan & Feed**: Postingan teks, tautan, dan multi-gambar (konversi WebP otomatis, perbaikan orientasi EXIF, dan thumbnail), antrean moderasi *approve-first*, flair postingan, voting, tierlist, pengurutan **New / Top / Hot**, serta upvote/downvote.
- **Komentar Bersarang**: Balasan berutas (*threaded replies*) dan voting komentar.
- **Pesan & Pemblokiran**: Pesan langsung (*direct messages*) dan obrolan grup komunitas dengan laci mengambang (*floating drawer*) maupun tampilan halaman penuh, serta pemblokiran pengguna.
- **Notifikasi**: Lonceng notifikasi dalam aplikasi dengan polling yang sadar visibilitas, filter kategori, preferensi bisukan (*mute*), dan email peringatan keamanan.
- **Autentikasi & Keamanan**: Autentikasi Laravel Breeze, Google OAuth opsional, Lupa Kata Sandi (dengan Dev Mailbox lokal), moderasi konten otomatis (OpenAI `omni-moderation-latest`), serta Konsol Superadmin Developer (`/dev`) dengan pencatatan audit (*audit logging*).
- **Preferensi UI**: Tema terang/gelap dan preferensi tata letak feed.

## Setup

### Setup Lokal

### Prasyarat

- **Git**
- **Docker Desktop** (dengan integrasi WSL 2 Ubuntu di Windows) atau **Docker Engine + Docker Compose v2** di Linux/macOS
- Terminal **Bash** (di Windows, gunakan **WSL2 Ubuntu** dan simpan repositori di bawah `~/projects/`, **bukan** `/mnt/c/...`)

> **Penting untuk pengguna Windows/WSL2:** Jangan pernah menjalankan `php`, `composer`, atau `npm` langsung dari Windows (PowerShell, CMD, Laragon). Selalu gunakan `./vendor/bin/sail ...` di dalam WSL2 Ubuntu.

### Script Setup (1 Perintah)

```bash
git clone <repo-url> twinklelittlestar
cd twinklelittlestar
./scripts/setup-dev.sh
```

Skrip ini menyalin `.env.example` ke `.env`, mengatur `WWWUSER`/`WWWGROUP`, memasang dependensi Composer melalui Docker jika diperlukan, menjalankan Sail, menunggu PostgreSQL siap, membuat `APP_KEY`, menjalankan migrasi, menautkan `public/storage`, memasang paket npm, dan mem-build aset Vite.

Buka **[http://localhost](http://localhost)** setelah selesai.

### Pengaturan Manual

Jika Anda lebih suka menjalankan setiap langkah sendiri:

```bash
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 install --ignore-platform-reqs
./vendor/bin/sail up -d
./vendor/bin/sail ps                  # tunggu hingga pgsql berstatus "healthy"
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

### Pengaturan VPS

1. Kloning repositori di VPS:

   ```bash
   git clone <repo-url> twinklelittlestar
   cd twinklelittlestar
   ```

2. Buat `.env` dari templat produksi dan hasilkan *secret*:

   ```bash
   cp .env.production.example .env
   echo "APP_KEY=base64:$(openssl rand -base64 32)"
   openssl rand -hex 24   # gunakan ini untuk DB_PASSWORD
   nano .env
   ```

   Minimal, atur:
   - `APP_KEY` dan `DB_PASSWORD` (yang dihasilkan di atas)
   - `APP_URL` (mis. `https://twinkle.example.com`) dan `SITE_ADDRESS` (mis. `twinkle.example.com`, atau `:80` dengan `SESSION_SECURE_COOKIE=false` jika menguji melalui HTTP biasa)
   - Kredensial SMTP `MAIL_*` (untuk Lupa Kata Sandi dan peringatan keamanan)

3. Build dan jalankan stack:

   ```bash
   ./scripts/deploy.sh --no-pull
   ```

4. Daftarkan akun pengguna Anda di situs live, lalu berikan akses superadmin Developer:

   ```bash
   docker compose -f compose.prod.yaml exec app php artisan dev:grant you@example.com
   ```

## Tangkapan Layar

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/login_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/login_light.png">
  <img alt="halaman login" src="./imgs/login_light.png">
</picture>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/post_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/post_light.png">
  <img alt="halaman postingan" src="./imgs/post_light.png">
</picture>

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="./imgs/user_dark.png">
  <source media="(prefers-color-scheme: light)" srcset="./imgs/user_light.png">
  <img alt="halaman pengguna" src="./imgs/user_light.png">
</picture>
