# PRD Performance Optimization

**Version:** 1.1  
**Last Updated:** 2026-07-27  
**Status:** DRAFT  
**Related Documents:** [PRD_CODE_LEAN.md](./PRD_CODE_LEAN.md), [DATA_MODEL.md](./DATA_MODEL.md)

Dokumen ini adalah cetak biru untuk mencapai performa maksimum aplikasi, mematuhi standar Core Web Vitals, dan menjamin kecepatan sistem POS yang kritis.

> [!IMPORTANT]
> **Changelog v1.1:** Ditambahkan target metrik eksplisit untuk skala katalog 2000+ produk (§1, §11) dan strategi caching stok yang sinkron dengan tabel `product_stock` di `DATA_MODEL.md` (§4).

## 1. Target Metrics

| Metric | Target | Good | Needs Improvement | Poor | Tool |
|---|---|---|---|---|---|
| LCP (Largest Contentful Paint) | < 2.0s | < 2.5s | 2.5s - 4.0s | > 4.0s | Lighthouse / PageSpeed |
| CLS (Cumulative Layout Shift) | < 0.05 | < 0.1 | 0.1 - 0.25 | > 0.25 | Lighthouse |
| INP (Interaction to Next Paint) | < 150ms | < 200ms | 200ms - 500ms | > 500ms | Web Vitals / Chrome UX |
| TTFB (Time to First Byte) | < 400ms | < 800ms | 800ms - 1800ms| > 1800ms| Network Tab / cURL |
| Total Page Weight (POS Page) | < 500KB | < 1MB | 1MB - 2MB | > 2MB | Network Tab |
| Pencarian Produk POS (katalog 2000+ SKU) | P95 < 300ms | < 500ms | 500ms - 1s | > 1s | Laravel Telescope / k6 |
| Dashboard Load (termasuk low-stock alert, 2000+ produk) | < 500ms | < 800ms | 800ms - 1.5s | > 1.5s | Laravel Telescope |
| Import Produk (per 500 baris/chunk) | < 5s/chunk | < 8s/chunk | 8s - 15s/chunk | > 15s/chunk | Queue log duration |

---

## 2. FASE 1: HTML & Image Optimization (Minggu 1-2)

| Task | Backend Implementation | Frontend Implementation | Expected Impact | Verification |
|---|---|---|---|---|
| Semantic HTML | Gunakan struktur `@yield` / `@section` yang rapi | Hierarki heading (H1-H6) berurutan | SEO & Accessibility naik | Lighthouse Accessibility ≥ 90 |
| Image Optimization | Middleware auto-WebP / Intervention Image | Atribut `loading="lazy"` & `width`/`height` eksplisit | LCP turun drastis, cegah CLS | Cek ukuran gambar di tab Network |
| Critical CSS Inline | Ekstrak CSS untuk *above-the-fold* | Inject di `<head>`, sisanya di akhir atau asinkron | FCP (First Contentful Paint) lebih cepat | View Page Source (cek tag `<style>`) |
| Font Optimization | Konfigurasi local font | `font-display: swap`, max 2 weights | FOIT (Flash of Invisible Text) hilang | Lighthouse |
| Preload Key Assets | Header HTTP preload | `<link rel="preload" href="/js/alpine.js" as="script">` | Script penting dieksekusi lebih awal | Tab Network Waterfalls |
| Remove render-blocking resources | Pindahkan JS dari `<head>` ke bawah `</body>` | Tambahkan atribut `defer` | Halaman tampil sebelum script selesai diload | PageSpeed Insights |

### Code Example: Image Lazy Loading & Dimension
```html
<img src="{{ asset('storage/products/' . $product->image_webp) }}" 
     width="200" height="200" 
     loading="lazy" 
     alt="{{ $product->name }}"
     class="product-img">
```

---

## 3. FASE 2: Asset & Script Split (Minggu 3-4)

| Task | Backend Implementation | Frontend Implementation | Expected Impact | Verification |
|---|---|---|---|---|
| Code Splitting per Route | Gunakan Blade `@stack('scripts')` & `@push` | Buat entry point Vite: `pos.js`, `dashboard.js` | JS payload berkurang di halaman yang tidak butuh | Cek Network, hanya `pos.js` yang diload di POS |
| Defer All Scripts | Render script tag dengan `defer` | Hindari eksekusi script sinkron yang berat | TTI (Time to Interactive) membaik | Tab Network |
| Lazy Load Non-Critical | Panggil library via dynamic import saat aksi spesifik | `import('chart.js').then(...)` | Mengurangi initial load bundle | Cek request script saat aksi dipicu |
| CSS Split | Siapkan `main.css` global | Inject CSS khusus halaman via `@push('styles')` | CSS bundle size berkurang | Coverage tool di Chrome DevTools |
| Asset Versioning | Konfigurasi Vite build dengan hash | Helper `vite('resources/css/app.css')` | Cache busting terjamin tanpa mati performa cache | Lihat penamaan file `app-[hash].js` |
| Tree shaking | Pastikan module JS ditulis ES6 (import/export) | Buang kode mati / library tak terpakai | Ukuran JS akhir lebih kecil | Visualizer Vite Plugin |

### Code Example: Vite Config for Splitting
```javascript
// vite.config.js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css', 
                'resources/js/app.js',
                'resources/js/pos.js',
                'resources/js/dashboard.js'
            ],
            refresh: true,
        }),
    ],
});
```

---

## 4. FASE 3: Backend Caching & Query Optimization (Minggu 5-6)

| Task | Backend Implementation | Frontend Implementation | Expected Impact | Verification |
|---|---|---|---|---|
| Redis Query Caching | `Cache::remember('dashboard_stats', 300, fn() => ...)` | UI tidak menunggu lama saat load dashboard | TTFB < 200ms untuk dashboard | Clockwork / Laravel Telescope |
| Product Cache | Cache list 100 produk populer, invalidasi via Observer | - | Pencarian awal super cepat | Query count berkurang |
| **Stok Real-time (Wajib, bukan opsional)** | Baca stok SELALU dari tabel `product_stock` (lihat `DATA_MODEL.md`), **JANGAN pernah** hitung ulang dari `stock_movements` pada request baca (list produk, pencarian POS, dashboard). `stock_movements` hanya dibaca saat user membuka kartu stok/riwayat mutasi spesifik. | Query stok jadi `O(1)` index lookup, tidak melambat seiring `stock_movements` bertambah | Query stok < 20ms walau `stock_movements` sudah jutaan baris | `EXPLAIN` pada query product_stock |
| Low-Stock Alert Cache | `Cache::remember('low_stock_alerts_'.$storeId, 60, fn() => ...)`, invalidasi via Observer tiap `product_stock` berubah | Badge notifikasi tidak query ulang tiap render | Dashboard tidak nge-freeze walau 2000+ produk | Query count dashboard stabil |
| Eager Loading Audit | `Model::preventLazyLoading(!app()->isProduction())` | - | Mengeliminasi N+1 Problem | Error page saat dev jika ada N+1 |
| Database Indexing | Buat *composite index* di tabel transaksi & stok | - | Query `WHERE x AND y` sangat cepat | `EXPLAIN SELECT ...` |
| Cursor Pagination | `Product::orderBy('id')->cursorPaginate(50)` | Implementasi infinite scroll / Alpine intersec | Performa tinggi untuk data puluhan ribu | Query execution time stabil |
| Response Compression | Konfigurasi Nginx `gzip on;` | - | Pengiriman payload berkurang 60-80% | Header `Content-Encoding: gzip` |
| HTTP Caching | Setup ETag & Cache-Control untuk static API | Handle response 304 | Hemat bandwidth API | Tab Network status 304 |
| OPcache | Aktifkan PHP OPcache di production server | - | Waktu kompilasi PHP nol, TTFB meroket | phpinfo() OPcache enabled |

### Code Example: Model Observer for Cache Invalidation
```php
class ProductObserver
{
    public function saved(Product $product)
    {
        Cache::forget('popular_products');
        // Re-generate cache if needed
    }
}
```

### Code Example: Nginx Gzip Config
```nginx
gzip on;
gzip_types text/plain text/css application/json application/javascript text/xml application/xml application/xml+rss text/javascript;
gzip_min_length 1000;
```

---

## 5. FASE 4: Lighthouse Testing & Monitoring (Minggu 7-8)

| Task | Backend Implementation | Frontend Implementation | Expected Impact | Verification |
|---|---|---|---|---|
| Lighthouse CI | Setup GitHub Actions untuk menjalankan unlighthouse/lhci | - | Cegah regresi performa sebelum merge | Status check di PR |
| Real User Monitoring | Sediakan endpoint `/api/metrics` | Gunakan `web-vitals` script (1KB) kirim metrik ke API | Memiliki data performa lapangan sesungguhnya | Database metrics terisi |
| DB Slow Query Log | Set `long_query_time = 1` di MySQL | - | Deteksi dini query lambat di production | File log MySQL |
| Load Testing | Buat K6 / JMeter script, simulasi 50 user paralel | - | Tahu batasan konkurensi sistem | Laporan K6 |
| Performance Budget | Konfigurasi max bundle size di CI | Gagal build jika melebihi target KB | Menjaga ukuran aplikasi tetap lean | CI/CD Logs |
| Health Endpoint | Buat `/api/health` cek status DB, Redis | - | Monitoring uptime mudah via UptimeKuma/Pingdom | Akses ke endpoint |

### Code Example: Lighthouse CI Config (lhci.json)
```json
{
  "ci": {
    "collect": {
      "numberOfRuns": 3,
      "url": ["http://localhost:8000/pos", "http://localhost:8000/dashboard"]
    },
    "assert": {
      "assertions": {
        "categories:performance": ["error", {"minScore": 0.9}],
        "categories:accessibility": ["error", {"minScore": 0.9}]
      }
    }
  }
}
```

---

## 6. Alpine.js Performance Patterns

| Pattern | ❌ Avoid | ✅ Prefer | Why |
|---|---|---|---|
| Data init | `@json($thousandsOfRecords)` dalam `x-data` HTML | Fetch data via API di callback `init()` | Mencegah HTML membengkak & rendering lambat |
| Reactivity scope | Satu `x-data` raksasa untuk satu halaman utuh | Pecah menjadi komponen `x-data` kecil yang independen | Perubahan satu state tidak memicu re-render seluruh halaman |
| DOM updates | Menampilkan 1000 baris DOM dalam `x-for` | Gunakan server pagination, load max 50 baris per view | DOM nodes yang terlalu banyak membunuh performa browser |
| Event handling | Mengirim AJAX tiap ketikan di search box | Gunakan `x-model.debounce.300ms` | Mengurangi spam API ke server |
| FOUC (Flash of Unstyled Content) | Mengandalkan CSS bawaan tanpa penanda | Gunakan `x-cloak` dan CSS `[x-cloak] { display: none !important; }` | UI tidak terlihat "berantakan" sebelum Alpine ter-load |

### Code Example: Efficient Fetch in Alpine
```html
<div x-data="{ products: [], loading: true }" 
     x-init="fetch('/api/products').then(res => res.json()).then(data => { products = data; loading = false })">
    <!-- List -->
</div>
```

---

## 7. Super Template Architecture

Struktur Blade harus sangat efisien, membagi aset sesuai kebutuhan halaman.

### app.blade.php
```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ARKIN POS')</title>
    
    <!-- Critical CSS (Inlined) -->
    <style>
        [x-cloak] { display: none !important; }
        /* Add minimal typography & layout resets here */
    </style>

    <!-- Global CSS -->
    @vite('resources/css/app.css')

    <!-- Page Specific CSS -->
    @stack('styles')
    
    <!-- Alpine.js (Preloaded, defered) -->
    @vite('resources/js/app.js')
</head>
<body>
    <div class="layout-wrapper">
        @include('components.sidebar')
        <main class="main-content">
            @yield('content')
        </main>
    </div>

    <!-- Page Specific Scripts (Loaded at bottom) -->
    @stack('scripts')
</body>
</html>
```

---

## 8. Performance Monitoring Dashboard

Metrik yang wajib dipantau di production:
1. **P95 Response Time:** Menjaga agar 95% request diselesaikan dalam batas waktu yang wajar (< 500ms).
2. **CPU & Memory Usage:** Pantau server lewat htop atau agent (New Relic / Datadog).
3. **Slow Queries Count:** Jumlah kemunculan query lambat harian.
4. **Cache Hit Ratio:** Seberapa sering Redis berhasil memberikan data vs jatuh kembali ke database.

---

## 9. Optimization Timeline

```mermaid
gantt
    title Jadwal Optimasi Performa ARKIN (8 Minggu)
    dateFormat  YYYY-MM-DD
    section HTML & Asset
    Semantic & Image WebP     :2026-07-22, 14d
    section Splitting
    JS/CSS Split & Defer      :2026-08-05, 14d
    section Backend
    Redis & Query Indexing    :2026-08-19, 14d
    section Testing
    Lighthouse & Load Test    :2026-09-02, 14d
```

---

## 10. Notifikasi Stok Minimum — Channel & Implementasi

| Channel | Prioritas | Implementasi | Kapan Digunakan |
|---|---|---|---|
| **In-App Badge** | P0 (wajib) | Badge merah di ikon notifikasi navbar. Polling setiap 5 menit via Alpine.js `setInterval` atau `x-init` dengan fetch ke `/api/v1/stock/alerts/count`. | Selalu aktif |
| **Browser Push** | P1 | Service Worker + Push API. Muncul sebagai desktop notification saat user tidak sedang di tab POS. | Jika browser mendukung |
| **Email Daily Digest** | P2 | Scheduled job jam 07:00 WIB setiap hari. Kirim email ke Owner/Admin berisi daftar produk yang perlu restock. Gunakan Laravel Notification + Mail channel. | Untuk Owner yang tidak selalu buka POS |
| **WhatsApp** | P3 (future) | Integrasi via Fonnte API atau WhatsApp Business API. Kirim pesan otomatis ke nomor Owner saat ada produk kritis (stok = 0). | Future enhancement |

**Implementasi Backend:**
```php
// app/Notifications/LowStockNotification.php
class LowStockNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database', 'mail']; // database = in-app, mail = email
    }
}

// app/Console/Commands/CheckLowStock.php (scheduled daily)
class CheckLowStock extends Command
{
    public function handle(): void
    {
        $lowStockProducts = Product::whereColumn('current_stock', '<', 'min_stock')->get();
        
        if ($lowStockProducts->isNotEmpty()) {
            $admins = User::role(['owner', 'admin'])->get();
            Notification::send($admins, new LowStockNotification($lowStockProducts));
        }
    }
}
```

**Frontend Implementation:**
```html
<!-- Notification Badge -->
<div x-data="notificationBadge()" x-init="startPolling()">
    <button class="nav-icon" x-on:click="showPanel = !showPanel">
        🔔
        <span x-show="count > 0" x-text="count" class="badge-red"></span>
    </button>
</div>

<script>
function notificationBadge() {
    return {
        count: 0,
        showPanel: false,
        async startPolling() {
            await this.fetchCount();
            setInterval(() => this.fetchCount(), 300000); // 5 menit
        },
        async fetchCount() {
            const res = await fetch('/api/v1/stock/alerts/count');
            const data = await res.json();
            this.count = data.count;
        }
    }
}
</script>
```

## 11. Skala Katalog Besar (2000+ Produk) — Checklist Implementasi

Checklist khusus yang wajib dipenuhi sebelum katalog produk melewati ±2000 SKU aktif per toko:

- [ ] Tabel `product_stock` sudah diimplementasikan dan menjadi satu-satunya sumber baca untuk "stok sekarang" (lihat `DATA_MODEL.md`).
- [ ] Semua operasi pengurangan stok memakai atomic conditional update (`WHERE qty >= ?`) di dalam `DB::transaction()`, bukan pola baca-lalu-simpan.
- [ ] Index composite `(category_id, deleted_at)` pada tabel `products` sudah dibuat untuk mempercepat filter list produk per kategori.
- [ ] Endpoint `GET /products` dan `GET /products/search` menggunakan pagination (maks 50 baris) — dilarang `Product::all()`.
- [ ] Fitur Import Produk Massal (lihat `PRD_PUSAT.md` §4.1) berjalan via Queue Job untuk file > 200 baris.
- [ ] Load test dengan 2000+ produk dummy sudah dijalankan dan lolos target di §1 (lihat `TESTING.md` untuk skenario).
- [ ] Test konkurensi (dua request checkout produk sama secara bersamaan) sudah dijalankan dan memastikan stok tidak pernah negatif.

### Optimasi Format Rupiah
- Gunakan `Intl.NumberFormat('id-ID')` untuk formatting di sisi client.
- Lakukan caching instance formatter (jangan membuat instance baru setiap kali dipanggil).
- Di sisi server: gunakan helper `number_format($amount, 0, ',', '.')`.
- TANPA angka desimal untuk format Rupiah.

