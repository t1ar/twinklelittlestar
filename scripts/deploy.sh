#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

NO_PULL=0
for arg in "$@"; do
    case "$arg" in
        --no-pull) NO_PULL=1 ;;
        -h|--help)
            echo "Usage: ./scripts/deploy.sh [--no-pull]"
            echo "  --no-pull   Skip 'git pull --ff-only' (useful on initial deploy)"
            exit 0
            ;;
        *)
            echo "Unknown option: $arg" >&2
            exit 1
            ;;
    esac
done

if ! docker compose version >/dev/null 2>&1; then
    echo "Error: 'docker compose' plugin is not available." >&2
    exit 1
fi

if [[ ! -f .env ]]; then
    echo "Error: .env not found." >&2
    echo "Create it first: cp .env.production.example .env && nano .env" >&2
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

APP_KEY_VAL="$(read_env APP_KEY "")"
DB_PASSWORD_VAL="$(read_env DB_PASSWORD "")"
SITE_ADDRESS_VAL="$(read_env SITE_ADDRESS "")"
APP_ENV_VAL="$(read_env APP_ENV "")"
APP_DEBUG_VAL="$(read_env APP_DEBUG "")"
APP_URL_VAL="$(read_env APP_URL "https://${SITE_ADDRESS_VAL}")"

missing=0
if [[ -z "$APP_KEY_VAL" ]]; then
    echo "Error: APP_KEY is empty in .env. Generate with:" >&2
    echo '  echo "base64:$(openssl rand -base64 32)"' >&2
    missing=1
fi
if [[ -z "$DB_PASSWORD_VAL" ]]; then
    echo "Error: DB_PASSWORD is empty in .env. Generate with:" >&2
    echo '  openssl rand -hex 24' >&2
    missing=1
fi
if [[ -z "$SITE_ADDRESS_VAL" ]]; then
    echo "Error: SITE_ADDRESS is empty in .env (set your domain or :80)." >&2
    missing=1
fi
if [[ "$missing" -ne 0 ]]; then
    exit 1
fi

if [[ "$APP_ENV_VAL" != "production" ]]; then
    echo "Warning: APP_ENV is '${APP_ENV_VAL}' (expected 'production')." >&2
fi
if [[ "$APP_DEBUG_VAL" == "true" ]]; then
    echo "Warning: APP_DEBUG is 'true' (should be 'false' in production)." >&2
fi

if [[ "$NO_PULL" -eq 0 ]]; then
    echo "==> Pulling latest changes..."
    git pull --ff-only
fi

echo "==> Building production image..."
docker compose -f compose.prod.yaml build

echo "==> Starting production containers..."
docker compose -f compose.prod.yaml up -d --remove-orphans

APP_CID="$(docker compose -f compose.prod.yaml ps -q app)"
if [[ -z "$APP_CID" ]]; then
    echo "Error: app container failed to start." >&2
    exit 1
fi

echo "==> Waiting for app container healthcheck..."
healthy=0
for _ in $(seq 1 45); do
    status="$(docker inspect --format '{{.State.Health.Status}}' "$APP_CID" 2>/dev/null || echo "starting")"
    if [[ "$status" == "healthy" ]]; then
        healthy=1
        break
    fi
    if [[ "$status" == "unhealthy" ]]; then
        break
    fi
    sleep 2
done

if [[ "$healthy" -ne 1 ]]; then
    echo "Error: app container did not become healthy." >&2
    docker compose -f compose.prod.yaml logs --tail=60 app >&2 || true
    exit 1
fi

echo "==> Pruning dangling Docker images..."
docker image prune -f >/dev/null 2>&1 || true

echo
docker compose -f compose.prod.yaml ps
echo
echo "Deployment complete: ${APP_URL_VAL}"
