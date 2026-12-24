#!/usr/bin/env bash
set -euo pipefail
umask 077

APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${APP_ROOT}/.env"
BACKUP_BASE="${BACKUP_DIR:-/c/xampp/nurtala-backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
MYSQLDUMP_BIN="${MYSQLDUMP_BIN:-/c/xampp/mysql/bin/mysqldump.exe}"
TIMESTAMP="$(date -u +%Y%m%d_%H%M%S)"
TARGET_DIR="${BACKUP_BASE}/nurtala_${TIMESTAMP}"
TMP_CNF=""
CREATED_TARGET=0
SUCCESS=0

cleanup() {
    if [[ -n "$TMP_CNF" && -f "$TMP_CNF" ]]; then
        rm -f "$TMP_CNF"
    fi
    if [[ "$SUCCESS" -ne 1 && "$CREATED_TARGET" -eq 1 && -d "$TARGET_DIR" ]]; then
        rm -rf "$TARGET_DIR"
    fi
}
trap cleanup EXIT

fail() {
    echo "[FAIL] $*" >&2
    exit 1
}

[[ -f "$ENV_FILE" ]] || fail "File .env tidak ditemukan di ${APP_ROOT}."
[[ -x "$MYSQLDUMP_BIN" ]] || fail "mysqldump tidak ditemukan atau tidak executable: ${MYSQLDUMP_BIN}"
command -v tar >/dev/null 2>&1 || fail "Command 'tar' tidak ditemukan."
command -v gzip >/dev/null 2>&1 || fail "Command 'gzip' tidak ditemukan."
command -v sha256sum >/dev/null 2>&1 || fail "Command 'sha256sum' tidak ditemukan."
[[ "$RETENTION_DAYS" =~ ^[0-9]+$ ]] || fail "RETENTION_DAYS harus bilangan bulat >= 0."

# Cegah penyimpanan backup di dalam direktori publik aplikasi
case "$BACKUP_BASE" in
    "${APP_ROOT}/public"|"${APP_ROOT}/public/"*)
        fail "BACKUP_DIR tidak boleh berada di dalam public/."
        ;;
esac

read_env_val() {
    local key="$1"
    local raw
    raw="$(awk -v k="$key" '
        index($0, k "=") == 1 {
            val = substr($0, length(k) + 2)
        }
        END { print val }
    ' "$ENV_FILE" | tr -d '\r')"
    if [[ "$raw" =~ ^\"(.*)\"$ ]]; then
        raw="${BASH_REMATCH[1]}"
    elif [[ "$raw" =~ ^\'(.*)\'$ ]]; then
        raw="${BASH_REMATCH[1]}"
    fi
    printf '%s' "$raw"
}

escape_cnf_val() {
    local v="$1"
    v="${v//\\/\\\\}"
    v="${v//\"/\\\"}"
    printf '%s' "$v"
}

DB_CONNECTION="$(read_env_val DB_CONNECTION)"
DB_HOST="$(read_env_val DB_HOST)"
DB_PORT="$(read_env_val DB_PORT)"
DB_DATABASE="$(read_env_val DB_DATABASE)"
DB_USERNAME="$(read_env_val DB_USERNAME)"
DB_PASSWORD="$(read_env_val DB_PASSWORD)"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USERNAME="${DB_USERNAME:-root}"

[[ "$DB_CONNECTION" == "mysql" ]] || fail "Skrip ini khusus DB_CONNECTION=mysql (saat ini: '${DB_CONNECTION}')."
[[ "$DB_DATABASE" =~ ^[a-zA-Z0-9_-]+$ ]] || fail "Nama DB_DATABASE tidak valid."
[[ "$DB_PORT" =~ ^[0-9]+$ ]] || fail "DB_PORT tidak valid."

TMP_CNF="$(mktemp)"
{
    printf '[client]\n'
    printf 'host="%s"\n' "$(escape_cnf_val "$DB_HOST")"
    printf 'port=%s\n' "$DB_PORT"
    printf 'user="%s"\n' "$(escape_cnf_val "$DB_USERNAME")"
    if [[ -n "$DB_PASSWORD" ]]; then
        printf 'password="%s"\n' "$(escape_cnf_val "$DB_PASSWORD")"
    fi
} > "$TMP_CNF"

if command -v cygpath >/dev/null 2>&1; then
    TMP_CNF_ARG="$(cygpath -w "$TMP_CNF")"
else
    TMP_CNF_ARG="$TMP_CNF"
fi

mkdir -p "$TARGET_DIR"
CREATED_TARGET=1

DB_ARCHIVE="${TARGET_DIR}/database.sql.gz"
MEDIA_ARCHIVE="${TARGET_DIR}/media_public.tar.gz"

echo "[INFO] Backup database '${DB_DATABASE}'..."
"$MYSQLDUMP_BIN" \
    --defaults-extra-file="$TMP_CNF_ARG" \
    --single-transaction \
    --routines \
    --triggers \
    --quick \
    --default-character-set=utf8mb4 \
    "$DB_DATABASE" | gzip -9 > "$DB_ARCHIVE"

[[ -s "$DB_ARCHIVE" ]] || fail "File backup database kosong."

MEDIA_STATUS="absent"
if [[ -d "${APP_ROOT}/storage/app/public" ]]; then
    echo "[INFO] Backup media storage/app/public..."
    tar -czf "$MEDIA_ARCHIVE" -C "${APP_ROOT}/storage/app" public
    MEDIA_STATUS="archived"
else
    echo "[WARN] Folder storage/app/public tidak ditemukan; backup media dilewati."
fi

{
    echo "app=NURTALA"
    echo "timestamp_utc=${TIMESTAMP}"
    echo "db_database=${DB_DATABASE}"
    echo "media_status=${MEDIA_STATUS}"
    echo "db_archive_bytes=$(wc -c < "$DB_ARCHIVE" | tr -d ' ')"
    if [[ -f "$MEDIA_ARCHIVE" ]]; then
        echo "media_archive_bytes=$(wc -c < "$MEDIA_ARCHIVE" | tr -d ' ')"
    fi
} > "${TARGET_DIR}/manifest.txt"

(
    cd "$TARGET_DIR"
    if [[ -f "media_public.tar.gz" ]]; then
        sha256sum database.sql.gz media_public.tar.gz manifest.txt > checksums.sha256
    else
        sha256sum database.sql.gz manifest.txt > checksums.sha256
    fi
)

if [[ "$RETENTION_DAYS" -gt 0 ]]; then
    find "$BACKUP_BASE" -mindepth 1 -maxdepth 1 -type d -name 'nurtala_[0-9]*' -mtime "+${RETENTION_DAYS}" -exec rm -rf {} +
fi

SUCCESS=1
echo "[OK] Backup selesai: ${TARGET_DIR}"
ls -lh "$TARGET_DIR"
