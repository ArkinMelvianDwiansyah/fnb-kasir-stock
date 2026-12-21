# Product Requirements Document (PRD): KASIR & STOCK PUSAT

**Version:** 1.1  
**Last Updated:** 2026-07-27  
**Status:** 🟢 Active  

> [!IMPORTANT]
> **Changelog v1.1:** Ditambahkan fitur Import Produk Massal (MODUL B) untuk mendukung onboarding katalog besar (2000+ SKU), serta NFR skala data mengacu ke `PRD_PERFORMANCE_OPTIMIZATION.md`.

## 1. Ringkasan Eksekutif
Sistem POS (Point of Sales) dan Inventory ARKIN ditujukan untuk UKM dan Retail di Indonesia. Sistem ini beroperasi secara monolith menggunakan Laravel 11 (backend) dan Blade + Alpine.js (frontend). Tujuannya adalah menghadirkan sistem kasir yang sangat responsif, mendukung transaksi cepat di toko fisik, serta manajemen inventory yang akurat dengan pelaporan real-time, tanpa overhead aplikasi SPA.

## 2. Target Pengguna
- **Owner:** Pemilik bisnis. Memiliki akses penuh ke seluruh laporan, master data, pengaturan sistem, laba rugi, dan penghapusan transaksi (void).
- **Admin:** Manajer operasional. Dapat mengelola data master produk, inventory (stok masuk/keluar, opname), kategori, namun akses terbatas pada pengaturan finansial tingkat tinggi.
- **Kasir:** Operator front-liner. Fokus hanya pada modul transaksi POS, buka/tutup shift, cetak struk, hold transaksi, dan pengecekan stok dasar.

## 3. MODUL A: KASIR / POS

| Fitur | Deskripsi | Backend (Controller/Service) | Frontend (Alpine/Blade) | Prioritas |
|:---|:---|:---|:---|:---|
| **Buka/Tutup Shift** | Pencatatan saldo awal laci kasir saat buka, dan rekap saat tutup shift. | `ShiftController@open`, `@close` | Modal Alpine untuk input saldo | P0 |
| **Cari Produk** | Full-text search SKU/Nama. Top 100 produk di-cache Redis. | `PosController@search` | Input debounce 300ms, list reaktif | P0 |
| **Tambah ke Keranjang** | Kalkulasi (harga × qty). Server-side calc. | `PosService@calculateTotal` | Tabel reaktif Alpine, update DOM cepat | P0 |
| **Metode Bayar** | Pilihan Cash, QRIS, Transfer, Split Payment. | `TransactionController@checkout` | Tab selector UI untuk metode bayar | P0 |
| **Simpan Transaksi** | DB Transaction atomic (insert nota, detail, kurangi stok). | `CheckoutService@process` | Tampilan loading state (disable button) | P0 |
| **Cetak Struk** | HTML struk 58/80mm, ESC/POS format untuk printer thermal. | `PrintController@receipt` | CSS `@media print`, auto print on load | P1 |
| **Hold & Recall** | Simpan transaksi sementara (hold) untuk pelanggan lain, recall nanti. | `PosController@hold`, `@recall` | Sidebar list Alpine, simpan di tabel/session | P1 |
| **Void Transaksi** | Pembatalan seluruh transaksi (void), validasi hak akses, dan kembalikan stok. | `TransactionController@void` | Modal konfirmasi dengan pin otorisasi | P1 |

## 4. MODUL B: STOK / INVENTORY

| Fitur | Deskripsi | Backend (Controller/Service) | Frontend (Alpine/Blade) | Prioritas |
|:---|:---|:---|:---|:---|
| **Master Produk CRUD** | Input nama, SKU, barcode, kategori, HPP, margin otomatis, harga jual, foto. | `ProductController` | Form Blade dengan preview foto (Alpine) | P0 |
| **Import Produk Massal** | Upload Excel/CSV (template disediakan) untuk membuat/update banyak produk sekaligus. Wajib untuk onboarding katalog besar (2000+ SKU) — input manual satu-satu tidak realistis di skala ini. | `ProductImportController` → `ImportProductsJob` (Queue) | Halaman upload + preview validasi sebelum commit, progress bar, laporan hasil (sukses/gagal per baris) | P0 |
| **Kategori Produk** | Hierarki parent-child kategori. | `CategoryController` | Tree view / nested dropdown list | P1 |
| **Stok Masuk (Purchase)** | Input stok dari supplier. Update total stok & kalkulasi HPP rata-rata. | `PurchaseController` | Form dinamis tabel item (Alpine) | P0 |
| **Stok Keluar (Adjustment)** | Pengurangan stok karena rusak, expired, atau hilang (waste). | `AdjustmentController` | Form simple pemilihan alasan waste | P1 |
| **Stok Opname** | Proses audit sistem vs fisik. Simpan selisih stok (plus/minus). | `StockOpnameController` | Tabel perbandingan dengan highlight selisih | P1 |
| **Stok Minimum Alert** | Peringatan barang yang akan habis. | `StockAlertJob` (Scheduled) | Notifikasi badge di header/sidebar | P2 |
| **Multi-Satuan** | Konversi unit (1 Dus = 12 Pcs) saat transaksi. | `UnitConversionService` | Dropdown unit selection di POS & Produk | P2 |

### 4.1 Spesifikasi Teknis: Import Produk Massal

- **Format:** Template Excel (`.xlsx`) resmi yang bisa di-download dari halaman Import. **Proses dipecah jadi 2 tahap terpisah** (bukan 1 template gabungan) supaya tidak rumit di arsitektur multi-toko (§15):
  1. **Import Master Produk** — kolom: sku, barcode, nama, kategori, satuan, HPP, harga jual, min_stock. Tidak menyertakan stok (produk bersifat global, stok per-toko).
  2. **Import Stok Awal per Toko** — kolom: sku, kode_toko, qty. Satu baris = satu kombinasi (produk, toko). Dijalankan terpisah setelah Master Produk selesai, dan bisa diulang per toko kapan saja (misal saat buka cabang baru, tinggal import stok awal untuk toko itu tanpa mengulang Master Produk).
- **Alur:**
  1. User download template → isi data → upload file.
  2. Sistem membaca file (baca-preview, belum commit) dan menampilkan hasil validasi per baris: baris valid (hijau), baris error (merah + alasan, misal "SKU duplikat", "kategori tidak ditemukan", "kode_toko tidak ditemukan").
  3. User konfirmasi commit. Untuk file **> 200 baris**, proses **wajib** dijalankan via `ShouldQueue` Job (bukan synchronous request) agar tidak timeout dan tidak memblokir worker HTTP lain.
  4. Proses insert dilakukan per-chunk (misal 500 baris per batch, `insert()` bulk bukan `create()` satu-satu) di dalam `DB::transaction()` per chunk.
  5. Import Stok Awal otomatis membuat/update baris `product_stock` (lihat `DATA_MODEL.md`) — gunakan `upsert()`, bukan `insert()` biasa, supaya aman kalau file yang sama di-import ulang (idempotent by sku+kode_toko).
  6. Setelah selesai, user mendapat notifikasi (in-app + opsional email) berisi ringkasan: total baris, jumlah sukses, jumlah gagal beserta file log error yang bisa didownload.
- **Validasi Wajib:** SKU/barcode unik, kategori & satuan harus sudah ada di master (tidak auto-create kategori baru dari import untuk mencegah data kotor), harga & stok numerik non-negatif. **Validasi file upload mengikuti aturan File Upload di `SECURITY.md` §1**: cek MIME type (`mimes:xlsx,csv`), batas ukuran (`max:5120` KB), file diproses dari storage non-public lalu dihapus setelah selesai — bukan `unserialize()` atau eval apapun dari isi file.
- **Batasan:** Maksimal ukuran file 5MB / ±5000 baris per sekali upload (di atas itu, pecah jadi beberapa file).
- **Prioritas:** P0 — dianggap blocker sebelum onboarding klien dengan katalog >500 SKU.

## 5. MODUL C: LAPORAN

| Fitur | Deskripsi | Backend (Controller/Service) | Frontend (Alpine/Blade) | Prioritas |
|:---|:---|:---|:---|:---|
| **Laporan Penjualan** | Group by tanggal/minggu/bulan, top items. Export Excel/PDF. | `ReportController@sales` | Chart.js/ApexCharts, filter tanggal (Alpine) | P0 |
| **Laporan Laba Rugi** | Kalkulasi: Revenue - HPP - Retur = Laba Kotor. | `ReportController@profit` | Tabel rekap keuangan terstruktur | P0 |
| **Laporan Stok** | Kartu stok (mutasi in/out historis), dan valuasi (qty × HPP). | `ReportController@inventory` | DataTables / Alpine pagination table | P1 |
| **Laporan Kasir** | Laporan shift, total uang masuk (cash/non-cash), per kasir per-hari. | `ReportController@shift` | Tabel rincian summary per shift | P1 |

## 6. MODUL D: USER & AKSES

| Fitur | Deskripsi | Komponen Terkait | Prioritas |
|:---|:---|:---|:---|
| **Role & Permission** | Menggunakan Spatie. Matriks: Owner (All), Admin (Master/Stok), Kasir (POS). | `RoleController`, Middleware Spatie | P0 |
| **Manajemen User CRUD** | Tambah user, assign role, assign lokasi toko/outlet. | `UserController` | P0 |
| **Audit Log** | Tracking aktivitas (siapa mengubah apa, kapan). Filterable. | `AuditLogService` (Observers) | P1 |

## 7. MODUL E: PENGATURAN

| Fitur | Deskripsi | Komponen Terkait | Prioritas |
|:---|:---|:---|:---|
| **Info Toko** | Setting nama toko, alamat, no telp, logo (untuk struk dan sistem). | `SettingController@store` | P0 |

## 8. MODUL F: PELANGGAN

| Fitur | Deskripsi | Backend (Controller/Service) | Frontend (Alpine/Blade) | Prioritas |
|:---|:---|:---|:---|:---|
| **Daftar Pelanggan** | Pencatatan nama, no HP, alamat pelanggan. | `CustomerController` | Form daftar pelanggan, pemilih pelanggan di POS | P1 |
| **Riwayat Transaksi** | Melihat riwayat transaksi per pelanggan. | `CustomerController@history` | Tabel riwayat di profil pelanggan | P2 |

## 9. User Flow Diagrams

### Alur Transaksi Kasir (POS)
```mermaid
flowchart TD
    A[Login] --> B{Shift Terbuka?}
    B -- Belum --> C[Input Saldo Awal Shift]
    C --> D
    B -- Sudah --> D[Halaman POS Utama]
    D --> E[Cari Produk / Scan Barcode]
    E --> F[Tambah ke Keranjang]
    F --> G[Pilih Metode Bayar]
    G --> H[Input Nominal & Checkout]
    H --> I[Cetak Struk Transaksi]
    I --> J{Tutup Shift?}
    J -- Ya --> K[Rekap & Tutup Shift]
    J -- Tidak --> D
```

### Alur Stok Masuk
```mermaid
flowchart TD
    A[Menu Stok Masuk dari Supplier] --> B[Input Data Supplier]
    B --> C[Tambah Item Produk & Qty]
    C --> D[Input Harga Beli (Unit)]
    D --> E[Simpan Dokumen Masuk]
    E --> F[Sistem: Update Qty Stok]
    F --> G[Sistem: Hitung Ulang HPP Rata-rata]
    G --> H[Stok & HPP Ter-update]
```

## 10. Non-Functional Requirements (NFR)

- **Performance / Kinerja:**
  - **LCP (Largest Contentful Paint):** < 2 detik pada halaman POS.
  - **TTFB (Time to First Byte):** < 400ms. Response pencarian produk via cache Redis.
  - Halaman kasir tidak boleh me-reload keseluruhan page secara penuh saat input keranjang (gunakan keunggulan Alpine.js reaktif data).
  - **Skala Katalog:** Sistem wajib tetap memenuhi target di atas dengan katalog **2000+ produk aktif** per toko. Target metrik detail (P95 pencarian, load dashboard, batas waktu import) ada di `PRD_PERFORMANCE_OPTIMIZATION.md` §1 dan §11.
  - **Konkurensi Stok:** Pengurangan stok saat checkout wajib atomic (lihat `DATA_MODEL.md` — tabel `product_stock`) untuk mencegah oversell saat rotasi transaksi tinggi (banyak kasir checkout produk sama secara bersamaan).
- **Security / Keamanan:**
  - Autentikasi berbasis session untuk backend dan CSRF Token protection.
  - **RBAC (Role-Based Access Control):** Proteksi ketat pada route dan UI button berdasar Spatie.
  - Rate Limiting pada API search untuk mencegah overload query DB.
- **Reliability:**
  - Transaksi (POS & Inventory) WAJIB menggunakan DB Transactions (`DB::transaction`).
  - Harus mengimplementasikan `SoftDeletes` pada tabel master (Produk, User, Kategori) untuk menjaga integritas transaksi lama.

## 11. Spesifikasi Teknis: Cetak Struk / Thermal Printer

### Metode 1: Browser Print Dialog (Default)
- **Karakteristik**: Paling sederhana, menggunakan fitur bawaan browser.
- **Implementasi**: Menggunakan CSS `@media print` dengan lebar 58mm (164px) atau 80mm (226px).
- **Layout Struk**: Header toko → Tanggal → Daftar item → Subtotal → Total → Bayar → Kembalian → Footer.
- **Kekurangan**: Kasir harus mengklik "Print" dan memilih printer secara manual di dialog browser.

### Metode 2: QZ Tray / Print Server (Auto-print)
- **Karakteristik**: Untuk pencetakan otomatis tanpa dialog print browser.
- **Implementasi**: 
  - Install aplikasi QZ Tray di komputer kasir.
  - JavaScript di frontend memanggil QZ Tray API untuk mengirim ESC/POS command langsung ke printer.
- **Fitur Ekstra**: Mendukung perintah hardware seperti *auto-cut* dan *open cash drawer*.
- **Flow**: Transaksi selesai → JS generate ESC/POS → QZ Tray → Printer USB.

### Metode 3: Network Printer (IP-based)
- **Karakteristik**: Printer thermal terhubung ke jaringan via IP/LAN, bisa di-share antar kasir.
- **Implementasi**: Endpoint backend `POST /api/v1/print/receipt` mengirim ESC/POS command via TCP socket ke alamat IP printer.

> [!TIP]
> **Rekomendasi**: Mulai pengembangan dengan **Metode 1 (browser print)** sebagai MVP. Lakukan upgrade ke **Metode 2 (QZ Tray)** jika user (kasir) membutuhkan proses auto-print yang lebih mulus.

## 12. Spesifikasi Teknis: Integrasi Payment Gateway

### Fase 1 (MVP): Cash & Manual
- Transaksi difokuskan pada pembayaran **Cash**.
- Pembayaran **QRIS/Transfer** dilakukan secara manual:
  - Kasir memilih metode bayar.
  - Kasir menginput nominal.
  - Kasir melakukan konfirmasi pembayaran secara manual.
  - Tidak ada integrasi API otomatis; sistem hanya mencatat metode pembayaran.

### Fase 2 (Future): Integrasi Midtrans / Xendit
- Generate QRIS dinamis unik untuk setiap transaksi.
- Webhook endpoint: `POST /api/v1/webhooks/payment` untuk menerima konfirmasi pembayaran secara otomatis dari payment gateway.
- Flow Status Transaksi: `pending` → `paid` (via webhook) → `completed`.
- **Timeout**: Jika transaksi tidak dibayar dalam waktu 15 menit, sistem akan melakukan *auto-cancel*.

## 13. Spesifikasi Teknis: Mode Offline / Offline-First

- **Strategi**: Progressive Enhancement (online-first, graceful degradation).
- **Service Worker**: Melakukan caching pada halaman POS dan asset statis.
- **IndexedDB**: Menyimpan data produk (berdasarkan sinkronisasi terakhir) dan data transaksi yang *pending* (belum terkirim ke server).
- **Flow Offline**:
  1. Kasir tetap dapat membuat transaksi melalui antarmuka POS (data disimpan lokal di IndexedDB).
  2. Stok dikurangi secara lokal (*optimistic update*).
  3. Saat koneksi online kembali → background sync mengirim transaksi ke server → server memvalidasi stok → resolve jika ada konflik.
- **Limitasi**: Fitur yang **TIDAK** dapat digunakan saat offline meliputi: Laporan, Manajemen User, Stok Opname, dan Cetak ulang struk transaksi lama.
- **Indikator UI**: Menampilkan banner "Mode Offline" di bagian atas halaman POS, beserta badge jumlah transaksi yang *pending sync*.
- **Prioritas**: P2 (Fase 2 development, dieksekusi setelah fitur inti stabil).

## 14. Keamanan Terminal Kasir

Spesifikasi dan kebijakan detail mengenai keamanan terminal kasir (termasuk auto-lock, session lifetime, PIN cepat, dan audit log) dapat dilihat secara lengkap pada dokumen [SECURITY.md](file:///c:/Users/anism/Desktop/ARKIN/KASIR%20AND%20STOCK/SECURITY.md) bagian "9. Keamanan Terminal Kasir".
Hal ini bertujuan agar *security policies* terpusat pada satu dokumen (Single Source of Truth).

## 15. Arsitektur Multi-Store

- **Produk**: Global (1 master data produk dibagikan untuk semua toko/outlet).
- **Stok**: Per-toko (data stok dipisahkan berdasarkan `store_id` pada tabel `stock_movements`).
- **Harga**: Global (sama di semua toko). Jika membutuhkan harga per-toko, diperlukan penambahan tabel `product_store_prices` (Fase 2).
- **User**: User (admin/kasir) dapat di-assign ke 1 toko spesifik atau lebih dari satu toko.
- **Laporan**: Mendukung pemfilteran berdasarkan satu toko spesifik atau gabungan konsolidasi seluruh toko.
- **Shift**: Dicatat per-toko per-user.
