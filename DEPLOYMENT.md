# Construction Building ERP SaaS – Production Deployment Guide

## 1. Server Requirements
- PHP **8.3+** (`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`)
- MySQL **8.0+**
- Node.js **20+** & NPM (for building Vite assets)
- Composer **2.x**
- Nginx or Apache with HTTPS (TLS 1.2+)
- Supervisor (for queue workers) & Cron (for scheduled tasks)

---

## 2. Environment Configuration (`.env`)
```env
APP_NAME="Construction ERP SaaS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://erp.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=construction_erp_saas
DB_USERNAME=erp_user
DB_PASSWORD=STRONG_PASSWORD_HERE

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=your_user
MAIL_PASSWORD=your_password
MAIL_FROM_ADDRESS="noreply@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

---

## 3. Deployment Steps
```bash
# 1. Install PHP & JS dependencies
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 2. Generate app key (first deploy only)
php artisan key:generate --force

# 3. Run database migrations
php artisan migrate --force

# 4. Link public storage (company logos)
php artisan storage:link

# 5. Cache config, routes, and views
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

## 4. Queue Worker Setup (Supervisor)
Create `/etc/supervisor/conf.d/construction-erp-worker.conf`:
```ini
[program:construction-erp-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/Construction-Building-ERP-SaaS/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/html/Construction-Building-ERP-SaaS/storage/logs/worker.log
stopwaitsecs=3600
```
Reload Supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start construction-erp-worker:*
```

---

## 5. Cron Setup (Laravel Scheduler)
Add to `www-data` crontab (`crontab -u www-data -e`):
```cron
* * * * * cd /var/www/html/Construction-Building-ERP-SaaS && php artisan schedule:run >> /dev/null 2>&1
```
Scheduled jobs in `routes/console.php`:
- `ProcessSubscriptionExpiryJob` (daily)
- `SendSubscriptionExpiryRemindersJob` (daily)
- `DispatchTenantScheduledChecksJob` (daily — low stock & site budget alerts)

---

## 6. Backup Strategy
1. **Database Daily Backup** (automated via cron):
   ```bash
   mysqldump --single-transaction --routines --triggers -u erp_user -p construction_erp_saas | gzip > /backups/db/erp_$(date +\%F).sql.gz
   ```
2. **Tenant Files Backup**:
   Back up `storage/app/private/tenants/` (payment proofs) and `storage/app/public/tenants/` (company logos) daily to off-site encrypted object storage (S3/Backblaze).
3. **Retention**: Keep 7 daily, 4 weekly, and 6 monthly snapshots, and test restores monthly.

---

## 7. Multi-Domain Reverse Proxy & SSL Configuration (Nginx / Caddy)
- **Nginx**: Configure `server_name erp.example.com *.erp.example.com <custom-domains>;` with SNI TLS certificates (Let's Encrypt / Certbot or Caddy automatic HTTPS). Forward `Host` and `X-Forwarded-Proto` headers to PHP-FPM/Laravel:
  ```nginx
  proxy_set_header Host $host;
  proxy_set_header X-Forwarded-Proto $scheme;
  proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
  ```
- **SSL Verification**: Domain DNS verification (`is_verified`) confirms ownership only; `ssl_status` must be set to `active` only after your reverse proxy / certificate manager issues a valid TLS certificate for that hostname.
