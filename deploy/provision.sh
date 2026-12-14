#!/usr/bin/env bash
# J-ZAKAT — one-shot Ubuntu VPS provisioner.
#
# Usage (as root):
#   sudo bash deploy/provision.sh akmalhafiz.site you@example.com
#   sudo bash deploy/provision.sh akmalhafiz.site you@example.com --with-ocr
#   sudo bash deploy/provision.sh akmalhafiz.site you@example.com --no-ssl
#
# It installs PHP + Nginx + MySQL + Supervisor + Certbot + Docker, creates the
# database and app user, writes .env, the Nginx/Supervisor/PHP configs, swap,
# firewall, cron and backups, then builds and deploys the app.
#
# Safe to re-run: existing .env, database password and app checkout are kept.
set -euo pipefail

DOMAIN=""
ADMIN_EMAIL=""
WITH_OCR=0
RUN_SSL=1

for arg in "$@"; do
    case "$arg" in
        --with-ocr) WITH_OCR=1 ;;
        --no-ssl)   RUN_SSL=0 ;;
        -*)         echo "Unknown option: $arg" >&2; exit 1 ;;
        *)
            if [[ -z "$DOMAIN" ]]; then
                DOMAIN="$arg"
            elif [[ -z "$ADMIN_EMAIL" ]]; then
                ADMIN_EMAIL="$arg"
            else
                echo "Unexpected argument: $arg" >&2; exit 1
            fi
            ;;
    esac
done

if [[ -z "$DOMAIN" || -z "$ADMIN_EMAIL" ]]; then
    echo "Usage: sudo bash $0 <domain> <admin-email> [--with-ocr] [--no-ssl]" >&2
    exit 1
fi

if [[ $EUID -ne 0 ]]; then
    echo "Run this script as root: sudo bash $0 $DOMAIN $ADMIN_EMAIL" >&2
    exit 1
fi

APP_DIR="${APP_DIR:-/var/www/j-zakat}"
APP_USER="${APP_USER:-deploy}"
BRANCH="${BRANCH:-main}"
REPO_URL="${REPO_URL:-https://github.com/aakmlhfiz/J-ZAKAT-ASNAF-MANAGEMENT-MAIJ.git}"
DB_NAME="j_zakat"
DB_USER="jzakat"
LOG_DIR="/var/log/j-zakat"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BOOTSTRAP_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"

export DEBIAN_FRONTEND=noninteractive
export NEEDRESTART_MODE=a

log()  { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m[!] %s\033[0m\n' "$*"; }

log "Updating apt and installing base packages"
apt-get update
apt-get -y upgrade
apt-get -y install curl ca-certificates gnupg lsb-release unzip zip git rsync acl \
    nginx mysql-server supervisor certbot python3-certbot-nginx ufw fail2ban

systemctl enable --now nginx mysql supervisor

log "Detecting PHP 8.4/8.5"
PHP_VER=""
for v in 8.5 8.4; do
    if apt-cache show "php${v}-fpm" >/dev/null 2>&1; then
        PHP_VER="$v"
        break
    fi
done

if [[ -z "$PHP_VER" ]]; then
    warn "No php8.4/php8.5 packages found; adding the Ondrej PPA"
    apt-get -y install software-properties-common
    add-apt-repository -y ppa:ondrej/php
    apt-get update
    for v in 8.5 8.4; do
        if apt-cache show "php${v}-fpm" >/dev/null 2>&1; then
            PHP_VER="$v"
            break
        fi
    done
fi

if [[ -z "$PHP_VER" ]]; then
    echo "Could not find PHP 8.4/8.5 packages for this OS. Aborting." >&2
    exit 1
fi
log "Using PHP $PHP_VER"

# Only install the extensions this distro actually packages. Native Ubuntu 26.04
# ships 8.5 with opcache built in and no php8.5-opcache package at all, while
# the Ondrej PPA does provide it; probing keeps both paths working.
PHP_PKGS=()
for ext in fpm cli common opcache mysql mbstring xml curl gd zip bcmath intl sqlite3; do
    if apt-cache show "php${PHP_VER}-${ext}" >/dev/null 2>&1; then
        PHP_PKGS+=("php${PHP_VER}-${ext}")
    else
        warn "php${PHP_VER}-${ext} is not packaged here; skipping it"
    fi
done
apt-get -y install "${PHP_PKGS[@]}"

PHP_BIN="$(command -v "php${PHP_VER}" || command -v php)"
PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"

log "Installing Composer"
if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
    "$PHP_BIN" /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
fi

log "Installing Node.js"
if ! command -v node >/dev/null 2>&1; then
    apt-get -y install nodejs npm
fi
NODE_V="$(node -v 2>/dev/null | sed 's/^v//' || true)"
NODE_MAJOR="${NODE_V%%.*}"
NODE_REST="${NODE_V#*.}"
NODE_MINOR="${NODE_REST%%.*}"
NODE_MAJOR="${NODE_MAJOR:-0}"
NODE_MINOR="${NODE_MINOR:-0}"
if (( NODE_MAJOR < 20 || (NODE_MAJOR == 20 && NODE_MINOR < 19) )); then
    warn "Node $NODE_V is too old for Vite 8; trying NodeSource 22"
    if curl -fsSL https://deb.nodesource.com/setup_22.x | bash -; then
        apt-get -y install nodejs
    else
        warn "NodeSource setup failed — install Node 22 manually before running deploy.sh"
    fi
fi

log "Installing Docker"
apt-get -y install docker.io
systemctl enable --now docker
COMPOSE_CMD=()
if docker compose version >/dev/null 2>&1; then
    COMPOSE_CMD=(docker compose)
elif apt-get -y install docker-compose-v2 >/dev/null 2>&1; then
    COMPOSE_CMD=(docker compose)
elif apt-get -y install docker-compose >/dev/null 2>&1; then
    COMPOSE_CMD=(docker-compose)
else
    warn "Docker Compose not available; the OCR container will need manual setup"
fi

log "Creating app user and directories"
if ! id "$APP_USER" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$APP_USER"
fi
usermod -aG www-data "$APP_USER" 2>/dev/null || true
install -d -o "$APP_USER" -g www-data -m 2775 "$APP_DIR"
install -d -o www-data -g www-data -m 2775 "$LOG_DIR"
install -d -o root -g root -m 700 /var/backups/j-zakat

log "Ensuring swap"
if ! swapon --show | grep -q '/swapfile'; then
    if [[ ! -f /swapfile ]]; then
        fallocate -l 4G /swapfile 2>/dev/null || dd if=/dev/zero of=/swapfile bs=1M count=4096 status=none
        chmod 600 /swapfile
        mkswap /swapfile >/dev/null
    fi
    swapon /swapfile
    grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

log "Creating MySQL database and user"
for _ in $(seq 1 30); do
    mysqladmin ping --silent >/dev/null 2>&1 && break
    sleep 1
done

DB_PASS_FILE=/root/j-zakat-db-pass.txt
if [[ -f "$DB_PASS_FILE" ]]; then
    DB_PASS="$(cat "$DB_PASS_FILE")"
else
    DB_PASS="$(openssl rand -hex 16)"
    printf '%s' "$DB_PASS" > "$DB_PASS_FILE"
    chmod 600 "$DB_PASS_FILE"
fi

mysql <<SQL
CREATE DATABASE IF NOT EXISTS ${DB_NAME} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

cat > /etc/j-zakat-db.cnf <<EOF
[client]
user=${DB_USER}
password=${DB_PASS}
host=127.0.0.1
EOF
chmod 600 /etc/j-zakat-db.cnf

log "Checking out the application"
if [[ ! -f "$APP_DIR/artisan" ]]; then
    if [[ -z "$(ls -A "$APP_DIR" 2>/dev/null)" ]]; then
        if ! runuser -u "$APP_USER" -H -- git clone "$REPO_URL" "$APP_DIR"; then
            if [[ -f "$BOOTSTRAP_ROOT/artisan" ]]; then
                warn "git clone failed (private repository?). Copying the bootstrap checkout instead."
                rsync -a --exclude='.git' --exclude='node_modules' --exclude='vendor' --exclude='.env' \
                    "$BOOTSTRAP_ROOT/" "$APP_DIR/"
                chown -R "$APP_USER":www-data "$APP_DIR"
            else
                warn "git clone failed. Clone the repo manually as ${APP_USER}, then run deploy.sh."
            fi
        fi
    else
        warn "$APP_DIR is not empty and has no artisan file; skipping checkout."
    fi
fi

SEED=0
if [[ -f "$APP_DIR/artisan" ]]; then
    log "Configuring .env"
    if [[ -f "$APP_DIR/.env" ]]; then
        warn ".env already exists; keeping it as-is"
    else
        APP_KEY="$("$PHP_BIN" -r "echo 'base64:'.base64_encode(random_bytes(32));")"
        REVERB_APP_ID="$(openssl rand -hex 4)"
        REVERB_APP_KEY="$(openssl rand -hex 12)"
        REVERB_APP_SECRET="$(openssl rand -hex 16)"
        OCR_TOKEN="$(openssl rand -hex 24)"
        ADMIN_PASS="$(openssl rand -hex 12)"

        cat > "$APP_DIR/.env" <<EOF
APP_NAME="J-ZAKAT"
APP_ENV=production
APP_KEY=${APP_KEY}
APP_DEBUG=false
APP_URL=https://${DOMAIN}

APP_LOCALE=ms
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=ms_MY
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=daily
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=${DB_NAME}
DB_PORTAL_DATABASE=${DB_NAME}
DB_USERNAME=${DB_USER}
DB_PASSWORD=${DB_PASS}

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=reverb
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=1260
CACHE_STORE=database

REVERB_APP_ID=${REVERB_APP_ID}
REVERB_APP_KEY=${REVERB_APP_KEY}
REVERB_APP_SECRET=${REVERB_APP_SECRET}
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080

VITE_APP_NAME="J-ZAKAT"
VITE_REVERB_APP_KEY=${REVERB_APP_KEY}
VITE_REVERB_HOST=${DOMAIN}
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
VITE_REVERB_PATH=/ws

OCR_ENABLED=false
PADDLEOCR_URL=http://127.0.0.1:8001
PADDLEOCR_TOKEN=${OCR_TOKEN}
PADDLEOCR_TIMEOUT=900
OCR_MAX_UPLOAD_KB=10240
OCR_CONFIDENCE_THRESHOLD=0.75
OCR_ENGINE=paddle
OCR_TESSERACT_LANG=msa+eng
OCR_TESSERACT_PSM=12
OCR_TESSERACT_DPI=300
OCR_TABLES=false

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS="no-reply@${DOMAIN}"
MAIL_FROM_NAME="J-ZAKAT"

MAIJ_SUPER_ADMIN_EMAIL=${ADMIN_EMAIL}
MAIJ_SUPER_ADMIN_NAME="Super Admin"
MAIJ_SUPER_ADMIN_PASSWORD=${ADMIN_PASS}

AI_PROVIDER=mock
PORTAL_MAX_UPLOAD_KB=10240
SALARY_REMINDER_MONTHS=12
EOF

        chown "$APP_USER":www-data "$APP_DIR/.env"
        chmod 640 "$APP_DIR/.env"
        printf '%s' "$ADMIN_PASS" > /root/j-zakat-admin-password.txt
        chmod 600 /root/j-zakat-admin-password.txt
        SEED=1
    fi
fi

if [[ -f "$APP_DIR/artisan" ]]; then
    ADMIN_COUNT="$(mysql -N -B -e "SELECT COUNT(*) FROM ${DB_NAME}.admins" 2>/dev/null || echo 0)"
    [[ "$ADMIN_COUNT" =~ ^[0-9]+$ ]] || ADMIN_COUNT=0
    if [[ "$ADMIN_COUNT" -eq 0 ]]; then
        SEED=1
    fi
fi

log "Configuring PHP"
install -m 644 "$SCRIPT_DIR/php-j-zakat.ini" "/etc/php/${PHP_VER}/fpm/conf.d/99-j-zakat.ini"
cat > "/etc/php/${PHP_VER}/cli/conf.d/99-j-zakat.ini" <<'EOF'
memory_limit = 1G
EOF

POOL="/etc/php/${PHP_VER}/fpm/pool.d/www.conf"
if [[ -f "$POOL" ]]; then
    sed -i -E \
        -e 's/^pm = .*/pm = dynamic/' \
        -e 's/^pm\.max_children = .*/pm.max_children = 12/' \
        -e 's/^pm\.start_servers = .*/pm.start_servers = 3/' \
        -e 's/^pm\.min_spare_servers = .*/pm.min_spare_servers = 2/' \
        -e 's/^pm\.max_spare_servers = .*/pm.max_spare_servers = 6/' \
        -e 's/^;?pm\.max_requests = .*/pm.max_requests = 500/' \
        "$POOL"
fi
systemctl enable --now "php${PHP_VER}-fpm"
systemctl restart "php${PHP_VER}-fpm"

log "Configuring Nginx"
SITE=/etc/nginx/sites-available/j-zakat
if [[ -f "$SITE" ]] && grep -q 'managed by Certbot' "$SITE"; then
    warn "Keeping the existing SSL-enabled Nginx site (run certbot if the domain changed)"
else
    sed -e "s|__DOMAIN__|${DOMAIN}|g" -e "s|__PHP_SOCK__|${PHP_SOCK}|g" \
        "$SCRIPT_DIR/nginx-j-zakat.conf" > "$SITE"
fi
ln -sf "$SITE" /etc/nginx/sites-enabled/j-zakat
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

log "Configuring Supervisor"
sed -e "s|/usr/bin/php|${PHP_BIN}|g" -e "s|/var/www/j-zakat|${APP_DIR}|g" \
    "$SCRIPT_DIR/supervisor-j-zakat.conf" > /etc/supervisor/conf.d/j-zakat.conf
supervisorctl reread
supervisorctl update

log "Installing scheduler, backup and fail2ban"
install -m 700 "$SCRIPT_DIR/backup.sh" /usr/local/bin/j-zakat-backup

cat > /etc/cron.d/j-zakat <<EOF
* * * * * www-data cd ${APP_DIR} && ${PHP_BIN} artisan schedule:run >> ${LOG_DIR}/schedule.log 2>&1
30 2 * * * root /usr/local/bin/j-zakat-backup >> ${LOG_DIR}/backup.log 2>&1
EOF
chmod 644 /etc/cron.d/j-zakat

cat > /etc/fail2ban/jail.d/j-zakat.local <<'EOF'
[sshd]
enabled = true
maxretry = 5
bantime = 1h
findtime = 10m
EOF
systemctl enable --now fail2ban
systemctl restart fail2ban

log "Configuring firewall"
SSH_PORT="$(sshd -T 2>/dev/null | awk '/^port /{print $2; exit}' || true)"
SSH_PORT="${SSH_PORT:-22}"
ufw allow "${SSH_PORT}/tcp" >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable
ufw status verbose

log "Deploying the application"
DEPLOY_OK=0
if [[ -f "$APP_DIR/artisan" && -f "$APP_DIR/.env" ]]; then
    if [[ "$SEED" -eq 1 ]]; then
        if APP_DIR="$APP_DIR" APP_USER="$APP_USER" BRANCH="$BRANCH" PHP_BIN="$PHP_BIN" \
            bash "$SCRIPT_DIR/deploy.sh" --seed; then
            DEPLOY_OK=1
        else
            warn "deploy.sh failed; check the output above."
        fi
    else
        if APP_DIR="$APP_DIR" APP_USER="$APP_USER" BRANCH="$BRANCH" PHP_BIN="$PHP_BIN" \
            bash "$SCRIPT_DIR/deploy.sh"; then
            DEPLOY_OK=1
        else
            warn "deploy.sh failed; check the output above."
        fi
    fi
else
    warn "App checkout or .env missing; skipping deploy."
fi

SSL_OK=0
if [[ "$RUN_SSL" -eq 1 && "$DEPLOY_OK" -eq 1 ]]; then
    log "Requesting Let's Encrypt certificate"
    SERVER_IP="$(ip -4 route get 1.1.1.1 2>/dev/null | sed -n 's/.* src \([0-9.]*\).*/\1/p' | head -1)"
    APEX_IPS="$(getent ahostsv4 "$DOMAIN" 2>/dev/null | awk '{print $1}' | sort -u || true)"
    if [[ -n "$SERVER_IP" ]] && grep -qx "$SERVER_IP" <<<"$APEX_IPS"; then
        CERT_ARGS=(-d "$DOMAIN")
        WWW_IPS="$(getent ahostsv4 "www.${DOMAIN}" 2>/dev/null | awk '{print $1}' | sort -u || true)"
        if grep -qx "$SERVER_IP" <<<"$WWW_IPS"; then
            CERT_ARGS+=(-d "www.${DOMAIN}")
        fi
        if certbot --nginx "${CERT_ARGS[@]}" --redirect -m "$ADMIN_EMAIL" \
            --agree-tos --no-eff-email --non-interactive; then
            SSL_OK=1
        else
            warn "Certbot failed; the site stays on HTTP for now."
        fi
    else
        warn "DNS for ${DOMAIN} does not resolve to ${SERVER_IP}; skipping SSL."
    fi
fi

if [[ "$SSL_OK" -eq 0 && "$DEPLOY_OK" -eq 1 ]]; then
    sed -i 's/^SESSION_SECURE_COOKIE=true/SESSION_SECURE_COOKIE=false/' "$APP_DIR/.env"
    sed -i "s|^APP_URL=.*|APP_URL=http://${DOMAIN}|" "$APP_DIR/.env"
    chown "$APP_USER":www-data "$APP_DIR/.env"
    chmod 640 "$APP_DIR/.env"
    runuser -u "$APP_USER" -H -- "$PHP_BIN" "$APP_DIR/artisan" config:cache >/dev/null
    warn "Site configured for HTTP. Re-run certbot after fixing DNS:"
    warn "  certbot --nginx -d ${DOMAIN} -d www.${DOMAIN} --redirect -m ${ADMIN_EMAIL} --agree-tos --no-eff-email"
fi

if [[ "$WITH_OCR" -eq 1 && -d "$APP_DIR/ocr-service" && ${#COMPOSE_CMD[@]} -gt 0 ]]; then
    log "Starting the OCR container (first build can take 10+ minutes)"
    (
        cd "$APP_DIR/ocr-service"
        [[ -f .env ]] || cp .env.example .env
        OCR_TOKEN="$(grep -E '^PADDLEOCR_TOKEN=' "$APP_DIR/.env" | cut -d= -f2-)"
        grep -q '^OCR_SERVICE_TOKEN=' .env || echo "OCR_SERVICE_TOKEN=${OCR_TOKEN}" >> .env
        if ! grep -qm1 avx /proc/cpuinfo; then
            warn "CPU has no AVX; using Tesseract instead of PaddleOCR"
            sed -i 's/^OCR_ENGINE=paddle/OCR_ENGINE=tesseract/' .env
        fi
        "${COMPOSE_CMD[@]}" up -d --build || warn "OCR container failed to start; check 'docker compose logs'"
    )
    sed -i 's/^OCR_ENABLED=false/OCR_ENABLED=true/' "$APP_DIR/.env"
    chown "$APP_USER":www-data "$APP_DIR/.env"
    chmod 640 "$APP_DIR/.env"
    runuser -u "$APP_USER" -H -- "$PHP_BIN" "$APP_DIR/artisan" config:cache >/dev/null
    supervisorctl restart j-zakat-queue:* >/dev/null 2>&1 || true
fi

if [[ "$DEPLOY_OK" -eq 1 ]]; then
    chown -R "$APP_USER":www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
    setfacl -R -m g:www-data:rwX -m d:g:www-data:rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" 2>/dev/null || true
fi

log "Provisioning complete"
cat <<EOF

  App directory : ${APP_DIR}
  URL           : $([[ "$SSL_OK" -eq 1 ]] && echo "https://${DOMAIN}" || echo "http://${DOMAIN}")
  SSL           : $([[ "$SSL_OK" -eq 1 ]] && echo "enabled" || echo "NOT enabled")
  Super admin   : ${ADMIN_EMAIL}
  Admin password: $( [[ -f /root/j-zakat-admin-password.txt ]] && cat /root/j-zakat-admin-password.txt || echo "(unchanged — .env already existed)" )
  DB password   : /root/j-zakat-db-pass.txt
  OCR token     : $(grep -E '^PADDLEOCR_TOKEN=' "$APP_DIR/.env" 2>/dev/null | cut -d= -f2- || true)

  Next:
    1. Open the site and change the super admin password.
    2. Configure mail:  cd ${APP_DIR} && sudo -u ${APP_USER} -H ${PHP_BIN} artisan mail:configure
    3. OCR (if skipped): sudo bash ${SCRIPT_DIR}/provision.sh ${DOMAIN} ${ADMIN_EMAIL} --with-ocr
    4. Updates:          sudo bash ${SCRIPT_DIR}/deploy.sh

EOF
