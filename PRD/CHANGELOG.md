# Changelog — F&B Kasir & Stock

Semua perubahan penting pada proyek **F&B Kasir & Stock** didokumentasikan di file ini.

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
