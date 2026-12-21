# Router Document: INSTRUKSI_PRD

**Version:** 1.0  
**Last Updated:** 2026-07-22  
**Status:** 🟢 Active  

## 1. Visi Proyek
Sistem POS (Point of Sales) + Inventory all-in-one yang dirancang khusus untuk UKM/retail di Indonesia. 
**Target Utama:** Cepat, ringan, dan memiliki performa tinggi untuk mendukung operasional sehari-hari tanpa lag.
**Tech Stack:** Laravel 11 + Alpine.js + MySQL + Redis. (Monolith architecture, server-rendered dengan Alpine.js untuk interaktivitas).

## 2. Peta Dokumen (Document Map)

| No | Nama File | Fungsi | Kapan Dibaca | Prioritas |
|:---|:---|:---|:---|:---|
| 1 | [INSTRUKSI_PRD.md](./INSTRUKSI_PRD.md) | Router/Index, titik masuk utama dokumen proyek. | Awal proyek / Kapan saja | P0 |
| 2 | [PRD_PUSAT.md](./PRD_PUSAT.md) | Dokumen utama spesifikasi produk (fitur, flow, dan fungsionalitas). | Setelah membaca Router | P0 |
| 3 | [DATA_MODEL.md](./DATA_MODEL.md) | Struktur database, schema, relasi antar tabel, dan index. | Saat mulai development Backend | P0 |
| 4 | [API_CONTRACT.md](./API_CONTRACT.md) | Definisi struktur respons JSON (meskipun monolith, API tetap dipakai untuk interaksi Alpine). | Saat integrasi Frontend & Backend | P1 |
| 5 | [SECURITY.md](./SECURITY.md) | Standar keamanan (Sanctum, CSRF, Rate Limiting, Spatie). | Saat implementasi fitur kritikal | P0 |
| 6 | [ENV_CONFIG.md](./ENV_CONFIG.md) | Panduan konfigurasi env, Redis, database, dan dependencies. | Saat setup environment / server | P1 |
| 7 | [PRD_PERFORMANCE_OPTIMIZATION.md](./PRD_PERFORMANCE_OPTIMIZATION.md) | Panduan optimasi LCP, CLS, TTFB, query optimization, dan caching. | Selama development & review | P1 |
| 8 | [PRD_CODE_LEAN.md](./PRD_CODE_LEAN.md) | Standar code clean, DRY, dan best practices di Laravel/Alpine. | Sebelum mulai nulis code | P1 |
| 9 | [PRD_VERIFIKASI_VISUAL.md](./PRD_VERIFIKASI_VISUAL.md) | Standar UI/UX, konsistensi komponen Blade, dan feedback visual. | Saat slicing UI/UX | P2 |
| 10 | [ERROR_HANDLING.md](./ERROR_HANDLING.md) | Cara menangani error, exception Laravel, dan UI feedback (toast/alert). | Saat development fitur | P1 |
| 11 | [TESTING.md](./TESTING.md) | Panduan Unit test & Feature test menggunakan Pest/PHPUnit. | Sebelum push ke production | P1 |
| 12 | [DEPLOYMENT_CHECKLIST.md](./DEPLOYMENT_CHECKLIST.md) | Langkah-langkah untuk deploy ke production server. | Saat persiapan rilis | P1 |
| 13 | [CLAUDE.md](./CLAUDE.md) | Panduan instruksi untuk AI assistant. | Sesuai kebutuhan | P2 |
| 14 | [AGENTS.md](./AGENTS.md) | Dokumentasi alur task multi-agent. | Sesuai kebutuhan | P2 |

## 3. Alur Baca Rekomendasi
Untuk developer baru atau tim yang ingin memahami keseluruhan sistem, ikuti urutan pembacaan berikut:
1. `PRD_PUSAT.md`
2. `DATA_MODEL.md`
3. `API_CONTRACT.md`
4. `SECURITY.md`
5. `ENV_CONFIG.md`
6. `PRD_PERFORMANCE_OPTIMIZATION.md`
7. `PRD_CODE_LEAN.md`
8. `PRD_VERIFIKASI_VISUAL.md`
9. `ERROR_HANDLING.md`
10. `TESTING.md`
11. `DEPLOYMENT_CHECKLIST.md`
12. `CLAUDE.md`
13. `AGENTS.md`

## 4. Arsitektur Tingkat Tinggi

```text
+---------------------+
| Browser / Tablet    |
| (UI Interaktif)     |
+---------+-----------+
          | (HTTP / AJAX)
          v
+---------------------+
| Super Template      |
| - Blade Templates   |
| - Alpine.js 3.x     |
| - Vanilla CSS/Tailw |
+---------+-----------+
          |
          v
+---------------------+
| Laravel Backend     |
| - Auth (Sanctum)    |
| - Controllers       |
| - Services/Jobs     |
| - Caching (Redis)   |
+----+-----------+----+
     |           |
     v           v
+---------+ +---------+
| MySQL 8 | | Redis   |
| (Relasi)| | (Cache) |
+---------+ +---------+
```

## 5. Konvensi Penulisan
- 🔴 **Belum / To-Do:** Fitur/Tugas belum dikerjakan.
- 🟡 **In-Progress:** Fitur/Tugas sedang dalam tahap pengerjaan.
- 🟢 **Selesai / Active:** Fitur/Tugas sudah selesai dan terverifikasi.
- **P0 (Critical):** Harus ada sebelum rilis (Blocker).
- **P1 (High):** Penting, berdampak langsung pada pengguna utama.
- **P2 (Medium):** Peningkatan fitur atau nice-to-have.

## 6. Glossary (Daftar Istilah)
- **SKU (Stock Keeping Unit):** Kode unik untuk mengidentifikasi setiap barang.
- **Opname (Stock Opname):** Proses pencocokan antara stok fisik barang dengan data stok di sistem.
- **HPP (Harga Pokok Penjualan):** Total biaya yang dikeluarkan untuk mendapatkan suatu barang.
- **Margin:** Persentase keuntungan (Harga Jual - HPP).
- **LCP (Largest Contentful Paint):** Metrik kecepatan seberapa cepat elemen terbesar di halaman dimuat.
- **CLS (Cumulative Layout Shift):** Metrik pergeseran visual pada UI (tidak boleh ada elemen yang bergeser tiba-tiba).
- **TTFB (Time to First Byte):** Waktu respons server (backend) sebelum mengirim data ke browser.
- **INP (Interaction to Next Paint):** Responsivitas keseluruhan dari halaman terhadap input user (klik, ketik).
- **RBAC (Role-Based Access Control):** Sistem keamanan berdasarkan peran pengguna (Owner, Admin, Kasir).
- **Sanctum:** Package Laravel untuk autentikasi API/SPA yang ringan.
- **CSRF (Cross-Site Request Forgery):** Perlindungan keamanan form di Laravel.
- **Super Template:** Kombinasi antara Blade Template dari Laravel dan Alpine.js untuk merender UI yang interaktif tanpa perlu SPA penuh.

## 7. Tech Stack Summary

| Kategori | Teknologi | Deskripsi / Tujuan |
|:---|:---|:---|
| **Backend** | Laravel 11, PHP 8.3 | Framework utama, logika bisnis, ORM, Queue, Security. |
| **Database** | MySQL 8 | Penyimpanan data relasional dan transaksional yang andal. |
| **Cache/Queue** | Redis | Caching query berat, top product, dan job queues. |
| **Frontend** | Alpine.js 3.x, Blade, CSS, Vite | Interaktivitas (keranjang belanja, modal) dengan footprint kecil. |
| **Auth & ACL** | Sanctum, Spatie Permission | Manajemen otentikasi dan otorisasi akses berjenjang. |
