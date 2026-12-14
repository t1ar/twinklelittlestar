#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [[ ! -f .env ]]; then
    echo "Error: .env not found in $ROOT_DIR." >&2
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

DB_DATABASE="$(read_env DB_DATABASE twinklelittlestar)"
DB_USERNAME="$(read_env DB_USERNAME twinkle)"
BACKUP_DIR="${BACKUP_DIR:-${ROOT_DIR}/backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-14}"
TS="$(date +%Y%m%d-%H%M%S)"

mkdir -p "$BACKUP_DIR"

DB_FILE="${BACKUP_DIR}/db-${TS}.sql.gz"
MEDIA_FILE="${BACKUP_DIR}/media-${TS}.tar.gz"

echo "==> Backing up PostgreSQL database (${DB_DATABASE})..."
docker compose -f compose.prod.yaml exec -T pgsql \
    pg_dump -U "$DB_USERNAME" "$DB_DATABASE" | gzip -9 > "$DB_FILE"

if [[ ! -s "$DB_FILE" ]]; then
    echo "Error: database backup file is empty: $DB_FILE" >&2
    exit 1
fi

echo "==> Backing up uploaded media (storage/app/public)..."
docker compose -f compose.prod.yaml exec -T app \
    tar -czf - -C /var/www/html/storage/app public > "$MEDIA_FILE"

if [[ ! -s "$MEDIA_FILE" ]]; then
    echo "Error: media backup file is empty: $MEDIA_FILE" >&2
    exit 1
fi

echo "==> Pruning backups older than ${RETENTION_DAYS} days..."
find "$BACKUP_DIR" -type f \( -name 'db-*.sql.gz' -o -name 'media-*.tar.gz' \) -mtime "+${RETENTION_DAYS}" -delete

echo
echo "Backup complete:"
ls -lh "$DB_FILE" "$MEDIA_FILE"
