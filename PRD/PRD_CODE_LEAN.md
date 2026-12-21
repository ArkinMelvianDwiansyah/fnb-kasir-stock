# PRD Code Lean

**Version:** 1.1  
**Last Updated:** 2026-07-27  
**Status:** DRAFT  
**Related Documents:** [PRD_PERFORMANCE_OPTIMIZATION.md](./PRD_PERFORMANCE_OPTIMIZATION.md)

Dokumen ini berisi panduan untuk menjaga kode yang ramping (lean) pada project ARKIN Kasir & Stock.

> [!IMPORTANT]
> **Changelog v1.1:** Revisi keputusan CSS — Tailwind CSS **v4** (via `@tailwindcss/vite`, JIT engine) dipindahkan dari Dependency Blacklist ke Whitelist. Alasan lama ("Tailwind = 300KB") sudah tidak berlaku untuk Tailwind v4: JIT hanya mengompilasi utility class yang benar-benar dipakai, hasil akhir umumnya 10-30KB gzipped — masih dalam Bundle Budget §6. Bootstrap dan versi Tailwind lama (v3 tanpa JIT/purge yang benar) tetap di blacklist.

## 1. Prinsip Utama

- **No Bloatware:** Jangan install library yang hanya digunakan 10% fiturnya.
- **Ship Less JS:** Target ukuran Javascript gzipped per halaman < 50KB (kecuali halaman pelaporan berat).
- **CSS Utility:** Gunakan **Tailwind CSS v4** dengan JIT engine (`@tailwindcss/vite`). Dilarang keras melakukan concat string class secara dinamis (misal `class="text-{{ $color }}-500"`) karena membuat JIT gagal mendeteksi & purge class yang tidak terpakai — selalu tulis class lengkap secara eksplisit, gunakan conditional (`{{ $x ? 'text-red-500' : 'text-blue-500' }}`) bila perlu variasi.
- **Server-first rendering:** HTML di-render di server (Blade), interaktivitas ditambahkan via Alpine.js.

## 2. Backend Lean Rules

| Rule | ❌ Don't | ✅ Do | Alasan |
|---|---|---|---|
| Package management | Menginstall package untuk string manipulation sederhana | Buat custom helper class | Mengurangi overhead composer |
| Query efficiency | `Product::all()` atau `Product::get()` | `Product::select('id', 'name', 'price')->paginate(20)` | Hemat memory, hindari memory leak |
| Eager loading | Memanggil relasi dalam loop (N+1) | `Order::with('items.product')->get()` | Mengurangi jumlah query ke DB |
| Response size | Me-return seluruh object model dari API | Gunakan Laravel API Resource | Menyembunyikan field rahasia, ukuran payload kecil |
| File upload | Simpan gambar asli (5MB) | Resize, convert ke WebP, max 200KB via Intervention Image | Hemat storage & bandwidth |
| Queue usage | Proses rekap laporan di synchronous HTTP request | Gunakan Laravel Queue (`ShouldQueue`) | Menjaga TTFB tetap rendah |

### Code Example: API Resource
```php
class ProductResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'stock' => $this->stock,
        ];
    }
}
```

## 3. Frontend Lean Rules

| Rule | ❌ Don't | ✅ Do | Size Impact |
|---|---|---|---|
| Framework JS | Vue.js (400KB) / React | Alpine.js (15KB) | -385KB JS |
| Framework CSS | Tailwind v3 tanpa purge / Bootstrap (200-300KB) | Tailwind v4 + JIT via Vite (~10-30KB terpakai saja) | -250KB+ CSS |
| Iconography | Font Awesome Webfont (1MB+) | SVG inline icons (< 5KB) | -900KB Font/CSS |
| Charting | Bundle Chart.js di main.js | Lazy load Chart.js hanya di halaman report | -200KB di POS |
| Images | Format JPG/PNG ukuran besar | WebP images dengan atribut `loading="lazy"` | -70% ukuran gambar |
| Typography | Load 5 font weights dari Google Fonts | Max 2 font weights (400, 700), `font-display: swap` | -150KB Font |

### Code Example: Inline SVG Icon
```html
<!-- Cukup gunakan ini, tidak usah meload library icon penuh -->
<svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
</svg>
```

## 4. Dependency Whitelist

Hanya package berikut yang disetujui untuk digunakan secara global atau sesuai kebutuhan.

| Package | Justifikasi | Size (gzipped) | Halaman |
|---|---|---|---|
| Alpine.js | Interaktivitas frontend | ~15KB | Semua |
| **Tailwind CSS v4** | Utility CSS, JIT purge otomatis via `@tailwindcss/vite` | ~10-30KB (tergantung class terpakai) | Semua |
| Chart.js (CDN) | Chart Laporan Penjualan | ~68KB | Hanya Laporan |
| FilePond (optional) | Upload gambar | ~30KB | Hanya Form Produk/Setting |
| Laravel Sanctum | Autentikasi API ringan | Backend | API Auth |
| Spatie Permission | Manajemen Role & Hak Akses | Backend | Global Auth |
| Laravel Excel (maatwebsite/excel) | Import produk massal (chunked read, queue-friendly) | Backend | Import Produk |

## 5. Dependency Blacklist

DILARANG menggunakan package ini.

| Package | Alasan Ditolak | Alternatif |
|---|---|---|
| jQuery | Overhead besar, sudah tidak relevan | Vanilla JS, Alpine.js |
| Bootstrap | Bloated CSS, styling sulit dicustom penuh | Tailwind CSS v4 utility |
| Tailwind CSS v3 (tanpa JIT/purge dikonfigurasi benar) | Tanpa purge yang benar, bundle bisa balik jadi besar | Tailwind CSS **v4** (JIT default) |
| Vue / React | Overkill untuk arsitektur monolith | Alpine.js + Laravel Blade |
| Moment.js | Ukuran library sangat besar | Day.js atau native `Intl.DateTimeFormat` |
| Lodash (Full) | Bloatware | Vanilla JS ES6+ (map, filter, reduce) |

## 6. Bundle Budget

Batas maksimal ukuran file yang didownload per halaman (Gzipped).

| Halaman | Max JS | Max CSS | Max Total | Max Images |
|---|---|---|---|---|
| POS | 30KB | 15KB | < 100KB | 500KB |
| Dashboard | 25KB | 15KB | < 80KB | 100KB |
| Laporan | 80KB | 15KB | < 150KB | 100KB |
| Form | 50KB | 15KB | < 100KB | 200KB |
| Login | 5KB | 10KB | < 50KB | 50KB |

## 7. Code Review Checklist

Sebelum Merge Request / Pull Request di-approve, pastikan:
- [ ] Tidak ada package npm/composer baru tanpa diskusi.
- [ ] Tidak ada inline style berlebihan.
- [ ] Tidak ada N+1 Query (Cek di Laravel Debugbar).
- [ ] Assets SVG digunakan secara inline, bukan diload sebagai gambar eksternal kecuali terpaksa.
- [ ] Pagination selalu digunakan pada list data > 50 baris.

## 8. Monitoring Bundle Size

- Gunakan Vite plugin `rollup-plugin-visualizer` saat development untuk melihat ukuran bundle JS.
- Limit output bundle size pada konfigurasi `vite.config.js` untuk memberikan warning jika melebihi target.
