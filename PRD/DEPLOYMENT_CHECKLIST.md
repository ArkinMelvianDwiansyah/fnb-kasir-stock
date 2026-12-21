# Panduan Deployment & Checklist

**Versi**: 1.1  
**Terakhir Diperbarui**: 2026-07-27  
**Status**: Aktif  

> [!IMPORTANT]
> **Changelog v1.1:** Spek VPS minimum dinaikkan dari 2GB/1vCPU ke 4GB/2vCPU untuk mendukung katalog 2000+ produk dengan beberapa terminal kasir aktif bersamaan (lihat alasan di §1). Konfigurasi PHP-FPM dan MySQL di §3 disesuaikan mengikuti spek baru.

## 1. Prasyarat (Prerequisites)
Pastikan server tujuan memenuhi spesifikasi berikut:
- **OS**: Ubuntu 22.04 LTS (atau lebih baru)
- **Spesifikasi Minimal VPS**: **4GB RAM, 2 vCPU** (naik dari 2GB/1vCPU). Dengan 1 vCPU, Nginx + PHP-FPM + MySQL + Redis + Supervisor worker berebut CPU yang sama — begitu ada beberapa terminal kasir aktif bersamaan plus admin buka laporan, CPU jadi bottleneck duluan sebelum database kerepotan. 2 vCPU memberi ruang bagi PHP-FPM dan MySQL berjalan tanpa saling menunggu.
- **Perangkat Lunak**:
  - PHP 8.3 & PHP-FPM
  - MySQL 8.0+ atau MariaDB setara
  - Redis Server
  - Nginx Server
  - Composer (v2)
  - Node.js 18+ & NPM
  - Supervisor
- **Domain & SSL**: Domain aktif yang diarahkan ke IP server dan sertifikat SSL (Let's Encrypt).

## 2. Checklist Deployment Saat Ini (aaPanel)
Lakukan hal-hal berikut di lingkungan server (atau via CI/CD):
- [x] Ubah environment: `APP_ENV=production` dan `APP_DEBUG=false`
- [x] Konfigurasi variabel `.env` dengan kredensial produksi nyata (DB, Redis, Email)
- [x] Tarik kode dari Git repository ke server
- [x] Jalankan: `composer install --optimize-autoloader --no-dev`
- [x] Bangun aset frontend: `npm run build` (atau upload hasil build lokal)
- [x] Jalankan migrasi basis data: `php artisan migrate:fresh --seed`
- [ ] Bersihkan dan cache konfigurasi: `php artisan config:cache`
- [ ] Bersihkan dan cache rute: `php artisan route:cache`
- [ ] Bersihkan dan cache view: `php artisan view:cache`
- [ ] Kompresi gambar/aset (Gunakan format WebP untuk logo/gambar statis jika ada)
- [ ] Setup Redis Extension di aaPanel
- [ ] Setup Supervisor Worker di aaPanel
- [ ] Setup Cronjob (Scheduler) di aaPanel

## 3. Konfigurasi Server (Server Configuration)

> **Catatan untuk aaPanel:** Konfigurasi di bawah ini (Nginx, PHP-FPM, MySQL, Supervisor) dapat dilakukan langsung melalui antarmuka grafis (GUI) aaPanel pada menu App Store dan Website settings. Panduan detail khusus aaPanel terdapat di file `deployment/01_aapanel_deployment_guide.md`.


### Nginx Config (`/etc/nginx/sites-available/arkin`)
```nginx
server {
    listen 80;
    server_name pos.arkin.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name pos.arkin.com;
    root /var/www/arkin/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    # SSL Configuration by Certbot will go here...

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### PHP-FPM Pool Config (`/etc/php/8.3/fpm/pool.d/www.conf`)
```ini
; Optimasi untuk server 4GB RAM / 2 vCPU (revisi untuk katalog 2000+ produk)
pm = dynamic
pm.max_children = 40
pm.start_servers = 8
pm.min_spare_servers = 8
pm.max_spare_servers = 16
pm.max_requests = 500

php_admin_value[memory_limit] = 256M
php_admin_value[opcache.enable] = 1
php_admin_value[opcache.memory_consumption] = 128
php_admin_value[opcache.interned_strings_buffer] = 16
php_admin_value[opcache.max_accelerated_files] = 10000
php_admin_value[opcache.validate_timestamps] = 0 ; Diaktifkan kembali saat deploy (re-cache)
```

### MySQL Config (`/etc/mysql/mysql.conf.d/mysqld.cnf`)
```ini
[mysqld]
# Alokasi buffer pool sekitar 30-40% dari total RAM (untuk 4GB VPS)
innodb_buffer_pool_size = 1536M
# Mengaktifkan Slow Query Log
slow_query_log = 1
slow_query_log_file = /var/log/mysql/mysql-slow.log
long_query_time = 2
```

### Supervisor Config (Worker Queue) (`/etc/supervisor/conf.d/arkin-worker.conf`)
```ini
[program:arkin-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/arkin/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/log/arkin-worker.log
stopwaitsecs=3600
```

### Crontab Laravel Scheduler
Tambahkan ke cron user `www-data` (`crontab -e -u www-data`):
```bash
* * * * * cd /var/www/arkin && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Setup SSL/HTTPS
Jalankan perintah certbot untuk mengatur SSL Let's Encrypt secara otomatis.
```bash
sudo apt install certbot python3-certbot-nginx
sudo certbot --nginx -d pos.arkin.com
```

## 5. Konfigurasi Firewall (UFW)
Pastikan hanya port esensial yang terbuka.
```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh     # Port 22
sudo ufw allow http    # Port 80
sudo ufw allow https   # Port 443
sudo ufw enable
```

## 6. Script Deployment Pertama (First Deploy Script)
Simpan sebagai `first-deploy.sh`:
```bash
#!/bin/bash
echo "Menjalankan deployment awal..."
cd /var/www/arkin
cp .env.example .env
# [USER ACTION] Configure .env here!
composer install --optimize-autoloader --no-dev
php artisan key:generate
php artisan storage:link
npm install
npm run build
php artisan migrate --seed --force
chown -R www-data:www-data /var/www/arkin
chmod -R 775 storage bootstrap/cache
echo "Deployment awal selesai!"
```

## 7. Script Update (Zero-Downtime / Routine Deployment)
Simpan sebagai `deploy.sh`:
```bash
#!/bin/bash
set -e

echo "Memulai proses update aplikasi..."
cd /var/www/arkin

# Masuk ke mode maintenance
php artisan down --render="errors::503"

# Tarik kode terbaru
git pull origin main

# Install dependencies (jika ada yang baru)
composer install --optimize-autoloader --no-dev

# Jalankan migrasi
php artisan migrate --force

# Bersihkan dan re-cache
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart worker & FPM
sudo supervisorctl restart arkin-worker:*
sudo systemctl reload php8.3-fpm

# Keluar dari mode maintenance
php artisan up

echo "Update selesai dan berhasil!"
```

## 8. Verifikasi Pasca-Deployment (Post-Deployment)
Setelah deploy, cek hal-hal berikut:
- [ ] Halaman depan/login termuat dengan benar (HTTP 200 OK)
- [ ] Berhasil login menggunakan akun administrator / kasir
- [ ] Buat 1 transaksi pengujian (Test transaction) dan berhasil
- [ ] Coba print struk pada transaksi pengujian
- [ ] Cek halaman Laporan, pastikan data termuat dengan benar
- [ ] Pastikan indikator gembok hijau HTTPS aktif tanpa *mixed content*
- [ ] Periksa `/storage/logs/laravel.log` pastikan tidak ada error *fatal* saat sistem baru dihidupkan
- [ ] Cek status queue worker `sudo supervisorctl status` pastikan RUNNING
- [ ] Cek Laravel scheduler berfungsi dengan baik (contoh: log rotasi harian/backup DB)

## 9. Prosedur Rollback
Jika terjadi error kritis pasca-deployment:
1. Segera aktifkan mode maintenance: `php artisan down`
2. Kembalikan kode melalui Git: `git checkout <commit-sebelumnya>` atau `git reset --hard <commit-sebelumnya>`
3. Jalankan rollback migrasi (jika database berubah): `php artisan migrate:rollback --step=1` (Sesuaikan dengan jumlah batch).
4. Kosongkan cache: `php artisan optimize:clear`
5. Matikan mode maintenance: `php artisan up`

## 10. Strategi Pencadangan (Backup Strategy)
- **Database Backup**: Gunakan package seperti `spatie/laravel-backup` untuk mem-backup database ke Amazon S3 atau Google Drive setiap hari jam 00:00 (via Laravel Scheduler).
- **File Backup**: Pencadangan rutin menggunakan `rsync` dari folder *storage* dan *database dumps* ke server eksternal minimal seminggu sekali.

## 11. Monitoring & Pemantauan
- Buat sebuah API *Health Check* endpoint khusus, misalnya `/api/health`, yang mengembalikan `{status: 'ok', db: true, redis: true}`.
- Gunakan layanan eksternal (seperti UptimeRobot atau Pingdom) untuk mengecek endpoint tersebut setiap 5 menit.
- Pantau *error logging* melalui layanan seperti Sentry atau Bugsnag untuk melacak *exception* yang dialami pengguna.

## 12. Manajemen Rilis & Changelog

Proyek ini menggunakan standar [Semantic Versioning](https://semver.org/lang/id/) (MAJOR.MINOR.PATCH) untuk setiap perilisan:
- **MAJOR**: Perubahan besar yang tidak kompatibel ke belakang (breaking changes).
- **MINOR**: Penambahan fitur baru yang kompatibel ke belakang (backwards-compatible).
- **PATCH**: Perbaikan bug (bug fixes) yang kompatibel ke belakang.

Semua perubahan sistem dicatat di file `CHANGELOG.md` menggunakan format [Keep a Changelog](https://keepachangelog.com/id/1.0.0/). Format ini mencakup bagian `[Unreleased]` untuk perubahan yang belum rilis, serta rincian seperti `Ditambahkan`, `Diubah`, `Dihapus`, dan `Diperbaiki`.

## 13. CI/CD Pipeline (GitHub Actions)

Otomatisasi pengujian, build, dan deployment menggunakan GitHub Actions. Pipeline ini memastikan kode yang digabungkan ke `main` stabil dan otomatis dirilis ke server produksi.

### Penjelasan Tahapan (Pipeline Stages)
1. **test**: Menjalankan *environment* berisi database MySQL dan Redis untuk mengeksekusi PHPUnit (dengan target coverage 60%) dan analisis kode statis menggunakan PHPStan.
2. **build-assets**: Membangun aset frontend dengan Node.js dan Vite, serta melakukan verifikasi ukuran *bundle* untuk memastikan tidak ada penambahan beban signifikan pada frontend.
3. **deploy**: Mengeksekusi script SSH ke server produksi untuk menarik perubahan terbaru, menginstal *dependencies*, melakukan migrasi database, dan mengatur ulang layanan (queue worker, dll.). Hanya berjalan saat push/merge ke branch `main`.

### Konfigurasi GitHub Secrets
Agar tahapan deployment berjalan lancar, tambahkan variabel rahasia berikut di repositori GitHub (Settings > Secrets and variables > Actions):
- `SERVER_HOST`: IP atau hostname server produksi.
- `SERVER_USER`: Username SSH untuk server produksi (misal: `ubuntu` atau `root`).
- `SERVER_SSH_KEY`: Private SSH Key yang memiliki akses ke server.

### Aturan Proteksi Branch (Branch Protection Rules)
Sangat direkomendasikan untuk menerapkan Branch Protection pada branch `main`:
- **Require pull request reviews before merging**: Cegah *push* langsung.
- **Require status checks to pass before merging**: Pastikan job `test` dan `build-assets` berstatus *passed* sebelum Pull Request bisa di-merge.

### Contoh Konfigurasi `deploy.yml`

```yaml
# .github/workflows/deploy.yml
name: CI/CD Pipeline

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  test:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_DATABASE: testing
          MYSQL_ROOT_PASSWORD: password
        ports:
          - 3306:3306
      redis:
        image: redis:7
        ports:
          - 6379:6379
    steps:
      - uses: actions/checkout@v4
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: mbstring, pdo_mysql, redis
          coverage: xdebug
      - name: Install Dependencies
        run: composer install --prefer-dist --no-progress
      - name: Copy .env
        run: cp .env.testing .env
      - name: Generate Key
        run: php artisan key:generate
      - name: Run Tests
        run: php artisan test --coverage-min=60
      - name: Run PHPStan
        run: vendor/bin/phpstan analyse

  build-assets:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - name: Setup Node.js
        uses: actions/setup-node@v4
        with:
          node-version: '20'
          cache: 'npm'
      - run: npm ci
      - run: npm run build
      - name: Check bundle size
        run: |
          MAX_SIZE=512000  # 500KB
          ACTUAL=$(du -sb public/build | cut -f1)
          if [ $ACTUAL -gt $MAX_SIZE ]; then
            echo "Bundle size $ACTUAL exceeds budget $MAX_SIZE"
            exit 1
          fi

  deploy:
    needs: [test, build-assets]
    if: github.ref == 'refs/heads/main' && github.event_name == 'push'
    runs-on: ubuntu-latest
    steps:
      - name: Deploy to Production
        uses: appleboy/ssh-action@v1
        with:
          host: ${{ secrets.SERVER_HOST }}
          username: ${{ secrets.SERVER_USER }}
          key: ${{ secrets.SERVER_SSH_KEY }}
          script: |
            cd /var/www/arkin-pos
            git pull origin main
            composer install --no-dev --optimize-autoloader
            php artisan migrate --force
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            npm ci && npm run build
            sudo supervisorctl restart arkin-worker:*
            php artisan queue:restart
```
