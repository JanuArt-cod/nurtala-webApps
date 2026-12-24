#!/usr/bin/env bash
set -euo pipefail
umask 077

APP_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ENV_FILE="${APP_ROOT}/.env"
BACKUP_BASE="${BACKUP_DIR:-/c/xampp/nurtala-backups}"
MYSQL_BIN="${MYSQL_BIN:-/c/xampp/mysql/bin/mysql.exe}"
DRILL_DB="${DRILL_DB:-nurtala_restore_drill}"
KEEP_DB=0
BACKUP_TARGET=""

for arg in "$@"; do
    if [[ "$arg" == "--keep-db" ]]; then
        KEEP_DB=1
    elif [[ -z "$BACKUP_TARGET" ]]; then
        BACKUP_TARGET="$arg"
    else
        echo "[FAIL] Argumen tidak dikenali: $arg" >&2
        exit 1
    fi
done

TMP_CNF=""
TMP_MEDIA=""
DB_CREATED=0

cleanup() {
    if [[ "$DB_CREATED" -eq 1 && "$KEEP_DB" -eq 0 && -n "$TMP_CNF" && -f "$TMP_CNF" ]]; then
        "$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -e "DROP DATABASE IF EXISTS \`${DRILL_DB}\`;" >/dev/null 2>&1 || true
    fi
    if [[ -n "$TMP_MEDIA" && -d "$TMP_MEDIA" ]]; then
        rm -rf "$TMP_MEDIA"
    fi
    if [[ -n "$TMP_CNF" && -f "$TMP_CNF" ]]; then
        rm -f "$TMP_CNF"
    fi
}
trap cleanup EXIT

fail() {
    echo "[FAIL] $*" >&2
    exit 1
}

[[ -f "$ENV_FILE" ]] || fail "File .env tidak ditemukan di ${APP_ROOT}."
[[ -x "$MYSQL_BIN" ]] || fail "mysql client tidak ditemukan: ${MYSQL_BIN}"
command -v tar >/dev/null 2>&1 || fail "Command 'tar' tidak ditemukan."
command -v gzip >/dev/null 2>&1 || fail "Command 'gzip' tidak ditemukan."
command -v sha256sum >/dev/null 2>&1 || fail "Command 'sha256sum' tidak ditemukan."

if [[ -z "$BACKUP_TARGET" ]]; then
    [[ -d "$BACKUP_BASE" ]] || fail "Folder backup tidak ditemukan di ${BACKUP_BASE}. Jalankan bash scripts/backup-nurtala.sh terlebih dahulu."
    BACKUP_TARGET="$(find "$BACKUP_BASE" -mindepth 1 -maxdepth 1 -type d -name 'nurtala_[0-9]*' | sort | tail -n 1)"
fi
[[ -n "$BACKUP_TARGET" && -d "$BACKUP_TARGET" ]] || fail "Folder backup tidak ditemukan di ${BACKUP_BASE}."
[[ -f "${BACKUP_TARGET}/checksums.sha256" ]] || fail "checksums.sha256 tidak ditemukan di ${BACKUP_TARGET}."
[[ -f "${BACKUP_TARGET}/database.sql.gz" ]] || fail "database.sql.gz tidak ditemukan di ${BACKUP_TARGET}."

echo "[INFO] Memverifikasi integritas checksum pada ${BACKUP_TARGET}..."
(cd "$BACKUP_TARGET" && sha256sum -c checksums.sha256)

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

DB_HOST="$(read_env_val DB_HOST)"
DB_PORT="$(read_env_val DB_PORT)"
DB_DATABASE="$(read_env_val DB_DATABASE)"
DB_USERNAME="$(read_env_val DB_USERNAME)"
DB_PASSWORD="$(read_env_val DB_PASSWORD)"

DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-3306}"
DB_USERNAME="${DB_USERNAME:-root}"

[[ "$DRILL_DB" =~ ^[a-zA-Z0-9_]+_restore_drill(_[a-z0-9_]+)?$ ]] || \
    fail "DRILL_DB wajib mengandung akhiran '_restore_drill' demi keamanan."
[[ "${DRILL_DB,,}" != "${DB_DATABASE,,}" ]] || \
    fail "DRILL_DB tidak boleh sama dengan DB_DATABASE aktif."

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

echo "[INFO] Membuat ulang database uji terisolasi '${DRILL_DB}'..."
"$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" \
    -e "DROP DATABASE IF EXISTS \`${DRILL_DB}\`; CREATE DATABASE \`${DRILL_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
DB_CREATED=1

echo "[INFO] Restore database.sql.gz ke '${DRILL_DB}'..."
gzip -dc "${BACKUP_TARGET}/database.sql.gz" | "$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" "$DRILL_DB"

echo "[INFO] Membandingkan jumlah tabel dan baris ('${DB_DATABASE}' vs '${DRILL_DB}'):"
LIVE_TABLES="$("$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -N -B -e \
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DB_DATABASE}' AND TABLE_TYPE='BASE TABLE';" | tr -d '\r')"
DRILL_TABLES="$("$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -N -B -e \
    "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DRILL_DB}' AND TABLE_TYPE='BASE TABLE';" | tr -d '\r')"
echo "  Jumlah tabel: live=${LIVE_TABLES}, drill=${DRILL_TABLES}"

MISMATCH=0
while IFS= read -r tbl; do
    [[ -n "$tbl" ]] || continue
    [[ "$tbl" =~ ^[a-zA-Z0-9_]+$ ]] || continue
    LIVE_CNT="$("$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -N -B -e "SELECT COUNT(*) FROM \`${DB_DATABASE}\`.\`${tbl}\`;" | tr -d '\r')"
    DRILL_CNT="$("$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -N -B -e "SELECT COUNT(*) FROM \`${DRILL_DB}\`.\`${tbl}\`;" | tr -d '\r')"
    if [[ "$LIVE_CNT" == "$DRILL_CNT" ]]; then
        echo "  [OK]   ${tbl}: ${DRILL_CNT}"
    else
        echo "  [DIFF] ${tbl}: live=${LIVE_CNT}, drill=${DRILL_CNT}"
        MISMATCH=1
    fi
done < <("$MYSQL_BIN" --defaults-extra-file="$TMP_CNF_ARG" -N -B -e \
    "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DRILL_DB}' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME;" | tr -d '\r')

if [[ -f "${BACKUP_TARGET}/media_public.tar.gz" ]]; then
    TMP_MEDIA="$(mktemp -d)"
    tar -xzf "${BACKUP_TARGET}/media_public.tar.gz" -C "$TMP_MEDIA"
    MEDIA_FILES="$(find "$TMP_MEDIA" -type f | wc -l | tr -d ' ')"
    echo "[OK] Ekstraksi arsip media berhasil: ${MEDIA_FILES} file."
fi

if [[ "$LIVE_TABLES" != "$DRILL_TABLES" || "$MISMATCH" -ne 0 ]]; then
    echo "[WARN] Ada selisih jumlah tabel/baris (wajar bila DB live berubah setelah backup diambil)."
else
    echo "[OK] RESTORE DRILL LULUS: seluruh tabel dan jumlah baris identik."
fi

if [[ "$KEEP_DB" -eq 1 ]]; then
    echo "[INFO] Database uji '${DRILL_DB}' dipertahankan (--keep-db). Hapus manual setelah selesai."
fi
