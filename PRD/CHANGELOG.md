# Changelog — F&B Kasir & Stock

Semua perubahan penting pada proyek **F&B Kasir & Stock** didokumentasikan di file ini.

## [2.1.0] - 2026-12-21

### Ditambahkan
- **Open Bill / Hold Order (`open_bills`, `open_bill_items`):** Simpan pesanan per meja atau takeaway/delivery sebelum bayar, muat kembali ke kasir untuk tambah item menyusul, batalkan bill, dan selesaikan pembayaran secara atomik melalui `TransactionService::processCheckout()` sambil otomatis membebaskan meja.
- **Struk Dapur / Kitchen Checker:** Cetak daftar pesanan tanpa harga khusus dapur/barista (58mm/80mm Browser, QZ Tray, RawBT) dari Open Bill maupun Transaksi selesai, mendukung pelacakan `printed_qty` sehingga pesanan tambahan otomatis mencetak **TAMBAHAN DAPUR** hanya untuk item baru beserta varian & catatan (`Less Ice`, `Pedas`, dll.).
- **Varian & Topping / Modifier (`modifier_groups`, `modifier_options`, `product_modifier_group`):** Manajemen penuh grup varian single/multiple (`/modifiers` & form `/products`), modal pemilih varian cepat di POS, validasi serta perhitungan harga tambahan 100% di server (`ModifierPricingService`), dan tampilan varian di struk pelanggan & struk dapur.
- **Denah Meja (`dining_tables`, `/tables`):** Pemantauan visual status meja lintas zona (`Indoor`, `Outdoor`, `VIP`, `Bar`) secara real-time (`Kosong`, `Terisi` dengan info tamu/durasi/tagihan berjalan, `Reservasi`), tombol pintas langsung ke kasir & struk dapur, CRUD meja untuk Owner/Admin Toko, serta Floor Plan Picker terintegrasi langsung di POS.
- **Demo Seeder & Test Regresi:** `FnbDemoSeeder` kini otomatis membuat 4 grup varian/topping (`Suhu`, `Ukuran`, `Topping & Susu`, `Level Pedas & Saus`) dan 12 meja lintas zona; dilindungi test regresi `FnbWorkflowFeaturesTest`.

## [2.0.0] - 2026-12-21

### Ditambahkan
- Pemisahan penuh menjadi produk standalone **F&B Kasir & Stock** (`fnb-kasir-stock`) dengan UI native **Tave Sky Blue** (*Plus Jakarta Sans*).
- Dukungan 3 tipe order F&B di kasir, checkout, filter riwayat, ekspor CSV, dan struk cetak: **Dine-In**, **Takeaway**, dan **Delivery**.
- Biaya **Packaging / Delivery** (otomatis terbuka saat memilih tipe order *Delivery* atau toggle manual pada *Takeaway*).
- Widget **Komposisi Tipe Order (`Dine-In`, `Takeaway`, `Delivery`)** pada Bento Dashboard (`/api/dashboard/chart-data` → `order_types`).
- Katalog menu F&B berfoto (`public/images/demo-fnb/`) + kategori berikon otomatis di-seed oleh `DatabaseSeeder` melalui `FnbDemoSeeder`.
- Redesign **Bento Dashboard**, **Bento TV Monitor** (dengan dropdown solid & auto-exit wallpaper mode), dan **Bento Settings Navigation Dock**.
- Test regresi `FnbPosAndDashboardTest` mencakup seluruh tampilan native F&B, checkout 3 tipe order, dan komposisi analitik.

### Dihapus
- Layer multi-theme runtime (`ThemeManager`, `ResolveTheme`, `POST /theme`, pengaturan tema, serta seluruh view Classic Retail).
- Fitur khusus toko barang yang tidak relevan di F&B: **Cetak Label Barcode** (`ProductLabelController`, `/products/labels*`) dan **Multi-Satuan Grosir** di UI menu & kasir.
- *Dead code* tanpa pemanggil aktif (`Supplier`, `Purchase`, `PurchaseItem`, `HeldTransaction`, `UnitConversion`, `StockService`, `ProductImportService`, `ProcessProductImportJob`, `DummyProductSeeder`, `ImportDataSeeder`, `welcome.blade.php`, dan stub `ProductController::import()`).

## [1.0.0] - 2026-12-15
- Baseline arsitektur Laravel 13 + Alpine.js + Tailwind CSS v4 dengan atomic checkout, RBAC 3 role, Stock Opname, Pajak/Diskon Global, Audit Log, dan Backup DB.
