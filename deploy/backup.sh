#!/usr/bin/env bash
# J-ZAKAT — database + uploads backup.
# Installed as /usr/local/bin/j-zakat-backup by provision.sh.
set -euo pipefail

DB_NAME="${DB_NAME:-j_zakat}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/j-zakat}"
KEEP_DAYS="${KEEP_DAYS:-14}"
CNF="${CNF:-/etc/j-zakat-db.cnf}"
APP_DIR="${APP_DIR:-/var/www/j-zakat}"

mkdir -p "$BACKUP_DIR"
STAMP="$(date +%F-%H%M)"

mysqldump --defaults-extra-file="$CNF" --single-transaction --quick "$DB_NAME" \
    | gzip -9 > "$BACKUP_DIR/db-$STAMP.sql.gz"

if [[ -d "$APP_DIR/storage/app" ]]; then
    tar -czf "$BACKUP_DIR/storage-$STAMP.tar.gz" -C "$APP_DIR" storage/app
fi

find "$BACKUP_DIR" -type f -name '*.gz' -mtime +"$KEEP_DAYS" -delete

echo "[$(date -Is)] backup complete: $STAMP"
