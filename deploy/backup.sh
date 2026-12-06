#!/usr/bin/env bash
# Respaldo diario de MySQL, storage y .env en /var/backups/obrava.
# Instalado por provision.sh en /usr/local/bin/obrava-backup.
set -euo pipefail

APP_DIR="${APP_DIR:-/opt/obrava}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/obrava}"
RETENTION_DAYS="${RETENTION_DAYS:-7}"
STAMP="$(date +%Y%m%d-%H%M%S)"

log()  { printf '[%s] %s\n' "$(date '+%F %T')" "$*"; }
fail() { printf '[%s] ERROR: %s\n' "$(date '+%F %T')" "$*" >&2; exit 1; }

cd "$APP_DIR"
[[ -f .env ]] || fail "Falta ${APP_DIR}/.env."

# shellcheck disable=SC1091
source .env
install -d -m 700 "$BACKUP_DIR"

log "Respaldando base ${DB_NAME}"
docker compose exec -T mysql mysqldump -uroot -p"${DB_ROOT_PASSWORD}" \
    --single-transaction --quick --no-tablespaces "$DB_NAME" \
    | gzip > "${BACKUP_DIR}/db-${STAMP}.sql.gz"

log "Respaldando storage y .env"
tar -czf "${BACKUP_DIR}/storage-${STAMP}.tar.gz" -C shared storage .env

log "Eliminando respaldos con más de ${RETENTION_DAYS} días"
find "$BACKUP_DIR" -type f -mtime "+${RETENTION_DAYS}" -delete

log "Listo: $(du -sh "$BACKUP_DIR" | cut -f1) en ${BACKUP_DIR}"
