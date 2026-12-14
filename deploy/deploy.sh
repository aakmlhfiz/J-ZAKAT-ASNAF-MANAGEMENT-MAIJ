#!/usr/bin/env bash
# J-ZAKAT — deploy/update the application on the VPS.
#
# Run as root:
#   sudo bash deploy/deploy.sh            # pull + build + migrate + cache
#   sudo bash deploy/deploy.sh --seed     # also seed the super admin (first run)
#
# Environment overrides:
#   APP_DIR=/var/www/j-zakat  APP_USER=deploy  BRANCH=main  PHP_BIN=/usr/bin/php
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/j-zakat}"
APP_USER="${APP_USER:-deploy}"
BRANCH="${BRANCH:-main}"
PHP_BIN="${PHP_BIN:-/usr/bin/php}"
SEED=0

for arg in "$@"; do
    case "$arg" in
        --seed) SEED=1 ;;
        *) echo "Unknown option: $arg" >&2; exit 1 ;;
    esac
done

if [[ ! -f "$APP_DIR/artisan" ]]; then
    echo "No Laravel app at $APP_DIR (missing artisan)." >&2
    echo "Clone the repository there first:" >&2
    echo "  sudo -u $APP_USER -H git clone <repo-url> $APP_DIR" >&2
    exit 1
fi

cd "$APP_DIR"

as_app() { runuser -u "$APP_USER" -H -- "$@"; }
art()    { as_app "$PHP_BIN" artisan "$@"; }

MAINT=0
if [[ -f .env ]]; then
    art down --retry=60 >/dev/null 2>&1 && MAINT=1 || true
fi

cleanup() {
    if [[ "$MAINT" -eq 1 ]]; then
        art up >/dev/null 2>&1 || true
    fi
}
trap cleanup EXIT

echo "==> Pulling $BRANCH"
if [[ -d .git ]]; then
    as_app git pull --ff-only origin "$BRANCH" || echo "    (git pull skipped)"
else
    echo "    (not a git checkout — skipping pull)"
fi

echo "==> Composer"
as_app composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-progress

echo "==> Frontend"
as_app npm ci --no-audit --no-fund
as_app npm run build

echo "==> Migrations"
art migrate --force --no-interaction

if [[ "$SEED" -eq 1 ]]; then
    echo "==> Seeding super admin (config must not be cached yet)"
    art config:clear >/dev/null
    art db:seed --class=SuperAdminSeeder --force
fi

echo "==> Storage + caches"
art storage:link >/dev/null 2>&1 || true
art optimize:clear >/dev/null
art config:cache
art route:cache
art view:cache
art event:cache

echo "==> Permissions"
chown -R "$APP_USER":www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type d -exec chmod 2775 {} +
find "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" -type f -exec chmod 664 {} +
setfacl -R -m g:www-data:rwX -m d:g:www-data:rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true

echo "==> Restarting workers"
art queue:restart >/dev/null 2>&1 || true
art reverb:restart >/dev/null 2>&1 || supervisorctl restart j-zakat-reverb >/dev/null 2>&1 || true

cleanup
trap - EXIT
echo "==> Deploy complete"
