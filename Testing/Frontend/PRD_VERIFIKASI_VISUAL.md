# PRD Verifikasi Visual

**Version:** 1.0  
**Last Updated:** 2026-07-22  
**Status:** DRAFT  
**Related Documents:** [PRD_PERFORMANCE_OPTIMIZATION.md](./PRD_PERFORMANCE_OPTIMIZATION.md), [PRD_CODE_LEAN.md](./PRD_CODE_LEAN.md)

Dokumen ini berisi standar UI/Visual QA untuk pengembangan sistem ARKIN Kasir & Stock (POS + Inventory).

## 1. Device Targets

| Device | Resolusi | Penggunaan | Priority |
|---|---|---|---|
| Tablet 10" landscape | 1280×800 | POS kasir | PRIMARY |
| Desktop | 1920×1080 | Dashboard admin | SECONDARY |
| Tablet 8" portrait | 800×1280 | Stok opname | SECONDARY |
| Mobile | 375×812 | Cek laporan owner | TERTIARY |

## 2. Design System

### a) Color System

| Token | Hex | RGB | Penggunaan |
|---|---|---|---|
| `--color-primary` | `#2563EB` | `rgb(37, 99, 235)` | Tombol utama, link, indikator aktif |
| `--color-success` | `#16A34A` | `rgb(22, 163, 74)` | Status sukses, notifikasi positif, tombol simpan |
| `--color-danger` | `#DC2626` | `rgb(220, 38, 38)` | Status error, tombol hapus, peringatan kritis |
| `--color-warning` | `#F59E0B` | `rgb(245, 158, 11)` | Peringatan, stok menipis, status pending |
| `--color-bg` | `#F8FAFC` | `rgb(248, 250, 252)` | Background aplikasi |
| `--color-card` | `#FFFFFF` | `rgb(255, 255, 255)` | Background komponen card, modal, dropdown |
| `--color-text` | `#1E293B` | `rgb(30, 41, 59)` | Teks utama |
| `--color-muted` | `#94A3B8` | `rgb(148, 163, 184)` | Teks sekunder, placeholder, icon non-aktif |
| `--color-border` | `#E2E8F0` | `rgb(226, 232, 240)` | Garis pembatas, border input |

### b) Typography

| Elemen | Font | Size | Weight | Line Height |
|---|---|---|---|---|
| H1 | Inter | 28px | 700 (Bold) | 1.2 |
| H2 | Inter | 22px | 600 (Semi-bold) | 1.3 |
| H3 | Inter | 18px | 600 (Semi-bold) | 1.4 |
| Body | Inter | 15px | 400 (Regular) | 1.5 |
| Button | Inter | 15px | 600 (Semi-bold) | 1.0 |
| Input | Inter | 16px | 400 (Regular) | 1.5 (anti zoom iOS) |
| Caption | Inter | 13px | 400 (Regular) | 1.4 |
| Receipt | Courier New | 12px | 400 (Regular) | 1.2 |
| Grand Total | Inter | 32px | 800 (Extra-bold)| 1.1 |

### c) Spacing Scale

Base unit: 4px
- `4px` (xs)
- `8px` (sm)
- `12px` (md)
- `16px` (lg)
- `24px` (xl)
- `32px` (2xl)
- `48px` (3xl)
- `64px` (4xl)

### d) Border Radius

- `sm`: 4px
- `md`: 8px
- `lg`: 12px
- `xl`: 16px
- `full`: 9999px

### e) Shadow

- `sm`: `0 1px 2px 0 rgba(0, 0, 0, 0.05)`
- `md`: `0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)`
- `lg`: `0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)`

## 3. Component Specifications

### Tombol Aksi Utama
- **CSS Class:** `.btn-primary`
- **Visual Spec:** min-height 48px, background `--color-primary`, border-radius `md`, padding `0 24px`
- **States:** 
  - Hover: darken 10%
  - Active: `transform: scale(0.97)`
  - Disabled: opacity 50%, cursor not-allowed
- **Alpine.js:**
  ```html
  <button class="btn-primary" x-data="{ loading: false }" @click="loading = true; submitForm()">
      <span x-show="!loading">Simpan</span>
      <span x-show="loading" class="spinner"></span>
  </button>
  ```

### Tombol Bahaya
- **CSS Class:** `.btn-danger`
- **Visual Spec:** min-height 48px, background `--color-danger`, border-radius `md`, padding `0 24px`
- **States:** 
  - Hover: darken 10%
  - Active: `transform: scale(0.97)`
- **Alpine.js:** Requires double confirmation.
  ```html
  <button class="btn-danger" x-data="{ confirming: false }" @click="confirming ? deleteItem() : confirming = true" @click.outside="confirming = false">
      <span x-text="confirming ? 'Yakin Hapus?' : 'Hapus'"></span>
  </button>
  ```

### Input Search POS
- **CSS Class:** `.input-search-pos`
- **Visual Spec:** `width: 100%`, font-size `18px`, padding `12px 16px`, border `1px solid --color-border`, border-radius `md`
- **States:** 
  - Focus: border `--color-primary`, `box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2)`
- **Alpine.js:** Autofocus implementation.
  ```html
  <input type="text" class="input-search-pos" x-init="$el.focus()" placeholder="Cari atau scan barcode...">
  ```

### Tabel Keranjang
- **CSS Class:** `.table-cart`
- **Visual Spec:** Fixed header, scrollable body, `max-height: calc(100vh - 300px)`

### Card Total
- **CSS Class:** `.card-total`
- **Visual Spec:** Sticky bottom, font-size `24px` (Grand Total), background `--color-text` (high contrast), text `--color-card`

### Modal Pembayaran
- **CSS Class:** `.modal-overlay`, `.modal-content`
- **Visual Spec:** Centered, black overlay 50% opacity, white content box `max-width: 600px`
- **Animation:** Fade-in transition 300ms

### Toast Notification
- **CSS Class:** `.toast`
- **Visual Spec:** Fixed top-right, padding `16px`, shadow `lg`, color by type (success/danger)
- **Alpine.js:** Auto-dismiss 5s.

### Loading Skeleton
- **CSS Class:** `.skeleton`
- **Animation:** Shimmer effect using linear gradient animation over 1.5s infinite

### Badge Notifikasi
- **CSS Class:** `.badge-dot`
- **Visual Spec:** Red dot, size 18x18px, border-radius full, absolute positioned top-right of icon

### Sidebar Navigation
- **CSS Class:** `.sidebar`
- **Visual Spec:** Width 250px, collapsible to 64px, transition 300ms

### Dropdown Select
- **CSS Class:** `.dropdown`
- **Visual Spec:** Custom styled standard select or Alpine-based dropdown list

### Pagination
- **CSS Class:** `.pagination`
- **Visual Spec:** Horizontal list of square buttons `36x36px`

## 4. Page Layout Specs

- **POS Page:** 2-column layout. 
  - Kiri: Search bar + Product list grid
  - Kanan (width: 350px - 400px): Cart table, Total, Payment button
- **Dashboard:** CSS Grid untuk cards (minmax 250px, 1fr) + area chart besar di bawahnya.
- **Product List:** Table view dengan kolom aksi, filter header.
- **Form Page:** Centered card, `max-width: 600px`.

## 5. Responsive Breakpoints

- `sm`: 640px (Mobile landscape / phablet)
- `md`: 768px (Tablet portrait)
- `lg`: 1024px (Tablet landscape / small laptop)
- `xl`: 1280px (Desktop)

## 6. Animation Standards

- **Duration:** 150ms untuk micro-interactions (hover, active), 300ms untuk modal/drawer.
- **Easing:** `ease-in-out` untuk sebagian besar transisi.

## 7. Accessibility

- **Contrast:** WCAG AA (ratio ≥ 4.5:1) pada semua teks terhadap background.
- **Focus:** Indikator focus jelas (`box-shadow` pada input/button aktif).
- **ARIA:** Menggunakan `aria-label` untuk ikon tanpa teks.

## 8. Print Styles

Spesifikasi struk cetak (Thermal Printer):
- **Lebar Kertas:** 58mm atau 80mm
- **Font:** Courier New, 12px (atau monospace bawaan printer ESC/POS)
- **Margin:** 0
- **Warna:** Hitam putih polos (CSS: `@media print`)

## 9. Visual QA Checklist

- [ ] Resolusi 1280x800 tidak memiliki scroll horizontal
- [ ] Kontras teks lulus standar WCAG AA 4.5:1
- [ ] Hover states terlihat pada semua tombol interaktif
- [ ] Input font-size min 16px untuk menghindari auto-zoom di iOS
- [ ] Modal dapat ditutup dengan klik overlay
- [ ] Modal dapat ditutup dengan tombol ESC
- [ ] Auto-focus bekerja pada input barcode di halaman kasir
- [ ] Tombol delete memiliki konfirmasi kedua (double confirm)
- [ ] Struk cetak terpotong rapi dengan lebar maksimal 80mm
- [ ] Indikator loading muncul saat proses simpan/bayar
- [ ] Animasi modal dan toast terasa natural (±300ms)

## 10. Offline Mode & Security UI

### Offline Mode UI Components

| Komponen | Spesifikasi | Implementasi |
|---|---|---|
| **Banner Offline** | Full-width bar di atas halaman, background `--color-warning` (#F59E0B), text white, icon ⚠️, text "Mode Offline — Transaksi disimpan lokal" | `<div x-show="!navigator.onLine" class="offline-banner">` |
| **Badge Pending Sync** | Di sebelah banner, menunjukkan jumlah transaksi yang belum sync. Format: "3 transaksi menunggu sync" | Counter dari IndexedDB |
| **Sync Indicator** | Saat kembali online, tampilkan progress bar "Menyinkronkan... 2/5 transaksi" | Alpine component dengan progress state |
| **Sync Success** | Toast hijau "✅ Semua transaksi berhasil disinkronkan" | Auto-dismiss 5 detik |
| **Sync Conflict** | Modal warning jika ada konflik stok saat sync | Tampilkan detail konflik, opsi: force atau cancel |

### Auto-Lock Screen

| State | UI | Implementasi |
|---|---|---|
| **Active** | Normal POS view | — |
| **Warning** (4 menit idle) | Overlay semi-transparan: "Layar akan terkunci dalam 60 detik" dengan countdown | `setTimeout` + overlay Alpine |
| **Locked** (5 menit idle) | Full-screen blur + form PIN 4-6 digit di tengah. Logo toko di atas. | `x-data="lockScreen()"` dengan idle timer |
| **Unlocked** | Kembali ke state sebelum lock, tanpa kehilangan data keranjang | Restore state dari Alpine store |

**CSS untuk Lock Screen:**
```css
.lock-overlay {
    position: fixed;
    inset: 0;
    backdrop-filter: blur(20px);
    background: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.pin-input {
    display: flex;
    gap: 12px;
}

.pin-input input {
    width: 56px;
    height: 64px;
    text-align: center;
    font-size: 24px;
    font-weight: 700;
    border: 2px solid var(--color-border);
    border-radius: var(--radius-md);
}
```
