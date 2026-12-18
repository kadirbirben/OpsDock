# OpsDock — Kurulum ve Canlı Yayın Rehberi / Installation & Deployment Guide (TR / EN)

> 📋 **Tüm gereksinimler ve resmi indirme linkleri / All requirements & official download links:** [REQUIREMENTS_AND_LINKS.md](./REQUIREMENTS_AND_LINKS.md)

## 🇹🇷 Türkçe Hızlı Kurulum Özeti

1. **Gerekli yazılımları kurun:** [PHP 8.2/8.3](https://windows.php.net/download/) *(Windows için [VC++ x64](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist))*, [Composer 2.x](https://getcomposer.org/download/), [Git](https://git-scm.com/downloads) ve canlı ortam için [PostgreSQL 16/18](https://www.postgresql.org/download/).
2. **Lokal Demo (2 Dakika — SQLite):** Depoyu klonlayıp Windows'ta `.\demo.bat`, Linux/macOS'ta `chmod +x demo.sh && ./demo.sh` çalıştırın; `http://127.0.0.1:8000` adresinden tek tıkla rol seçerek test edin.
3. **Canlı Kurulum (Ubuntu Nginx veya Windows IIS):**
   - `composer install --no-dev --optimize-autoloader` çalıştırın.
   - `.env.example` dosyasını `.env` olarak kopyalayıp `DEMO_MODE=false`, `APP_ENV=production`, `APP_DEBUG=false` ve PostgreSQL bilgilerinizi girin.
   - `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link` ve `php artisan config:cache` komutlarını çalıştırın.
   - Web sunucusu kök dizinini mutlaka **`/public`** klasörüne yönlendirin ([IIS URL Rewrite 2.1](https://www.iis.net/downloads/microsoft/url-rewrite) veya [Nginx](https://nginx.org/en/download.html)).
   - Her 1 dakikada bir `php artisan schedule:run` çalışacak şekilde Cron (Linux) veya Task Scheduler (Windows) ekleyin.

---

## 🇬🇧 Detailed English Guide

This tutorial covers both **2-minute local testing (SQLite)** and **production deployment** on **Ubuntu (Nginx + PHP-FPM + PostgreSQL)** and **Windows Server (IIS + FastCGI + PostgreSQL)**.

---

## 1. Prerequisites

| Component | Minimum Version | Required Extensions / Notes |
| :--- | :--- | :--- |
| **PHP** | 8.2+ (8.3 recommended) | `pdo_sqlite` or `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `curl` (optional: `ldap`, `snmp`) |
| **Composer** | 2.x | Dependency management |
| **Database** | SQLite 3 (demo) or PostgreSQL 16/18 (production) | MySQL 8+ is also supported by Laravel |
| **Web Server** | Nginx + PHP-FPM (Linux) or IIS + FastCGI (Windows) | Document root MUST point to `/public` |

---

## 2. Quick Local Demo (2 Minutes — SQLite)

### Windows
```powershell
git clone https://github.com/kadirbirben/OpsDock.git
cd opsdock
.\demo.bat
```

### Linux / macOS
```bash
git clone https://github.com/kadirbirben/OpsDock.git
cd opsdock
chmod +x demo.sh && ./demo.sh
```

Open **http://127.0.0.1:8000** and click any **1-Click Role Button** on the login page (`admin@example.com`, `it@example.com`, `erp@example.com`, `manager@example.com`, `user@example.com` — password: `password`).

---

## 3. Production Deployment — Ubuntu (Nginx + PHP 8.3 + PostgreSQL)

### Step 1: Install Packages
```bash
sudo apt update
sudo apt install -y nginx postgresql php8.3-fpm php8.3-cli php8.3-pgsql \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-ldap php8.3-snmp unzip git
```

### Step 2: Create PostgreSQL Database
```bash
sudo -u postgres psql -c "CREATE DATABASE opsdock;"
sudo -u postgres psql -c "CREATE USER opsdock_user WITH ENCRYPTED PASSWORD 'CHANGE_ME_STRONG_PASSWORD';"
sudo -u postgres psql -c "GRANT ALL PRIVILEGES ON DATABASE opsdock TO opsdock_user;"
sudo -u postgres psql -d opsdock -c "GRANT ALL ON SCHEMA public TO opsdock_user;"
```

### Step 3: Clone & Configure Application
```bash
cd /var/www
sudo git clone https://github.com/kadirbirben/OpsDock.git
cd opsdock
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` for production:
```env
APP_ENV=production
APP_DEBUG=false
DEMO_MODE=false
APP_URL=https://itsm.example.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=opsdock
DB_USERNAME=opsdock_user
DB_PASSWORD=CHANGE_ME_STRONG_PASSWORD
```

Run migrations, seed initial roles/admin, and cache config:
```bash
php artisan migrate --force
php artisan db:seed --force   # Creates default roles & demo admin (change password immediately!)
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache public/uploads
```

### Step 4: Nginx Virtual Host (`/etc/nginx/sites-available/opsdock`)
```nginx
server {
    listen 80;
    server_name itsm.example.com;
    root /var/www/opsdock/public;
    index index.php;

    client_max_body_size 30M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Enable and reload Nginx:
```bash
sudo ln -s /etc/nginx/sites-available/opsdock /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

### Step 5: Scheduler Cron Job
```bash
sudo crontab -u www-data -e
```
Add:
```cron
* * * * * cd /var/www/opsdock && php artisan schedule:run >> /dev/null 2>&1
```

---

## 4. Production Deployment — Windows Server (IIS + FastCGI)

1. Install **IIS** with **CGI** and **IIS URL Rewrite 2.1**.
2. Install **PHP 8.3 (Non-Thread-Safe)** to `C:\php` and enable `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `curl` in `php.ini`. Set `upload_max_filesize = 30M` and `post_max_size = 32M`.
3. Copy `opsdock` to `C:\inetpub\opsdock`, run `composer install --no-dev`, configure `.env`, and run `php artisan migrate --force` + `php artisan storage:link`.
4. Grant **Modify** permissions on `storage`, `bootstrap\cache`, and `public\uploads` to `IIS_IUSRS`.
5. In IIS Manager, point the Site **Physical Path** to `C:\inetpub\opsdock\public` (Laravel's `public\web.config` is already included).
6. In **Windows Task Scheduler**, create a task running every **1 minute**:
   - **Program:** `C:\php\php.exe`
   - **Arguments:** `C:\inetpub\opsdock\artisan schedule:run`

---

## 5. Troubleshooting

- **Uploaded floor plans or attachments return 404:** Run `php artisan storage:link` and check write permissions on `public/uploads` and `storage/app/public`.
- **Permission denied on `storage/logs`:** Ensure web server user (`www-data` or `IIS_IUSRS`) owns `storage/` and `bootstrap/cache/`.
- **Emails are not sending:** Check `MAIL_MAILER=smtp` in `.env` and ensure `php artisan schedule:run` is running if `QUEUE_CONNECTION=database`.
- **Reset demo data:** While `DEMO_MODE=true`, run `php artisan demo:reset`.
