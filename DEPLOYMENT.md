# WebhookLab — Production Deployment & Operations Guide

WebhookLab is a high-security, developer-first HTTP testing and inbound webhook capture platform. This guide covers the end-to-end production deployment, server hardening, database maintenance, and operational management.

---

## 1. System Requirements & Architecture

- **Operating System:** Ubuntu 22.04 LTS / Debian 12 / Rocky Linux 9 / Windows Server
- **PHP Version:** PHP 8.2+ or 8.3+ (CLI & FPM) with extensions:
  - `pdo_mysql`, `curl`, `mbstring`, `openssl`, `json`, `filter`
- **Database:** MySQL 8.0+ or MariaDB 10.11+ (InnoDB engine, utf8mb4 character set)
- **Web Server:** Nginx (recommended with PHP-FPM) or Apache 2.4+ / LiteSpeed
- **Firewall & Network:** Outbound egress firewall blocking internal private ranges (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `127.0.0.0/8`, `169.254.169.254`)

---

## 2. Directory Layout & Document Root Isolation

Strict zero-trust document root isolation is mandatory:

```
/var/www/webhooklab/              <-- Project Root (RESTRICTED, NEVER EXPOSED TO WEB)
├── .env                         <-- Environment secrets (chmod 600, owner www-data)
├── app/                         <-- MVC Application source
├── bin/                         <-- CLI tooling (migrate, create-admin, backup, restore)
├── config/                      <-- Static PHP config files
├── database/                    <-- Migrations
├── storage/                     <-- Logs and backups (chmod 750, www-data)
│   ├── logs/
│   └── backups/
└── public/                      <-- ONLY THIS DIRECTORY IS EXPOSED VIA HTTP/HTTPS
    ├── index.php                <-- Single Front Controller
    └── assets/                  <-- Static public assets
```

---

## 3. Web Server Configurations

### Nginx Configuration (`/etc/nginx/sites-available/webhooklab.conf`)

```nginx
server {
    listen 80;
    server_name webhooklab.yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name webhooklab.yourdomain.com;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/webhooklab.yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/webhooklab.yourdomain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # STRICT PUBLIC ISOLATION
    root /var/www/webhooklab/public;
    index index.php;

    # Body size limits (aligned with application limits)
    client_max_body_size 2M;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # Block access to hidden files and dotfiles
    location ~ /\. {
        deny all;
        access_log off;
        log_not_found off;
    }

    # Static assets caching
    location ~* \.(css|js|jpg|jpeg|png|gif|ico|svg|woff|woff2)$ {
        expires 30d;
        add_header Cache-Control "public, no-transform";
    }

    # Front Controller Routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM Execution
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
        fastcgi_connect_timeout 10s;
        fastcgi_read_timeout 30s;
    }
}
```

### Apache / cPanel Shared & VPS Hosting

WebhookLab works cleanly on cPanel out of the box using the root [.htaccess](.htaccess) and [public/.htaccess](public/.htaccess):

1. **Recommended Document Root Setup (Addon Domain / Subdomain):**
   - Point your domain or subdomain **Document Root** in cPanel (`Domains -> Create/Manage`) directly to `/home/<cpanel_user>/webhooklab/public`.
   - Upload the repository to `/home/<cpanel_user>/webhooklab` (outside `public_html`).

2. **Alternative `public_html/` Upload (Primary Domain):**
   - If uploading directly into `/home/<cpanel_user>/public_html/`, keep all files intact including the root `.htaccess` and `public/.htaccess`.
   - Root `.htaccess` automatically disables directory listing (`Options -Indexes`), allows cPanel AutoSSL (`/.well-known/`), blocks direct HTTP access to `.env`, `.git`, `app/`, `config/`, `database/`, `routes/`, `storage/`, `bin/`, and `tests/`, and forwards traffic into `public/`.

3. **cPanel Database & Environment Setup:**
   - In **cPanel -> MySQL Database Wizard**, create a database (e.g. `cpaneluser_webhooklab`) and database user with **All Privileges**.
   - Copy `.env.example` to `.env` (permissions `0600`) and set:
     - `APP_ENV=production`
     - `APP_DEBUG=false`
     - `APP_URL=https://yourdomain.com`
     - `APP_KEY=<32+ byte random key>`
     - `DB_HOST=127.0.0.1`, `DB_DATABASE=cpaneluser_webhooklab`, `DB_USERNAME=...`, `DB_PASSWORD=...`
     - `SESSION_SECURE_COOKIE=true`

4. **PHP Version & Terminal Commands (cPanel -> MultiPHP Manager & Terminal):**
   - Select **PHP 8.2** or **8.3** with `pdo_mysql`, `curl`, `mbstring`, `openssl`, `json` enabled.
   - Run in cPanel Terminal:
     ```bash
     cd /home/<cpanel_user>/webhooklab
     chmod -R 750 storage
     php bin/migrate.php
     php bin/create-admin.php
     php bin/cpanel-check.php
     ```

5. **Post-Deploy Setup:**
   - Log in at `https://yourdomain.com/login` with your Super Admin credentials -> opens `/admin`.
   - Configure **SMTP & Email** (`/admin/smtp`) for Welcome, 6-Digit OTP, and Password Reset emails.
   - Choose **Platform Mode & Plans** (`/admin/plans`): Fully Free or Paid with Plans.

---

## 4. Installation & Initial Setup

1. **Clone and set permissions:**
   ```bash
   cd /var/www/webhooklab
   chown -R www-data:www-data /var/www/webhooklab
   chmod -R 750 /var/www/webhooklab/storage
   ```

2. **Configure Environment:**
   ```bash
   cp .env.example .env
   chmod 600 .env
   # Edit .env with your MySQL credentials, domain URL, and production flags:
   # APP_ENV=production
   # APP_DEBUG=false
   # SESSION_SECURE_COOKIE=true
   ```

3. **Run Migrations:**
   ```bash
   php bin/migrate.php
   ```

4. **Bootstrap Initial Super Admin:**
   ```bash
   php bin/create-admin.php
   # Follow interactive prompts to set administrator name, email, and secure password.
   # Verify the account is created, then safeguard the credentials.
   ```

---

## 5. Security & Egress Firewall Hardening

While WebhookLab features multi-layered application-level SSRF defense (`UrlSafetyService` and DNS pinning via `CURLOPT_RESOLVE`), defense-in-depth requires kernel-level egress network filtering.

### Linux `iptables` / `nftables` Outbound Egress Filter

Apply egress rules to prevent PHP-FPM from reaching internal cloud metadata or local subnet IPs:

```bash
# Block AWS/GCP/Azure link-local metadata (169.254.169.254)
iptables -A OUTPUT -m owner --uid-owner www-data -d 169.254.169.254/32 -j REJECT --reject-with icmp-admin-prohibited

# Block RFC1918 private subnets
iptables -A OUTPUT -m owner --uid-owner www-data -d 10.0.0.0/8 -j REJECT
iptables -A OUTPUT -m owner --uid-owner www-data -d 172.16.0.0/12 -j REJECT
iptables -A OUTPUT -m owner --uid-owner www-data -d 192.168.0.0/16 -j REJECT

# Block loopback except for local MySQL port 3306
iptables -A OUTPUT -m owner --uid-owner www-data -d 127.0.0.1 -p tcp --dport 3306 -j ACCEPT
iptables -A OUTPUT -m owner --uid-owner www-data -d 127.0.0.1 -j REJECT
```

---

## 6. Backup & Restore Procedures

WebhookLab includes automated CLI backup and restore tools in `bin/`:

### Automated Backup Command
```bash
php bin/backup.php
```
- Creates full atomic SQL backup in `storage/backups/webhooklab_backup_YYYYMMDD_HHMMSS.sql`.

### Recommended Daily Backup Cron Job (`/etc/cron.d/webhooklab-backup`)
```cron
# Run daily database backup at 03:00 UTC and retain 30 days of archives
0 3 * * * www-data php /var/www/webhooklab/bin/backup.php >> /var/www/webhooklab/storage/logs/cron.log 2>&1
0 4 * * * www-data find /var/www/webhooklab/storage/backups -name "webhooklab_backup_*.sql" -mtime +30 -delete
```

### Restore Procedure
```bash
# Automatically restores from the most recent backup:
php bin/restore.php

# Or specify an explicit backup file:
php bin/restore.php /var/www/webhooklab/storage/backups/webhooklab_backup_20261130_210434.sql
```

---

## 7. Operational Health & Monitoring

- **Health Endpoint:** `GET /health` and `GET /api/health` return HTTP 200 and JSON status `{ "status": "ok", "app": "WebhookLab", "timestamp": ... }`.
- **System Logs:** Stored in `storage/logs/app.log`. Includes sanitized messages with automated PII and payload redaction.
- **Admin Dashboard:** Access at `/admin` for real-time aggregate activity charts, 2xx/4xx/5xx status distribution, active tenants, and storage metrics.
