# Spesifikasi Kontrak API (API Contract)

**Versi:** 1.0  
**Tanggal Update Terakhir:** 2026-07-22  
**Status:** Active  

Dokumen ini menjelaskan antarmuka RESTful API untuk komunikasi klien (Mobile App, POS Desktop) dengan sistem backend ARKIN Kasir & Stock. Sistem ini dibangun menggunakan Laravel 11 (PHP 8.3).

---

## 1. Base URL & Versioning
Semua endpoint berawalan dengan rute base dan versi.
**Base URL:** `https://api.arkin.com/api/v1/`

---

## 2. Autentikasi (Authentication)
Menggunakan **Laravel Sanctum**. 
- Untuk klien SPA/PWA lokal (Alpine.js) menggunakan sistem *cookie-based*.
- Untuk klien eksternal/Mobile menggunakan *Bearer Token*.

Setiap request ber-autentikasi wajib menyertakan header:
`Authorization: Bearer {token}`
`Accept: application/json`

Rate limiting berlaku secara umum: 60 request per menit. Endpoint login (5 percobaan per menit).

---

## 3. Format Respon Standar

**Respon Sukses (200 OK, 201 Created)**
```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": { ... },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 50,
    "last_page": 4,
    "from": 1,
    "to": 15
  }
}
```

**Respon Error (4xx, 5xx)**
```json
{
  "success": false,
  "message": "Validasi gagal",
  "errors": {
    "email": ["Format email tidak valid"]
  },
  "error_code": "ERR_VALIDATION_422"
}
```

---

## 4. Endpoint Groups

### 1. Auth

#### `POST /auth/login`
- **Deskripsi:** Mendapatkan token akses.
- **Auth Required:** No
- **Request Body:**
  ```json
  {
    "email": "kasir1@arkin.com",
    "password": "password123",
    "device_name": "POS_Kasir_Depan"
  }
  ```
- **Success Response:**
  ```json
  {
    "success": true,
    "message": "Login berhasil",
    "data": {
      "token": "1|abcdefghijklmnop",
      "user": {
        "id": 1,
        "name": "Budi Santoso",
        "role": "kasir"
      }
    }
  }
  ```

#### `POST /auth/logout`
- **Deskripsi:** Menghapus token akses saat ini.
- **Auth Required:** Yes
- **Success Response:** `200 OK` `{"success": true, "message": "Logout berhasil"}`

#### `GET /auth/me`
- **Deskripsi:** Mengambil data user yang sedang login.
- **Auth Required:** Yes
- **Success Response:** `200 OK` (mengembalikan object user)

#### `POST /auth/change-password`
- **Deskripsi:** Mengubah password user yang sedang login.
- **Auth Required:** Yes
- **Request Body:** `current_password`, `new_password`, `new_password_confirmation`

---

### 2. Products

#### `GET /products`
- **Deskripsi:** Mengambil daftar produk (mendukung search, filter, pagination).
- **Auth Required:** Yes
- **Query Params:** `?search=indomie&category_id=2&page=1`
- **Success Response:**
  ```json
  {
    "success": true,
    "message": "Daftar produk",
    "data": [
      {
        "id": 101,
        "sku": "SKU-001",
        "barcode": "8999999123456",
        "name": "Indomie Goreng Special",
        "category_id": 2,
        "category_name": "Makanan Instan",
        "sell_price": 3500,
        "purchase_price": 3000,
        "stock": 145,
        "min_stock": 20
      }
    ],
    "meta": { "current_page": 1, "per_page": 15, "total": 120 }
  }
  ```

#### `GET /products/{id}`
- **Deskripsi:** Mengambil detail satu produk beserta info stok.
- **Auth Required:** Yes

#### `POST /products`
- **Deskripsi:** Menambahkan produk baru.
- **Auth Required:** Yes (admin/owner)
- **Request Body:** `sku`, `barcode`, `name`, `category_id`, `sell_price`, `purchase_price`, `min_stock`

#### `PUT /products/{id}`
- **Deskripsi:** Mengupdate data produk.
- **Auth Required:** Yes (admin/owner)

#### `DELETE /products/{id}`
- **Deskripsi:** Menghapus produk (soft delete).
- **Auth Required:** Yes (admin/owner)

#### `GET /products/low-stock`
- **Deskripsi:** Mengambil produk yang stoknya di bawah `min_stock`.
- **Auth Required:** Yes

#### `GET /products/search`
- **Deskripsi:** Quick search untuk kasir (berdasarkan nama, sku, barcode).
- **Auth Required:** Yes (kasir/admin/owner)
- **Query Params:** `?q=8999999123456`

#### `POST /products/{id}/photo`
- **Deskripsi:** Upload foto produk. (multipart/form-data)
- **Auth Required:** Yes (admin/owner)

---

### 3. Categories

#### `GET /categories`
- **Deskripsi:** Mengambil daftar kategori (bentuk tree/hierarki).
- **Auth Required:** Yes

#### `POST /categories`
- **Deskripsi:** Menambah kategori baru.
- **Auth Required:** Yes (admin/owner)

#### `PUT /categories/{id}`
- **Deskripsi:** Mengupdate kategori.
- **Auth Required:** Yes (admin/owner)

#### `DELETE /categories/{id}`
- **Deskripsi:** Menghapus kategori (hanya jika tidak ada produk terkait).
- **Auth Required:** Yes (admin/owner)

---

### 4. Suppliers

#### `GET /suppliers`
- **Deskripsi:** Daftar supplier.
- **Auth Required:** Yes

#### `POST /suppliers`
- **Deskripsi:** Tambah supplier.
- **Auth Required:** Yes (admin/owner)
- **Request Body:** `name`, `phone`, `address`, `contact_person`

#### `PUT /suppliers/{id}`
- **Deskripsi:** Update supplier.
- **Auth Required:** Yes (admin/owner)

#### `DELETE /suppliers/{id}`
- **Deskripsi:** Hapus supplier.
- **Auth Required:** Yes (admin/owner)

---

### 5. Shifts

#### `POST /shifts/open`
- **Deskripsi:** Membuka shift kasir.
- **Auth Required:** Yes (kasir)
- **Request Body:**
  ```json
  {
    "opening_balance": 150000,
    "notes": "Modal awal dari laci"
  }
  ```

#### `POST /shifts/close`
- **Deskripsi:** Menutup shift kasir.
- **Auth Required:** Yes (kasir)
- **Request Body:**
  ```json
  {
    "actual_balance": 2500000
  }
  ```
- **Success Response:** Mengembalikan summary (expected_balance, difference).

#### `GET /shifts/current`
- **Deskripsi:** Mendapatkan shift yang sedang aktif untuk user tersebut.
- **Auth Required:** Yes

#### `GET /shifts/{id}`
- **Deskripsi:** Detail shift beserta total transaksi.
- **Auth Required:** Yes

#### `GET /shifts`
- **Deskripsi:** Riwayat shift (history).
- **Auth Required:** Yes (admin/owner)

---

### 6. Transactions / POS

#### `POST /transactions`
- **Deskripsi:** Membuat transaksi penjualan baru. Atomik (mengurangi stok).
- **Auth Required:** Yes (kasir/admin/owner)
- **Request Body:**
  ```json
  {
    "idempotency_key": "b3f1c2e4-8a2d-4e3f-9c1a-1234567890ab",
    "customer_id": null,
    "payment_method": "cash",
    "paid_amount": 50000,
    "items": [
      {
        "product_id": 101,
        "qty": 2,
        "sell_price": 3500
      },
      {
        "product_id": 105,
        "qty": 1,
        "sell_price": 5000
      }
    ]
  }
  ```
  > `idempotency_key` **wajib** diisi UUID unik yang di-generate client (Alpine.js, `crypto.randomUUID()`) sekali per percobaan checkout — dipakai ulang persis sama kalau request di-retry (misal timeout/double klik). Server akan mengembalikan transaksi yang sudah ada kalau key ini sudah pernah diproses sebelumnya, bukan memproses ulang. Lihat `CLAUDE.md` §3 "Atomic Stock Update".
- **Success Response:**
  ```json
  {
    "success": true,
    "data": {
      "id": 501,
      "receipt_number": "TRX-260722-001",
      "subtotal": 12000,
      "grand_total": 12000,
      "change": 38000
    }
  }
  ```

#### `GET /transactions/{id}`
- **Deskripsi:** Detail transaksi.
- **Auth Required:** Yes

#### `GET /transactions`
- **Deskripsi:** Daftar transaksi dengan filter date, shift, status.
- **Auth Required:** Yes

#### `POST /transactions/{id}/void`
- **Deskripsi:** Membatalkan transaksi (mengembalikan stok).
- **Auth Required:** Yes (admin/owner)
- **Request Body:** `reason` (contoh: "Salah input")

#### `GET /transactions/{id}/receipt`
- **Deskripsi:** Data khusus untuk cetak struk (printer thermal).
- **Auth Required:** Yes

---



### 7. Hold & Recall

#### `POST /transactions/hold`
- **Deskripsi:** Menyimpan (hold) keranjang saat ini.
- **Auth Required:** Yes (kasir)
- **Request Body:** Sama dengan buat transaksi, ditambah `reference_name`.

#### `GET /transactions/held`
- **Deskripsi:** Daftar transaksi yang di-hold.
- **Auth Required:** Yes (kasir)

#### `POST /transactions/held/{id}/recall`
- **Deskripsi:** Memanggil (recall) transaksi yang di-hold menjadi aktif.
- **Auth Required:** Yes (kasir)

#### `DELETE /transactions/held/{id}`
- **Deskripsi:** Menghapus transaksi yang di-hold.
- **Auth Required:** Yes (kasir)

---

### 8. Purchases / Stok Masuk

#### `GET /purchases`
- **Deskripsi:** Daftar pembelian/kulakan dari supplier.
- **Auth Required:** Yes (admin/owner)

#### `GET /purchases/{id}`
- **Deskripsi:** Detail pembelian.
- **Auth Required:** Yes (admin/owner)

#### `POST /purchases`
- **Deskripsi:** Buat draft pembelian.
- **Auth Required:** Yes (admin/owner)
- **Request Body:** `supplier_id`, `items` (product_id, qty, purchase_price)

#### `PUT /purchases/{id}`
- **Deskripsi:** Update draft pembelian.
- **Auth Required:** Yes (admin/owner)

#### `POST /purchases/{id}/complete`
- **Deskripsi:** Menandai barang telah diterima, menambah stok secara riil.
- **Auth Required:** Yes (admin/owner)

#### `DELETE /purchases/{id}`
- **Deskripsi:** Menghapus/membatalkan draft pembelian.
- **Auth Required:** Yes (admin/owner)

---

### 9. Stock Management

#### `POST /stock/adjustments`
- **Deskripsi:** Melakukan penyesuaian stok (hilang/rusak/bonus).
- **Auth Required:** Yes (admin/owner)
- **Request Body:** `product_id`, `type` (in/out), `qty`, `reason`.

#### `GET /stock/adjustments`
- **Deskripsi:** Riwayat penyesuaian stok.
- **Auth Required:** Yes (admin/owner)

#### `POST /stock/opname`
- **Deskripsi:** Menyimpan hasil perhitungan fisik (Stock Opname).
- **Auth Required:** Yes (admin/owner)

#### `GET /stock/opname`
- **Deskripsi:** Riwayat stock opname.
- **Auth Required:** Yes (admin/owner)

#### `GET /stock/cards/{product_id}`
- **Deskripsi:** Kartu stok (histori pergerakan stok satu produk).
- **Auth Required:** Yes (admin/owner)

#### `GET /stock/alerts`
- **Deskripsi:** Ringkasan peringatan stok menipis.
- **Auth Required:** Yes

---

### 10. Customers / Members

#### `GET /customers`
- **Deskripsi:** Daftar pelanggan.
- **Auth Required:** Yes

#### `GET /customers/{id}`
- **Deskripsi:** Detail pelanggan (termasuk riwayat transaksi).
- **Auth Required:** Yes

#### `POST /customers`
- **Deskripsi:** Tambah pelanggan baru.
- **Auth Required:** Yes
- **Request Body:** `name`, `phone`, `email`, `address`.

#### `PUT /customers/{id}`
- **Deskripsi:** Update data pelanggan.
- **Auth Required:** Yes

#### `DELETE /customers/{id}`
- **Deskripsi:** Hapus pelanggan (soft delete).
- **Auth Required:** Yes (admin/owner)

#### `GET /customers/search`
- **Deskripsi:** Cari cepat (berdasarkan no HP/nama).
- **Auth Required:** Yes

#### `GET /customers/{id}/export-data`
- **Deskripsi:** Ekspor data pelanggan spesifik untuk mematuhi hak akses UU PDP.
- **Auth Required:** Yes (admin/owner)
- **Success Response:** Mengembalikan JSON atau file (PDF/CSV) berisi semua data personal pelanggan.

#### `POST /customers/{id}/anonymize`
- **Deskripsi:** Menghapus (anonymize) data identitas pelanggan sesuai hak hapus UU PDP. Nama diubah, nomor HP & email dihapus.
- **Auth Required:** Yes (admin/owner)

---

---

### 11. Reports (Laporan)

#### `GET /reports/sales`
- **Deskripsi:** Laporan penjualan.
- **Auth Required:** Yes (admin/owner)
- **Query Params:** `?start_date=2026-07-01&end_date=2026-07-31&group_by=day`

#### `GET /reports/profit`
- **Deskripsi:** Laporan laba/rugi kotor (Pendapatan - HPP).
- **Auth Required:** Yes (owner)
- **Query Params:** `?start_date=2026-07-01&end_date=2026-07-31`

#### `GET /reports/stock`
- **Deskripsi:** Laporan nilai stok (Aset).
- **Auth Required:** Yes (owner)
- **Query Params:** `?category_id=2`

#### `GET /reports/cashier`
- **Deskripsi:** Laporan performa kasir per shift.
- **Auth Required:** Yes (admin/owner)

#### `GET /reports/products/best-sellers`
- **Deskripsi:** Produk terlaris.
- **Auth Required:** Yes (admin/owner)
- **Query Params:** `?limit=10&period=month`

#### `GET /reports/products/slow-moving`
- **Deskripsi:** Produk yang tidak laku/lambat terjual.
- **Auth Required:** Yes (admin/owner)

#### `GET /reports/daily-summary`
- **Deskripsi:** Ringkasan hari ini (Total penjualan, trx, item).
- **Auth Required:** Yes (admin/owner)

#### `GET /reports/export/{type}`
- **Deskripsi:** Export laporan ke PDF atau Excel.
- **Auth Required:** Yes (admin/owner)
- **Query Params:** `?format=excel`

---

### 12. Users & Roles

#### `GET /users`
- **Deskripsi:** Daftar user/pegawai.
- **Auth Required:** Yes (admin/owner)

#### `POST /users`
- **Deskripsi:** Tambah pegawai baru.
- **Auth Required:** Yes (owner)
- **Request Body:** `name`, `email`, `password`, `role_id`

#### `PUT /users/{id}`
- **Deskripsi:** Update data pegawai.
- **Auth Required:** Yes (owner)

#### `DELETE /users/{id}`
- **Deskripsi:** Deaktivasi pegawai (jangan hapus permanen untuk histori).
- **Auth Required:** Yes (owner)

#### `PUT /users/{id}/role`
- **Deskripsi:** Mengubah role pegawai.
- **Auth Required:** Yes (owner)

#### `GET /roles`
- **Deskripsi:** Daftar role (owner, admin, kasir).
- **Auth Required:** Yes (owner)

#### `GET /roles/{id}/permissions`
- **Deskripsi:** Daftar hak akses (permissions) suatu role.
- **Auth Required:** Yes (owner)

---

### 13. Settings

#### `GET /settings`
- **Deskripsi:** Semua konfigurasi sistem.
- **Auth Required:** Yes (admin/owner)

#### `GET /settings/{group}`
- **Deskripsi:** Konfigurasi berdasarkan grup (store, printer).
- **Auth Required:** Yes

#### `PUT /settings`
- **Deskripsi:** Batch update konfigurasi.
- **Auth Required:** Yes (admin/owner)

#### `POST /settings/logo`
- **Deskripsi:** Upload logo toko (multipart/form-data).
- **Auth Required:** Yes (admin/owner)

---

### 14. Activity Logs

#### `GET /activity-logs`
- **Deskripsi:** Jejak rekam aktivitas user (Audit Trail).
- **Auth Required:** Yes (owner)
- **Query Params:** `?user_id=2&action=delete_product&date_from=2026-07-01`

---

### 15. Dashboard

#### `GET /dashboard`
- **Deskripsi:** Statistik ringkasan untuk halaman utama dashboard.
- **Auth Required:** Yes
- **Success Response:**
  ```json
  {
    "success": true,
    "data": {
      "today_sales": 1500000,
      "today_transactions": 45,
      "top_products": [],
      "low_stock_count": 5
    }
  }
  ```

---

### 16. Health Check

#### `GET /health`
- **Deskripsi:** Mengecek status layanan sistem.
- **Auth Required:** No
- **Success Response:**
  ```json
  {
    "status": "up",
    "db": "ok",
    "redis": "ok",
    "queue": "ok",
    "disk_usage": "45%"
  }
  ```
