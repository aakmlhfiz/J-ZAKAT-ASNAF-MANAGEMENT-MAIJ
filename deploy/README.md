# Deploying J-ZAKAT on a VPS

Target: **Ubuntu 26.04** (works on 24.04 too) with Nginx, PHP 8.4/8.5, MySQL,
Laravel Reverb, a queue worker, the scheduler, and optional PaddleOCR in Docker.

```
browser ──HTTPS──> Nginx ──┬── /       -> PHP-FPM -> Laravel
                           ├── /ws/    -> Reverb 127.0.0.1:8080
                           └── /up     -> health check
supervisor: queue:work + reverb:start
cron:       schedule:run + nightly backup
docker:     PaddleOCR on 127.0.0.1:8001 (never public)
```

## What `provision.sh` does

- Installs PHP 8.4/8.5 (native on 26.04, Ondrej PPA as fallback), Composer,
  Node.js, Nginx, MySQL, Supervisor, Certbot, UFW, fail2ban, Docker.
- Adds a 4 GB swapfile if none exists.
- Creates database `j_zakat` and user `jzakat` with a generated password.
- Creates `deploy` (if missing), `/var/www/j-zakat`, `/var/log/j-zakat`.
- Clones the app, writes a production `.env` with generated APP_KEY, Reverb
  keys, OCR token and super-admin password.
- Installs the Nginx site, PHP limits, Supervisor programs, scheduler cron,
  nightly backup, firewall rules and fail2ban jail.
- Runs `deploy.sh`: composer, `npm ci`, `npm run build`, migrations, super-admin
  seed, caches, permissions.
- Requests a Let's Encrypt certificate when DNS already points at the server.

It is safe to re-run: an existing `.env`, database password and app checkout are
kept.

---

## 1. Push this repository

The server builds from git, and the WebSocket fix (`wsPath` in
`resources/js/echo.js`) must be in the pushed commit.

```powershell
git add .
git commit -m "chore: add VPS deployment kit"
git push origin main
```

## 2. Put the repo on the server

Log in as your sudo user:

```bash
ssh deploy@YOUR_SERVER_IP
```

### Public repository

```bash
sudo git clone https://github.com/aakmlhfiz/J-ZAKAT-ASNAF-MANAGEMENT-MAIJ.git /opt/j-zakat-bootstrap
```

### Private repository

Create a dedicated deploy key on the server (do not overwrite your login key):

```bash
ssh-keygen -t ed25519 -N "" -C "j-zakat-bootstrap" -f ~/.ssh/github_jzakat
cat ~/.ssh/github_jzakat.pub
```

Add that public key in GitHub → repository → **Settings → Deploy keys → Add
deploy key** (read-only). Then:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github.com
  IdentityFile ~/.ssh/github_jzakat
  IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config

sudo -u deploy -H git clone git@github.com:aakmlhfiz/J-ZAKAT-ASNAF-MANAGEMENT-MAIJ.git /opt/j-zakat-bootstrap
```

## 3. Run the provisioner

```bash
sudo bash /opt/j-zakat-bootstrap/deploy/provision.sh akmalhafiz.site you@example.com
```

Add `--with-ocr` to build the PaddleOCR container as well (adds ~10 minutes and
about 1 GB):

```bash
sudo bash /opt/j-zakat-bootstrap/deploy/provision.sh akmalhafiz.site you@example.com --with-ocr
```

Add `--no-ssl` to skip Certbot.

The script prints the generated super-admin password, database password location
and OCR token at the end. Copy the admin password somewhere safe.

### Private repo and the app clone

`provision.sh` clones the app as `deploy`. If your repository is private, pass
the SSH URL so the deploy key is used:

```bash
sudo REPO_URL=git@github.com:aakmlhfiz/J-ZAKAT-ASNAF-MANAGEMENT-MAIJ.git \
  bash /opt/j-zakat-bootstrap/deploy/provision.sh akmalhafiz.site you@example.com
```

## 4. After provisioning

1. Open `https://akmalhafiz.site` (or `http://` if SSL was skipped) and log in
   with the super-admin email + password from the script output.
2. Change the password immediately.
3. Confirm the workers:

   ```bash
   supervisorctl status
   sudo -u deploy -H php /var/www/j-zakat/artisan schedule:list
   curl -I https://akmalhafiz.site/up
   ```

4. Browser DevTools → Network → WS should show a `101` connection to
   `wss://akmalhafiz.site/ws/app/...`.

### If SSL was skipped

Point `A @` and `A www` at the server, then:

```bash
sudo certbot --nginx -d akmalhafiz.site -d www.akmalhafiz.site --redirect \
  -m you@example.com --agree-tos --no-eff-email
sudo sed -i 's/^SESSION_SECURE_COOKIE=false/SESSION_SECURE_COOKIE=true/' /var/www/j-zakat/.env
sudo sed -i 's|^APP_URL=.*|APP_URL=https://akmalhafiz.site|' /var/www/j-zakat/.env
cd /var/www/j-zakat && sudo -u deploy -H php artisan config:cache
```

### Mail

Mail starts as `log` (written to `storage/logs/laravel-*.log`). Configure SMTP
later:

```bash
cd /var/www/j-zakat
sudo -u deploy -H php artisan mail:configure
sudo -u deploy -H php artisan mail:test you@example.com
```

Then set `SESSION_SECURE_COOKIE=true` if it was changed, and `php artisan
config:cache`.

### OCR

If you did not use `--with-ocr`:

```bash
sudo bash /opt/j-zakat-bootstrap/deploy/provision.sh akmalhafiz.site you@example.com --with-ocr
```

Check it:

```bash
curl -s http://127.0.0.1:8001/health
sudo docker ps
```

- The container is bound to `127.0.0.1:8001` only.
- On CPUs without AVX the script switches to Tesseract automatically.
- The first OCR request downloads Paddle models and can take minutes.
- The token must match `OCR_SERVICE_TOKEN` in `ocr-service/.env` and
  `PADDLEOCR_TOKEN` in the Laravel `.env`.

### Backups

Nightly at 02:30 to `/var/backups/j-zakat`, kept 14 days:

```bash
sudo /usr/local/bin/j-zakat-backup
ls -lh /var/backups/j-zakat
```

Copy them off the VPS periodically (rclone, S3, or provider snapshots).

---

## 5. Updates

```bash
sudo -u deploy -H git -C /opt/j-zakat-bootstrap pull
sudo bash /opt/j-zakat-bootstrap/deploy/deploy.sh
```

`deploy.sh` pulls the app, installs Composer dependencies, rebuilds the
frontend, migrates, re-caches config/routes/views and gracefully restarts the
queue and Reverb.

If you changed any `VITE_REVERB_*` value, the rebuild is required — those
values are baked into the JS bundle.

## 6. Changing the domain

```bash
sudo sed -i 's/OLD_DOMAIN/NEW_DOMAIN/g' /etc/nginx/sites-available/j-zakat
sudo certbot --nginx -d NEW_DOMAIN -d www.NEW_DOMAIN --redirect -m you@example.com --agree-tos --no-eff-email
```

Also update `APP_URL`, `VITE_REVERB_HOST`, `MAIL_FROM_ADDRESS` in
`/var/www/j-zakat/.env`, then `npm run build` via `deploy.sh`.

---

## Troubleshooting

| Symptom | Check |
|---|---|
| `502 Bad Gateway` | `systemctl status php8.5-fpm`, `tail /var/log/nginx/j-zakat-error.log` |
| Login does not stick | HTTPS active, `APP_URL` is https, `SESSION_SECURE_COOKIE=true` |
| WebSocket 404 / failed | `supervisorctl status j-zakat-reverb`, `wsPath` in the built JS, `VITE_REVERB_PATH=/ws`, `/ws/` Nginx block |
| WebSocket connects but no events | `tail /var/log/j-zakat/reverb.log`; server-side publish uses `REVERB_HOST=127.0.0.1:8080` |
| Queue jobs run twice | `DB_QUEUE_RETRY_AFTER=1260`, worker `--timeout=1200`, then `php artisan config:cache` + `queue:restart` |
| `SQLSTATE access denied` | `/root/j-zakat-db-pass.txt`, `/etc/j-zakat-db.cnf`, then `php artisan config:clear` |
| Super admin seeder says email not set | it ran after `config:cache`; run `config:clear`, seed, then `config:cache` |
| OCR `Illegal instruction` | no AVX → `OCR_ENGINE=tesseract` in `ocr-service/.env` |
| First OCR times out | models still downloading: `docker compose logs -f` in `ocr-service/` |
| Mail not delivered | SMTP credentials, `MAIL_FROM_ADDRESS` domain, SPF/DKIM |

Logs:

```bash
tail -f /var/log/j-zakat/queue.log
tail -f /var/log/j-zakat/reverb.log
tail -f /var/www/j-zakat/storage/logs/laravel-$(date +%F).log
tail -f /var/log/nginx/j-zakat-error.log
```

## Files in this directory

| File | Purpose |
|---|---|
| `provision.sh` | One-shot server setup (this is the entry point) |
| `deploy.sh` | Build/migrate/cache/restart on every release |
| `env.production.example` | Reference for the generated `.env` |
| `nginx-j-zakat.conf` | Nginx site with the `/ws` Reverb proxy |
| `supervisor-j-zakat.conf` | Queue worker + Reverb programs |
| `php-j-zakat.ini` | PHP upload/memory limits |
| `backup.sh` | MySQL + uploads backup |
