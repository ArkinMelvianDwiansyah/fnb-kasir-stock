# AGENTS.md — F&B Kasir & Stock (POS Cafe & Resto Edition)

> Repository ini adalah produk mandiri **POS F&B (Cafe & Resto)** hasil pemisahan bersih dari `portofolio-kasir-pos`, berfokus pada alur layanan makanan & minuman dengan identitas visual **Tave Sky Blue** (*Plus Jakarta Sans*).

---

## 1. Tech Stack & Struktur Inti
- **Backend:** PHP `^8.3`, Laravel `^13.8`, `spatie/laravel-permission` `^8.3`, `maatwebsite/excel` `^3.1`, `picqer/php-barcode-generator` `^3.2` (barcode nomor struk).
- **Frontend:** Blade templates (`resources/views/`), Alpine.js `^3.15.12` via Vite (`resources/js/{app,pos-system,dashboard-charts,table-ajax}.js`), Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), SweetAlert2 CDN, Chart.js CDN (hanya mode kurva dashboard). **Dilarang menggunakan React/Vue.**
- **Assets:** Entry point Vite di `vite.config.js` (`resources/css/app.css`, `resources/js/app.js`). Wajib jalankan `npm run build` setelah mengubah Blade/Tailwind/JS.
- **Testing:** PHPUnit `^12.5` menggunakan SQLite `:memory:` (`phpunit.xml`).
- **Dokumen terkait:** Baca [PRD/CONTEXT_HANDOVER.md](PRD/CONTEXT_HANDOVER.md) dan [PRD/CHANGELOG.md](PRD/CHANGELOG.md).

---

## 2. Invarian Keamanan & Logika Bisnis (WAJIB DIPERTAHANKAN)
1. **Server-Side Pricing & Atomic Checkout:** `App\Services\TransactionService::processCheckout()` mengurutkan item berdasarkan `product_id` di dalam `DB::transaction`, memakai `idempotency_key` untuk mencegah double-charge, serta menghitung harga menu, pajak, diskon, dan biaya `Packaging / Delivery` (`shipping_cost`) sepenuhnya di server.
2. **Alur Order F&B:** Mendukung 3 tipe order (`dine_in`, `takeaway`, `delivery`), nomor meja (`table_number`, otomatis kosong saat `takeaway`/`delivery`), nama tamu (`guest_name`), catatan per item (`notes`), dan biaya `Packaging / Delivery`. Fitur multi-satuan grosir & cetak label barcode sengaja dipangkas dari repo ini.
3. **RBAC & Middleware (`routes/web.php`, `bootstrap/app.php`):**
   - Semua route terautentikasi wajib melewati `['auth', 'force_password_change']`.
   - `Owner|Admin Toko|Kasir`: POS (`/pos`, `/api/pos/products`, `/api/pos/stock-sync` dengan `throttle:30,1`), `/checkout`, dan `/transactions*`.
   - `Owner|Admin Toko`: `/dashboard`, `/api/dashboard/chart-data`, `/products*`, `/categories*`, `/units*`, `/customers*`, `/stock*`, `/stock-opname*`, `/owner-display`, `/reports/sales*`, dan `/settings*` (kecuali employees, activity-logs, backup).
   - `Owner` saja: `/settings/employees*`, `/settings/activity-logs`, `/settings/backup*`.
4. **Rate Limiting & Error Pages:** `POST /login` memakai `throttle:5,1`; JSON API mengembalikan JSON untuk `api/*` atau `expectsJson()`; custom error views berada di `resources/views/errors/{403,404,419,429,500,layout}.blade.php`.

---

## 3. UI & Anti-Slop Skills Lokal (`.agents/skills/`)
Folder `.agents/skills/` berisi 13 skill lokal (di-ignore dari Git oleh `.gitignore`):
- `frontend-design`, `ui-ux-pro-max`, `design-system`, `ui-styling`, `taste-skill`
- `antislop-pixel`, `antislop-design`, `antislop`, `antislop-ui`, `antislop-layoutmobile`, `antislop-human`, `antislop-copywriting`, `antislop-code`

---

## 4. Checklist Verifikasi Wajib Sebelum Selesai
1. `npm run build` — asset Vite terkompilasi tanpa error.
2. `php vendor/bin/phpunit` — test suite lulus tanpa failure.
3. Verifikasi browser — 0 console/HTTP error, tidak ada overflow horizontal (desktop & mobile).
4. Tidak ada file sensitif (`.env`, kredensial, dump SQL, upload sementara) yang ikut ter-commit ke Git.
