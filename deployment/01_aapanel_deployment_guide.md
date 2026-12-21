# 🚀 Panduan Anti-Gagal: Deploy Laravel ke aaPanel

Seringkali aplikasi Laravel berjalan sempurna di Localhost (Laragon/XAMPP) namun error saat di-upload ke server (aaPanel/cPanel). Hal ini biasanya disebabkan oleh 4 hal: **Path, Permissions, Environment, dan Assets**.

Ikuti checklist dan langkah-langkah di bawah ini untuk memastikan aplikasi Kasir Nusa Indah Anda berjalan lancar di aaPanel.

---

## 📦 Tahap 1: Persiapan di Local (Sebelum Upload)

Sebelum mengompres (ZIP) folder project Anda, pastikan beberapa hal ini sudah disiapkan:

1. **Build Assets (Penting!)**
   Di localhost, fitur UI (Tailwind & Alpine) dijalankan dengan `npm run dev`. Di server production, kita butuh file statisnya.

2. **Hapus Folder yang Tidak Perlu di-Zip**
   Saat membuat file `.zip`, pastikan folder `vendor` dan `node_modules` **TIDAK IKUT** di-zip (agar ukurannya ringan).
   - *Alternatif:* Anda juga bisa membiarkan folder `vendor` ikut di-zip jika tidak ingin repot menjalankan `composer install` di aaPanel. Tapi **jangan bawa `node_modules`**.

---

## 🌐 Tahap 2: Pengaturan Situs di aaPanel

1. **Add Site** di menu Website aaPanel.
2. Masukkan domain/subdomain Anda (misal: `kasir.nusaindah.com`).
3. Pilih **PHP Version** minimal **8.1** atau **8.2** (Sangat disarankan 8.2 untuk Laravel 11/10).
4. Buat Database MySQL sekalian dari menu tersebut.

---

## ⚙️ Tahap 3: Konfigurasi Folder & Direktori (CRITICAL)

Ini adalah sumber masalah 90% orang saat deploy Laravel:

1. **Upload File**
   Upload file `.zip` Anda ke direktori web (misal: `/www/wwwroot/kasir.nusaindah.com`) lalu ekstrak.

2. **Setting Document Root ke `/public`**
   - Buka pengaturan Website di aaPanel (klik nama domainnya).
   - Masuk ke tab **Site Directory**.
   - Di bagian **Running Directory**, ubah dari `/` menjadi `/public`.
   - Simpan. *(Jika ini terlewat, website akan menampilkan isi folder atau blank).*

3. **Setting URL Rewrite (Pseudo-static)**
   - Masih di pengaturan Website, masuk ke tab **URL rewrite**.
   - Pilih preset **Laravel** dari dropdown, lalu simpan. *(Jika ini terlewat, semua halaman selain halaman depan akan 404 Not Found).*

---

## 🔑 Tahap 4: Konfigurasi Environment (`.env`)

1. Copy file `.env.example` dan ubah namanya menjadi `.env` (jika belum ada).
2. Edit file `.env` melalui File Manager aaPanel, ubah baris berikut:
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://kasir.nusaindah.com
   ```
   *(Mengubah APP_DEBUG=false sangat krusial agar jika ada error di server, struktur direktori dan password database Anda tidak bocor ke publik).*

3. Masukkan kredensial Database (DB_DATABASE, DB_USERNAME, DB_PASSWORD) sesuai yang Anda buat di aaPanel.

---

## 🛠️ Tahap 5: Eksekusi Terminal (CLI) di aaPanel

Buka fitur **Terminal** di aaPanel, masuk ke folder project Anda:
`cd /www/wwwroot/kasir.nusaindah.com`

Jalankan perintah-perintah sakti ini berurutan:

1. **Install Dependencies PHP** (Jika folder `vendor` tidak Anda bawa dari local):
   ```bash
   composer install --optimize-autoloader --no-dev
   ```

2. **Generate Key & Migrate Database**:
   ```bash
   php artisan key:generate
   php artisan migrate
   ```

3. **Storage Link (Wajib untuk Gambar/Logo)**:
   ```bash
   php artisan storage:link
   ```
   *(Jika ini terlewat, semua gambar logo toko dan produk tidak akan muncul karena folder `storage` tersembunyi dari publik).*

4. **Clear & Cache Configuration**:
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 🔒 Tahap 6: Perbaikan Permissions (Izin Folder)

Laravel butuh hak akses menulis untuk menyimpan cache dan file upload. Di aaPanel, lakukan ini:

1. Buka Terminal aaPanel lagi.
2. Jalankan perintah ini untuk mengubah kepemilikan folder ke user web (biasanya `www` di aaPanel):
   ```bash
   chown -R www:www /www/wwwroot/kasir.nusaindah.com
   ```
3. Berikan akses _write_ ke folder khusus:
   ```bash
   chmod -R 775 /www/wwwroot/kasir.nusaindah.com/storage
   chmod -R 775 /www/wwwroot/kasir.nusaindah.com/bootstrap/cache
   ```

---

## 🐙 Tahap Tambahan: Workflow Menggunakan Git (Sangat Disarankan)

Secara garis besar, jika Anda mengikuti _rules_ (Tahap 2-6) di atas, aplikasi **pasti** sudah berjalan normal. Namun, menggunakan cara manual (ZIP) tentu sangat merepotkan jika nantinya ada banyak pembaruan (update/revisi).

Menggunakan **Git** adalah cara yang paling tepat! Berikut adalah alur kerjanya:

**Cara Profesional (Butuh NodeJS di aaPanel):**
1. Biarkan `.gitignore` apa adanya (mengabaikan `/public/build`).
2. Lakukan `git push` seperti biasa dari laptop.
3. Di aaPanel, pastikan Anda sudah menginstall ekstensi Node.js.
4. Saat ada pembaruan, masuk ke terminal aaPanel dan jalankan berurutan:
   ```bash
   git pull origin main
   composer install --no-dev
   npm install
   npm run build
   php artisan migrate
   ```

### Tips Cepat Update via aaPanel
Jika Anda pakai Git, tiap kali ada perbaikan kode:
1. Buka fitur **Terminal** di aaPanel.
2. `cd /www/wwwroot/kasir.nusaindah.com`
3. Lakukan `git pull` dan build dependencies.
4. Selesai! Web otomatis terupdate.

---

## 🚨 Troubleshooting Nginx aaPanel (Halaman 404/500 Custom Laravel Tertimpa)

Jika URL tidak dikenal (misalnya `/halaman-tes-404`) menampilkan halaman **404 Not Found bawaan Nginx** alih-alih halaman error kustom Laravel (`resources/views/errors/404.blade.php`), hal itu karena Nginx di aaPanel mengaktifkan `fastcgi_intercept_errors on;` atau mendefinisikan `error_page 404 /404.html;`.

1. Buka **Website -> Settings -> Config (Nginx)** di aaPanel untuk domain Anda.
2. Hapus atau beri komentar (`#`) pada baris `error_page 404 /404.html;` dan `error_page 502 /502.html;` (bila ingin 500 dari Laravel tampil), serta pastikan **`fastcgi_intercept_errors off;`** pada blok konfigurasi PHP/FastCGI (atau di `location ~ \.php$`).
3. Simpan lalu klik **Reload Nginx**.
