#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f composer.json || ! -f compose.yaml ]]; then
    echo "Error: run this script from inside the twinklelittlestar repository." >&2
    exit 1
fi

case "$ROOT_DIR" in
    /mnt/[a-zA-Z]/*)
        echo "Warning: project is on a Windows-mounted path ($ROOT_DIR)."
        echo "For fast Docker/WSL2 performance, move it under ~/projects/."
        echo
        ;;
esac

if ! command -v docker >/dev/null 2>&1; then
    echo "Error: docker is not installed or not in PATH." >&2
    exit 1
fi

if ! docker info >/dev/null 2>&1; then
    echo "Error: Docker daemon is not running (or not reachable from WSL)." >&2
    echo "Tip: Start Docker Desktop first. On Windows/WSL2, also check Docker Desktop" >&2
    echo "     Settings -> Resources -> WSL integration and enable this Ubuntu distro." >&2
    exit 1
fi

read_env() {
    local key="$1"
    local default="${2:-}"
    local line
    line="$(grep -E "^${key}=" .env 2>/dev/null | tail -n 1 || true)"
    if [[ -z "$line" ]]; then
        printf '%s' "$default"
        return
    fi
    local val="${line#*=}"
    val="${val%$'\r'}"
    val="${val#\"}"
    val="${val%\"}"
    val="${val#\'}"
    val="${val%\'}"
    printf '%s' "${val:-$default}"
}

if [[ ! -f .env ]]; then
    echo "==> Creating .env from .env.example..."
    cp .env.example .env

    uid="$(id -u)"
    gid="$(id -g)"
    sed -i -E "s/^WWWUSER=.*/WWWUSER=${uid}/" .env
    sed -i -E "s/^WWWGROUP=.*/WWWGROUP=${gid}/" .env
fi

rm -f public/hot

if [[ ! -x ./vendor/bin/sail ]]; then
    echo "==> Installing Composer dependencies via Docker..."
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "${ROOT_DIR}:/app" \
        -w /app \
        composer:2 install --ignore-platform-reqs
fi

echo "==> Starting Laravel Sail containers..."
if ! ./vendor/bin/sail up -d; then
    echo >&2
    echo "Error: Failed to build or start Laravel Sail containers." >&2
    echo "Tip: If the build failed on a DNS/curl step (e.g. 'Could not resolve host' or exit code 127)," >&2
    echo "     add '\"dns\": [\"1.1.1.1\", \"8.8.8.8\"]' in Docker Desktop -> Settings -> Docker Engine" >&2
    echo "     (or set your Windows/VM IPv4 DNS to 1.1.1.1 / 8.8.8.8), then apply & restart." >&2
    echo "     Run './vendor/bin/sail build --progress=plain' to inspect the full build output." >&2
    exit 1
fi

DB_USERNAME="$(read_env DB_USERNAME sail)"
DB_DATABASE="$(read_env DB_DATABASE twinklelittlestar)"
APP_PORT="$(read_env APP_PORT 80)"

echo "==> Waiting for PostgreSQL (${DB_DATABASE}) to be ready..."
ready=0
for _ in $(seq 1 30); do
    if ./vendor/bin/sail exec -T pgsql pg_isready -q -U "$DB_USERNAME" -d "$DB_DATABASE" >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 2
done

if [[ "$ready" -ne 1 ]]; then
    echo "Error: PostgreSQL did not become ready within 60 seconds." >&2
    ./vendor/bin/sail logs --tail=30 pgsql >&2 || true
    exit 1
fi

APP_KEY_VAL="$(read_env APP_KEY "")"
if [[ -z "$APP_KEY_VAL" ]]; then
    echo "==> Generating APP_KEY..."
    ./vendor/bin/sail artisan key:generate
fi

echo "==> Running database migrations & linking storage..."
./vendor/bin/sail artisan migrate --force
./vendor/bin/sail artisan storage:link || true

echo "==> Installing frontend dependencies & building assets..."
./vendor/bin/sail npm install
./vendor/bin/sail npm run build

if [[ "$APP_PORT" == "80" ]]; then
    LOCAL_URL="http://localhost"
else
    LOCAL_URL="http://localhost:${APP_PORT}"
fi

echo
echo "Setup complete! Open: ${LOCAL_URL}"
echo
echo "Useful commands:"
echo "  ./vendor/bin/sail npm run dev     # Vite HMR while editing UI"
echo "  ./vendor/bin/sail artisan test    # Run test suite"
echo "  ./vendor/bin/sail artisan dev:grant <email>  # Grant /dev superadmin"
echo "  Dev mailbox (MAIL_MAILER=log): ${LOCAL_URL}/dev/mailbox"
