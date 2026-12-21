# CONTEXT_HANDOVER.md — F&B Kasir & Stock (Standalone Edition)

Dokumen ini merangkum arsitektur dan status terkini repository **F&B Kasir & Stock** (`https://github.com/ArkinMelvianDwiansyah/fnb-kasir-stock.git`) pasca pemisahan Opsi A dari `portofolio-kasir-pos`.

---

## 1. Fokus Produk & Identitas
- **Target Bisnis:** Coffee shop, cafe, restoran, bakery, dan gerai quick-service F&B.
- **Identitas UI:** Tave Light Surface (`#F6F8FB` + `#FFFFFF`) dengan aksen **Sky Blue (`#0284c7`)** dan tipografi **Plus Jakarta Sans**.
- **Pemisahan Bersih:**
  - Layer multi-theme (`ThemeManager`, `ResolveTheme`, `POST /theme`, pengaturan tema) telah dihapus total.
  - Fitur khusus toko barang (**Cetak Label Barcode** dan **Multi-Satuan Grosir**) telah dipangkas.
  - *Dead code* lama (`Supplier`, `Purchase`, `PurchaseItem`, `HeldTransaction`, `UnitConversion`, `StockService`, `ProductImportService`, `ProcessProductImportJob`, `DummyProductSeeder`, `ImportDataSeeder`, `welcome.blade.php`) telah dihapus.

---

## 2. Fitur Inti yang Aktif
- **Layar Kasir F&B (`/pos`):** Fullscreen clean workspace, kartu menu berfoto, filter kategori berikon SVG (`App\Support\CategoryIcon`), segmented switcher **Dine-In / Takeaway / Delivery**, input **Nama Tamu**, **No. Meja** (otomatis hanya untuk Dine-In), **Catatan per Item** + quick tags, **Biaya Packaging / Delivery** (`shipping_cost`), diskon, pajak global, dan pembayaran Tunai / QRIS / Transfer Multi-Rekening.
- **Bento Dashboard (`/dashboard`):** KPI Pendapatan (+ Packaging/Delivery), Total Order, Porsi Terjual, Stok Menipis, Tren Penjualan (mode Batang kapsul & Kurva spline), 5 Menu Terlaris berfoto, Jam Sibuk 24 jam + ringkasan 4 shift, Metode Pembayaran, **Komposisi Tipe Order (`Dine-In`, `Takeaway`, `Delivery`)**, dan Order Terbaru.
- **Riwayat Order & Struk (`/transactions`):** Filter tipe order (`Dine-In`, `Takeaway`, `Delivery`), metode bayar, ekspor CSV, serta cetak struk thermal 58/80/100mm, halfpage, QZ Tray, & RawBT dengan detail tipe order, meja, tamu, catatan item, dan biaya Packaging/Delivery.
- **TV Monitor Bento (`/owner-display`):** Pantauan real-time KPI, tren 7 hari, 3 panel stok (*auto-scroll* + modal detail), ticker aktivitas live, serta pilihan tampilan (Bento Light, Executive Dark, AMOLED Night, Deep Ocean) & layout.
- **Backoffice & Keamanan:** Kelola Menu berfoto, Kategori berikon, Satuan, Stok Bahan + Riwayat + Stock Opname terjadwal, Import/Export Excel, Laporan Penjualan, Pengaturan Sistem (Bento Navigation Dock), Manajemen Karyawan (`Owner`), Log Aktivitas (`Owner`), dan Backup Database Privat (`Owner`).

---

## 3. Akun Seed Bawaan (`DatabaseSeeder.php`)
Menjalankan `php artisan migrate --force --seed` otomatis membuat outlet **`Tave Cafe & Resto`**, 3 role/akun demo, serta 12 menu F&B berfoto (`FnbDemoSeeder` + `public/images/demo-fnb/`):
- **Owner:** `owner@nusaindah.com` / `password123`
- **Admin Toko:** `admin@nusaindah.com` / `password123`
- **Kasir:** `kasir@nusaindah.com` / `password123`

---

## 4. Roadmap Pengembangan F&B Berikutnya (Opsional)
Karena codebase sudah terpisah bersih dari Retail, fitur lanjutan F&B yang siap dibangun berikutnya tanpa bentrok:
1. **Open Bill / Hold Order** (simpan tagihan meja sebelum pembayaran akhir).
2. **Cetak Struk Dapur / Kitchen Checker** (terpisah dari struk pembayaran tamu).
3. **Varian & Topping (Modifier)** per item menu (misal: ukuran Regular/Large, extra shot, oat milk).
4. **Denah Meja** & status meja terisi/kosong.

---

## 5. Panduan Deploy Server aaPanel
1. Buat **SSH Deploy Key khusus** repo `fnb-kasir-stock` (misal `~/.ssh/id_ed25519_fnb_kasir` + alias `Host github-fnb-kasir` di `~/.ssh/config`) agar tidak bentrok dengan repo lain di VPS.
2. Buat site & database MySQL terpisah di aaPanel, arahkan running directory ke `/public`, pilih URL Rewrite `laravel5`, dan pastikan `fastcgi_intercept_errors off;` di config Nginx.
3. Jalankan:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --force --seed
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
