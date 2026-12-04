# CargoTrace Maritime — Production Deployment & Operations Guide

This guide covers safe deployment of **CargoTrace Maritime** on **VPS (Ubuntu + Nginx + PHP 8.2/8.3 FPM + MariaDB)** and **Shared Hosting / cPanel**.

---

## 1. Pre-Deployment Checklist

1. Ensure PHP `>= 8.2` with required extensions: `pdo_mysql`, `mbstring`, `openssl`, `xml`, `simplexml`, `curl`, `tokenizer`, `ctype`, `fileinfo`, `bcmath`.
2. Verify all automated tests pass locally:
   ```bash
   php artisan test --stop-on-failure
   ```
3. Build production frontend bundles before packaging/uploading (or build on the server):
   ```bash
   npm ci --omit=dev
   npm run build
   composer install --no-dev --optimize-autoloader
   ```
4. Never commit `.env` or personal database backups to Git. Copy `.env.production.example` to `.env` directly on the target server and set:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` generated via `php artisan key:generate`
   - `SESSION_SECURE_COOKIE=true` (when served over HTTPS)
   - `SANCTUM_STATEFUL_DOMAINS=your-domain.com`
   - Strong database credentials (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
   - `CARGOTRACE_AIS_DRIVER=disabled` (or commercial AIS key/URL if provisioned).

---

## 2. Database Backup, Migration & Master Seeding

Always take a backup **before** applying migrations in production:

```bash
mysqldump -u cargotrace_app -p cargotrace_prod > backup_$(date +%Y%m%d_%H%M%S).sql
```

Apply additive migrations safely (NEVER run `migrate:fresh` or `db:wipe` on production):

```bash
php artisan migrate --force
php artisan db:seed --class=DatabaseSeeder --force
```

Create the initial production Administrator account securely without putting credentials in code:

```bash
php artisan cargotrace:create-user
```

---

## 3. VPS Deployment (Nginx + PHP-FPM + Supervisor)

1. Point Nginx `root` directly to the `/public` directory (`C:\...\public` -> `/var/www/cargotrace/public`):
   ```nginx
   server {
       listen 443 ssl http2;
       server_name maritime.yourdomain.example;
       root /var/www/cargotrace/public;
       index index.php;

       add_header X-Frame-Options "SAMEORIGIN" always;
       add_header X-Content-Type-Options "nosniff" always;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location ~ \.php$ {
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
           fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
           include fastcgi_params;
       }

       location ~ /\.(?!well-known).* {
           deny all;
       }
   }
   ```
2. Cache production Laravel configuration, routes, and Blade templates:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan storage:link
   ```
3. Optional queue worker (if `QUEUE_CONNECTION=database`) & Reverb WebSocket daemon via Supervisor:
   ```ini
   [program:cargotrace-worker]
   command=php /var/www/cargotrace/artisan queue:work --sleep=3 --tries=3 --max-time=3600
   autostart=true
   autorestart=true
   user=www-data
   ```
   If Reverb is not deployed on the server, leave `BROADCAST_CONNECTION=log` and `VITE_REVERB_APP_KEY=` empty so the frontend runs gracefully without WebSocket console errors.
4. Set cron scheduler (`* * * * * cd /var/www/cargotrace && php artisan schedule:run >> /dev/null 2>&1`).

---

## 4. cPanel / Shared Hosting Setup

1. Upload application files above `public_html` (e.g., `/home/user/cargotrace/`).
2. Symlink `public_html` to `/home/user/cargotrace/public` OR place compiled `public/` contents inside `public_html` and adjust `public_html/index.php` paths (`__DIR__.'/../cargotrace/vendor/autoload.php'`).
3. Keep `.env` outside the web root with `0600` permissions.
4. Ensure `storage/` and `bootstrap/cache/` are writable (`0775`).
5. Set `BROADCAST_CONNECTION=log` and leave `VITE_REVERB_APP_KEY` blank in shared hosting environments that do not allow persistent WebSocket ports.

---

## 5. Post-Deployment Smoke Verification

1. Verify `GET /up` returns HTTP 200.
2. Sign in at `/login` as Administrator and check:
   - `/dashboard` loads KPI counts, Chart.js distribution, and Leaflet maritime map.
   - `/vessels`, `/ports`, `/voyages`, `/containers`, `/manifests`, `/maritime-news`, `/admin/users` load with HTTP 200.
3. Verify `/api/login` returns a Sanctum token and `/api/shipments` enforces role scope.
4. Check `storage/logs/laravel.log` for zero runtime errors.

---

## 6. Rollback Procedure

If a release causes an issue after deployment:

```bash
php artisan down
git checkout <previous-verified-commit-or-release>
composer install --no-dev --optimize-autoloader
php artisan migrate:rollback --step=10 --force
mysql -u cargotrace_app -p cargotrace_prod < backup_TIMESTAMP.sql   # if schema rollback requires snapshot restore
php artisan config:clear && php artisan route:clear && php artisan view:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```
