# Dokumentasi Model Data (Database Schema)

**Versi:** 2.1  
**Tanggal Update Terakhir:** 2026-07-27  
**Status:** Active  

Dokumen ini berisi struktur model data (database schema) lengkap untuk sistem ARKIN Kasir & Stock (POS + Inventory). Sistem ini dirancang untuk mendukung operasional multi-outlet dan pengelolaan persediaan yang presisi.

> [!IMPORTANT]
> **Changelog v2.1:** Ditambahkan tabel `product_stock` sebagai cache saldo stok saat ini (read-model), terpisah dari `stock_movements` yang tetap menjadi ledger/audit trail. Perubahan ini wajib ada sebelum katalog produk melebihi ±2000 SKU aktif, agar pencarian POS, dashboard, dan alert stok minimum tidak menghitung ulang dari ledger setiap request. Ditambahkan juga kolom `idempotency_key` (unique) di tabel `transactions` untuk mencegah double-potong stok akibat double-klik/retry jaringan saat checkout — lihat `CLAUDE.md` §3.

---

## 1. Arsitektur Multi-Toko & Standar Tipe Data (Architecture & Standards)

> [!IMPORTANT]
> **Multi-Store Architecture Note**  
> Produk bersifat GLOBAL (satu master produk untuk semua toko). Stok dipisahkan per toko melalui `stock_movements.store_id`. Setiap `shift` terikat pada satu `store_id`. Transaksi dihubungkan ke toko melalui shift.

> [!NOTE]
> **Standar Nilai Uang (Rupiah)**  
> Rupiah tidak menggunakan desimal. Semua nilai uang disimpan sebagai bilangan bulat (tanpa sen) menggunakan tipe `DECIMAL(15,0)`. Pengecualian hanya berlaku pada `unit_conversions.conversion_factor` yang menggunakan `DECIMAL(10,4)`.

---

## 2. Entity Relationship Diagram (ERD)

Berikut adalah relasi antar tabel dalam sistem ARKIN menggunakan format Mermaid.

```mermaid
erDiagram
    stores ||--o{ users : "has"
    stores ||--o{ shifts : "has"
    stores ||--o{ purchases : "has"
    stores ||--o{ stock_movements : "tracks"
    stores ||--o{ held_transactions : "holds"

    users ||--o{ model_has_roles : "has"
    users ||--o{ model_has_permissions : "has"
    roles ||--o{ model_has_roles : "assigns"
    permissions ||--o{ model_has_permissions : "assigns"
    
    users ||--o{ shifts : "creates"
    users ||--o{ transactions : "processes"
    users ||--o{ purchases : "creates"
    users ||--o{ activity_logs : "generates"
    users ||--o{ held_transactions : "creates"

    categories ||--o{ categories : "parent_of"
    categories ||--o{ products : "categorizes"

    units ||--o{ unit_conversions : "source"
    units ||--o{ unit_conversions : "target"
    units ||--o{ products : "measures"

    products ||--o{ transaction_items : "included_in"
    products ||--o{ purchase_items : "included_in"
    products ||--o{ stock_movements : "tracks"
    products ||--o{ unit_conversions : "has_conversion"
    products ||--o{ product_stock : "has_current_balance"
    stores ||--o{ product_stock : "tracks"

    suppliers ||--o{ purchases : "supplies"
    
    customers ||--o{ transactions : "makes"

    shifts ||--o{ transactions : "records"
    shifts ||--o{ held_transactions : "holds"

    transactions ||--o{ transaction_items : "contains"
    purchases ||--o{ purchase_items : "contains"

    transactions ||--o{ stock_movements : "triggers"
    purchases ||--o{ stock_movements : "triggers"
```

---

## 3. Definisi Tabel (Table Definitions)

### 3.1 Data Master Induk & Akses

#### Tabel `stores`
Menyimpan data cabang/outlet toko.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `name` | VARCHAR(255) | No | - | Nama outlet |
| `address` | TEXT | Yes | NULL | Alamat outlet |
| `phone` | VARCHAR(50) | Yes | NULL | Nomor telepon outlet |
| `is_active` | BOOLEAN | No | true | Status outlet |
| `created_at` | TIMESTAMP | Yes | NULL | Tanggal pembuatan |
| `updated_at` | TIMESTAMP | Yes | NULL | Tanggal pembaruan |

**Relationships:** `hasMany` Users, Shifts, Purchases, StockMovements, HeldTransactions.
**Sample Data Row:** `{id: 1, name: 'ARKIN Pusat', address: 'Jl. Merdeka No 1', is_active: 1}`

#### Tabel `users`
Menyimpan data pengguna aplikasi (kasir, admin, owner).

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `store_id` | BIGINT UNSIGNED | Yes | NULL | FK to stores (toko penempatan) |
| `name` | VARCHAR(255) | No | - | Nama lengkap |
| `email` | VARCHAR(255) | No | - | Alamat email unik |
| `password` | VARCHAR(255) | No | - | Password (hashed) |
| `created_at` | TIMESTAMP | Yes | NULL | Tanggal pembuatan |
| `updated_at` | TIMESTAMP | Yes | NULL | Tanggal pembaruan |
| `deleted_at` | TIMESTAMP | Yes | NULL | Soft delete |

**Indexes:** `users_email_unique` (email), `users_store_id_foreign` (store_id)
**Relationships:** `belongsTo` Store, `hasRoles`, `hasPermissions` (via Spatie).
**Contoh Migrasi:**
```php
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_id')->nullable()->constrained('stores')->restrictOnDelete();
    $table->string('name');
    $table->string('email')->unique();
    $table->string('password');
    $table->rememberToken();
    $table->timestamps();
    $table->softDeletes();
});
```

#### Tabel `roles` & `permissions` (Spatie)
Menggunakan standar package Spatie Permission.
- **Tabel default:** `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
- **Default Roles:** `owner`, `admin`, `kasir`.
- **Default Permissions:** `manage_users`, `manage_roles`, `manage_settings`, `manage_products`, `manage_categories`, `manage_stock`, `perform_opname`, `create_transaction`, `void_transaction`, `print_receipt`, `view_reports`.

### 3.2 Pelanggan & Pengaturan

#### Tabel `customers`
Menyimpan data pelanggan untuk riwayat transaksi.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `name` | VARCHAR(255) | No | - | Nama pelanggan |
| `phone` | VARCHAR(50) | No | - | Nomor WhatsApp (Unique) |
| `email` | VARCHAR(255) | Yes | NULL | Email pelanggan |
| `address` | TEXT | Yes | NULL | Alamat pelanggan |
| `notes` | TEXT | Yes | NULL | Catatan tambahan |
| `is_active` | BOOLEAN | No | true | Status pelanggan |
| `created_at` | TIMESTAMP | Yes | NULL | Tanggal pembuatan |
| `updated_at` | TIMESTAMP | Yes | NULL | Tanggal pembaruan |
| `deleted_at` | TIMESTAMP | Yes | NULL | Soft delete |

**Indexes:** `customers_phone_unique` (phone), `index_is_active` (is_active).
**Relationships:** `hasMany` Transactions.
**Sample Data Row:** `{name: 'Budi', phone: '08123456789'}`
**Contoh Migrasi:**
```php
Schema::create('customers', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('phone')->unique();
    $table->string('email')->nullable();
    $table->text('address')->nullable();
    $table->text('notes')->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
    $table->softDeletes();
    
    $table->index('is_active');
});
```

#### Tabel `settings`
Menyimpan pengaturan aplikasi secara dinamis (key-value pair).

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `key` | VARCHAR(100) | No | - | Key pengaturan (Unique) |
| `value` | TEXT | No | - | Nilai pengaturan |
| `group` | VARCHAR(50) | No | - | Kelompok pengaturan (store, printer) |
| `type` | ENUM | No | 'string' | 'string', 'integer', 'boolean', 'json' |
| `description` | TEXT | Yes | NULL | Deskripsi pengaturan |
| `updated_at` | TIMESTAMP | Yes | NULL | Tanggal pembaruan |

**Indexes:** `settings_key_unique` (key), `index_group` (group).
**Sample Data Row:** `{key: 'store_name', value: 'Toko ARKIN', group: 'store', type: 'string'}`
**Contoh Migrasi:**
```php
Schema::create('settings', function (Blueprint $table) {
    $table->id();
    $table->string('key', 100)->unique();
    $table->text('value');
    $table->string('group', 50);
    $table->enum('type', ['string', 'integer', 'boolean', 'json'])->default('string');
    $table->text('description')->nullable();
    $table->timestamp('updated_at')->nullable();
});
```

### 3.3 Data Master Produk

#### Tabel `categories`
Kategori produk mendukung hierarki *parent-child*.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `parent_id` | BIGINT UNSIGNED | Yes | NULL | Self-referencing FK |
| `name` | VARCHAR(255) | No | - | Nama kategori |
| `slug` | VARCHAR(255) | No | - | URL slug unik |

**Relationships:** `belongsTo` Parent Category, `hasMany` Children Categories, `hasMany` Products.

#### Tabel `units`
Data satuan ukur barang.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `name` | VARCHAR(100) | No | - | Nama satuan |
| `abbreviation` | VARCHAR(20) | No | - | Singkatan |
| `is_active` | BOOLEAN | No | true | Status |
| `created_at` | TIMESTAMP | Yes | NULL | Tanggal pembuatan |
| `updated_at` | TIMESTAMP | Yes | NULL | Tanggal pembaruan |

**Sample Data Row:** `{name: 'Dus/Box', abbreviation: 'Dus'}`
**Contoh Migrasi:**
```php
Schema::create('units', function (Blueprint $table) {
    $table->id();
    $table->string('name', 100);
    $table->string('abbreviation', 20);
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

#### Tabel `unit_conversions`
Konversi antar satuan (contoh: 1 Dus = 12 Pcs).

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `from_unit_id` | BIGINT UNSIGNED | No | - | FK Unit Asal |
| `to_unit_id` | BIGINT UNSIGNED | No | - | FK Unit Tujuan |
| `product_id` | BIGINT UNSIGNED | Yes | NULL | FK Produk (NULL jika konversi global) |
| `conversion_factor`| DECIMAL(10,4) | No | - | Pengali (contoh: 12.0000) |

**Sample Data Row:** `{from_unit_id: 2 (Dus), to_unit_id: 1 (Pcs), product_id: null, conversion_factor: 12.0000}`
**Contoh Migrasi:**
```php
Schema::create('unit_conversions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('from_unit_id')->constrained('units')->restrictOnDelete();
    $table->foreignId('to_unit_id')->constrained('units')->restrictOnDelete();
    $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
    $table->decimal('conversion_factor', 10, 4);
    $table->timestamps();
});
```

#### Tabel `products`
Data master produk bersifat GLOBAL (berlaku untuk semua toko). Stok tidak di sini, melainkan melalui penghitungan `stock_movements`.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `category_id` | BIGINT UNSIGNED | Yes | NULL | FK ke categories |
| `unit_id` | BIGINT UNSIGNED | No | - | FK ke units (Satuan dasar) |
| `sku` | VARCHAR(100) | No | - | Stock Keeping Unit (Unique) |
| `barcode` | VARCHAR(100) | Yes | NULL | Barcode scanner (Unique) |
| `name` | VARCHAR(255) | No | - | Nama produk |
| `photo` | VARCHAR(255) | Yes | NULL | Path foto produk |
| `buy_price` | DECIMAL(15,0) | No | 0 | Harga beli (HPP) modal |
| `sell_price` | DECIMAL(15,0) | No | 0 | Harga jual dasar |
| `min_stock` | INT | No | 0 | Batas stok minimal (alert) |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |
| `deleted_at` | TIMESTAMP | Yes | NULL | Soft delete |

**Indexes:** `products_sku_unique` (sku), `products_barcode_unique` (barcode), `products_name_fulltext` (name FULLTEXT).
**Relationships:** `hasMany` StockMovements, TransactionItems, PurchaseItems.
**Contoh Migrasi:**
```php
Schema::create('products', function (Blueprint $table) {
    $table->id();
    $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
    $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
    $table->string('sku', 100)->unique();
    $table->string('barcode', 100)->nullable()->unique();
    $table->string('name');
    $table->string('photo')->nullable();
    $table->decimal('buy_price', 15, 0)->default(0);
    $table->decimal('sell_price', 15, 0)->default(0);
    $table->integer('min_stock')->default(0);
    $table->timestamps();
    $table->softDeletes();
    
    $table->fullText('name');
});
```

#### Tabel `product_stock`
**[BARU v2.1]** Cache saldo stok saat ini per produk per toko. Ini adalah *read-model*/*source of truth* untuk "stok sekarang" — dipakai oleh pencarian POS, list produk, dan dashboard low-stock. `stock_movements` **tetap ada** dan tetap menjadi ledger/audit trail (kartu stok historis), tapi tidak lagi dihitung ulang (recompute) pada setiap request baca.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `product_id` | BIGINT UNSIGNED | No | - | FK ke products |
| `store_id` | BIGINT UNSIGNED | No | - | FK ke stores |
| `qty` | INT | No | 0 | Saldo stok saat ini (tidak boleh negatif) |
| `updated_at` | TIMESTAMP | Yes | NULL | Waktu perubahan terakhir |

**Indexes:** `UNIQUE (product_id, store_id)` — index ini sekaligus jadi lookup key utama untuk pencarian POS/dashboard.
**Relationships:** `belongsTo` Product, `belongsTo` Store.
**Contoh Migrasi:**
```php
Schema::create('product_stock', function (Blueprint $table) {
    $table->id();
    $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
    $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
    $table->integer('qty')->default(0);
    $table->timestamp('updated_at')->nullable();

    $table->unique(['product_id', 'store_id']);
});
```

> [!WARNING]
> **Wajib Atomic Update — Cegah Overselling saat Rotasi Transaksi Tinggi**
> Karena banyak kasir bisa checkout produk yang sama secara bersamaan, update `product_stock` **TIDAK BOLEH** memakai pola "baca dulu di PHP, cek, baru simpan" — itu rawan race condition (dua transaksi bersamaan sama-sama lolos cek padahal stok cuma sisa 1). Wajib pakai *atomic conditional update* dalam satu statement SQL, di dalam `DB::transaction()`:
> ```php
> DB::transaction(function () use ($productId, $storeId, $qty, $userId, $referenceType, $referenceId) {
>     $affected = DB::table('product_stock')
>         ->where('product_id', $productId)
>         ->where('store_id', $storeId)
>         ->where('qty', '>=', $qty)      // guard: hanya lolos jika stok cukup
>         ->decrement('qty', $qty);
>
>     if ($affected === 0) {
>         throw new StockInsufficientException($productName, $qty, $currentQty);
>     }
>
>     // Catat juga ke ledger (audit trail), tidak mengganti product_stock sebagai sumber baca
>     StockMovement::create([
>         'store_id' => $storeId,
>         'product_id' => $productId,
>         'movement_type' => 'out',
>         'qty' => $qty,
>         'balance_after' => DB::table('product_stock')
>             ->where('product_id', $productId)->where('store_id', $storeId)
>             ->value('qty'),
>         'reference_type' => $referenceType,
>         'reference_id' => $referenceId,
>     ]);
> });
> ```
> Untuk penambahan stok (Purchase, Stock Adjustment `in`, void transaksi), gunakan `increment('qty', $qty)` dengan pola transaksi yang sama (tanpa guard `>=`, karena menambah selalu aman).
> Setiap operasi yang mengubah `product_stock` **wajib** juga menulis baris baru ke `stock_movements` dalam transaksi yang sama, supaya kartu stok/audit trail tetap konsisten dengan saldo cache.

### 3.4 Pembelian (Purchasing)

#### Tabel `suppliers`
Data pemasok barang.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `name` | VARCHAR(255) | No | - | Nama supplier |
| `phone` | VARCHAR(50) | Yes | NULL | Nomor kontak |
| `email` | VARCHAR(255) | Yes | NULL | Email |
| `address` | TEXT | Yes | NULL | Alamat lengkap |
| `contact_person` | VARCHAR(150) | Yes | NULL | Nama PIC |
| `is_active` | BOOLEAN | No | true | Status |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |

**Relationships:** `hasMany` Purchases.
**Sample Data Row:** `{name: 'PT Indofood', phone: '021-1234567', contact_person: 'Agus'}`
**Contoh Migrasi:**
```php
Schema::create('suppliers', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('phone', 50)->nullable();
    $table->string('email')->nullable();
    $table->text('address')->nullable();
    $table->string('contact_person', 150)->nullable();
    $table->boolean('is_active')->default(true);
    $table->timestamps();
});
```

#### Tabel `purchases`
Transaksi pembelian barang masuk (Inbound).

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `supplier_id` | BIGINT UNSIGNED | Yes | NULL | FK Supplier |
| `user_id` | BIGINT UNSIGNED | No | - | FK User (Pembuat PO) |
| `store_id` | BIGINT UNSIGNED | No | - | FK Store (Toko Penerima) |
| `purchase_number`| VARCHAR(100) | No | - | Nomor Faktur (PUR-YYYYMMDD-XXXX) |
| `total` | DECIMAL(15,0) | No | 0 | Subtotal pembelian |
| `grand_total` | DECIMAL(15,0) | No | 0 | Total Akhir |
| `notes` | TEXT | Yes | NULL | Catatan |
| `status` | ENUM | No | 'draft' | 'draft', 'completed', 'cancelled' |
| `received_at` | TIMESTAMP | Yes | NULL | Waktu barang diterima |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |

**Indexes:** `purchases_number_unique` (purchase_number).
**Sample Data Row:** `{purchase_number: 'PUR-20260722-0001', grand_total: 1500000, status: 'completed'}`
**Contoh Migrasi:**
```php
Schema::create('purchases', function (Blueprint $table) {
    $table->id();
    $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
    $table->string('purchase_number', 100)->unique();
    $table->decimal('total', 15, 0)->default(0);
    $table->decimal('grand_total', 15, 0)->default(0);
    $table->text('notes')->nullable();
    $table->enum('status', ['draft', 'completed', 'cancelled'])->default('draft');
    $table->timestamp('received_at')->nullable();
    $table->timestamps();
});
```

#### Tabel `purchase_items`
Detail barang yang dibeli pada satu transaksi.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `purchase_id` | BIGINT UNSIGNED | No | - | FK Purchase |
| `product_id` | BIGINT UNSIGNED | No | - | FK Product |
| `qty` | INT | No | 0 | Jumlah diterima |
| `buy_price` | DECIMAL(15,0) | No | 0 | Harga beli satuan (HPP terbaru) |
| `subtotal` | DECIMAL(15,0) | No | 0 | qty * buy_price |

**Contoh Migrasi:**
```php
Schema::create('purchase_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
    $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
    $table->integer('qty')->default(0);
    $table->decimal('buy_price', 15, 0)->default(0);
    $table->decimal('subtotal', 15, 0)->default(0);
    $table->timestamps();
});
```

### 3.5 Transaksi & POS


#### Tabel `shifts`
Sesi kerja kasir dan laci kas.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `user_id` | BIGINT UNSIGNED | No | - | Kasir |
| `store_id` | BIGINT UNSIGNED | No | - | Toko tempat shift |
| `opening_balance`| DECIMAL(15,0) | No | 0 | Uang modal kasir awal |
| `closing_balance`| DECIMAL(15,0) | Yes | NULL | Uang laci akhir menurut sistem |
| `actual_balance` | DECIMAL(15,0) | Yes | NULL | Uang laci aktual (dihitung kasir) |
| `started_at` | TIMESTAMP | No | CURRENT | Waktu buka shift |
| `ended_at` | TIMESTAMP | Yes | NULL | Waktu tutup shift |

**Contoh Migrasi:**
```php
Schema::create('shifts', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
    $table->decimal('opening_balance', 15, 0)->default(0);
    $table->decimal('closing_balance', 15, 0)->nullable();
    $table->decimal('actual_balance', 15, 0)->nullable();
    $table->timestamp('started_at')->useCurrent();
    $table->timestamp('ended_at')->nullable();
    $table->timestamps();
});
```

#### Tabel `transactions`
Transaksi penjualan POS.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `shift_id` | BIGINT UNSIGNED | No | - | FK Shift |
| `user_id` | BIGINT UNSIGNED | No | - | FK User Kasir |
| `customer_id` | BIGINT UNSIGNED | Yes | NULL | FK Customer (Bisa non-member) |
| `receipt_number` | VARCHAR(100) | No | - | TRX-YYYYMMDD-XXXX (Unique) |
| `idempotency_key` | VARCHAR(100) | No | - | **[BARU v2.1]** UUID yang di-generate client (Alpine.js) sekali per percobaan checkout. Unique. Mencegah double-charge/double-potong stok akibat double-klik atau retry jaringan. |
| `subtotal` | DECIMAL(15,0) | No | 0 | Total nilai produk |
| `grand_total` | DECIMAL(15,0) | No | 0 | Total yang harus dibayar |
| `payment_method` | VARCHAR(50) | No | 'cash' | Metode pembayaran |
| `status` | ENUM | No | 'completed' | 'completed', 'voided' |

**Indexes:** `transactions_receipt_unique` (receipt_number), `transactions_idempotency_key_unique` (idempotency_key), Composite `(shift_id, status)`.
**Contoh Migrasi:**
```php
Schema::create('transactions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
    $table->string('receipt_number', 100)->unique();
    $table->string('idempotency_key', 100)->unique();
    $table->decimal('subtotal', 15, 0)->default(0);
    $table->decimal('grand_total', 15, 0)->default(0);
    $table->string('payment_method', 50)->default('cash');
    $table->enum('status', ['completed', 'voided'])->default('completed');
    $table->timestamps();
    $table->softDeletes();
});
```

#### Tabel `transaction_items`
Item yang dibeli dalam satu struk.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `transaction_id` | BIGINT UNSIGNED | No | - | FK Transaksi |
| `product_id` | BIGINT UNSIGNED | No | - | FK Produk |
| `qty` | INT | No | 1 | Jumlah terjual |
| `buy_price_snapshot`| DECIMAL(15,0)| No | - | HPP saat terjual (untuk laba/rugi) |
| `sell_price_snapshot`| DECIMAL(15,0)| No | - | Harga jual saat terjual |
| `subtotal` | DECIMAL(15,0) | No | - | qty * sell_price_snapshot |

#### Tabel `held_transactions`
Menyimpan transaksi yang "di-hold" (disimpan sementara) oleh kasir.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `user_id` | BIGINT UNSIGNED | No | - | Kasir |
| `shift_id` | BIGINT UNSIGNED | No | - | Sesi shift |
| `store_id` | BIGINT UNSIGNED | No | - | Toko |
| `customer_name` | VARCHAR(255) | Yes | NULL | Nama/Meja customer |
| `items_json` | JSON | No | - | Keranjang pesanan JSON |
| `subtotal` | DECIMAL(15,0) | No | 0 | - |
| `note` | TEXT | Yes | NULL | Catatan |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |

**Sample Data Row:** `{customer_name: 'Antrian 5', subtotal: 100000, items_json: '[{"id":1, "qty":2}]'}`
**Contoh Migrasi:**
```php
Schema::create('held_transactions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->foreignId('shift_id')->constrained('shifts')->cascadeOnDelete();
    $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
    $table->string('customer_name')->nullable();
    $table->json('items_json');
    $table->decimal('subtotal', 15, 0)->default(0);
    $table->text('note')->nullable();
    $table->timestamps();
});
```

### 3.6 Inventory & Log

#### Tabel `stock_adjustments`
Menyimpan data penyesuaian stok manual (rusak, hilang, expired).

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `store_id` | BIGINT UNSIGNED | No | - | Toko |
| `product_id` | BIGINT UNSIGNED | No | - | Produk |
| `user_id` | BIGINT UNSIGNED | No | - | Admin yang menyesuaikan |
| `type` | ENUM | No | - | 'in', 'out' |
| `qty` | INT | No | 0 | Jumlah penyesuaian |
| `reason` | VARCHAR(255) | No | - | Alasan (Rusak, Expired, dll) |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |

**Contoh Migrasi:**
```php
Schema::create('stock_adjustments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
    $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->enum('type', ['in', 'out']);
    $table->integer('qty');
    $table->string('reason');
    $table->timestamps();
});
```

#### Tabel `stock_opnames`
Menyimpan sesi penghitungan fisik stok.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `store_id` | BIGINT UNSIGNED | No | - | Toko |
| `user_id` | BIGINT UNSIGNED | No | - | Admin pelaksana |
| `opname_number`| VARCHAR(100) | No | - | Nomor dokumen opname |
| `status` | ENUM | No | 'draft' | 'draft', 'completed' |
| `notes` | TEXT | Yes | NULL | Catatan |
| `created_at` | TIMESTAMP | Yes | NULL | - |
| `updated_at` | TIMESTAMP | Yes | NULL | - |

**Contoh Migrasi:**
```php
Schema::create('stock_opnames', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->string('opname_number', 100)->unique();
    $table->enum('status', ['draft', 'completed'])->default('draft');
    $table->text('notes')->nullable();
    $table->timestamps();
});
```

#### Tabel `stock_opname_items`
Detail produk yang di-opname.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `opname_id` | BIGINT UNSIGNED | No | - | FK Stock Opname |
| `product_id` | BIGINT UNSIGNED | No | - | FK Produk |
| `system_qty` | INT | No | 0 | Stok di sistem saat opname |
| `physical_qty` | INT | No | 0 | Stok hasil hitung fisik |
| `difference` | INT | No | 0 | physical_qty - system_qty |

**Contoh Migrasi:**
```php
Schema::create('stock_opname_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('opname_id')->constrained('stock_opnames')->cascadeOnDelete();
    $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
    $table->integer('system_qty')->default(0);
    $table->integer('physical_qty')->default(0);
    $table->integer('difference')->default(0);
    $table->timestamps();
});
```

#### Tabel `stock_movements`
Buku besar persediaan (Kartu Stok) menggunakan *Polymorphic Relationship*.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `store_id` | BIGINT UNSIGNED | No | - | Toko pergerakan stok |
| `product_id` | BIGINT UNSIGNED | No | - | Produk |
| `movement_type` | ENUM | No | - | 'in', 'out' |
| `qty` | INT | No | 0 | Jumlah berubah |
| `balance_after` | INT | No | 0 | Sisa saldo stok (Running Balance) |
| `reference_type` | VARCHAR(255) | No | - | Polimorfik (Transaction, Purchase, StockAdjustment, StockOpname) |
| `reference_id` | BIGINT UNSIGNED | No | - | ID referensi polimorfik |
| `created_at` | TIMESTAMP | Yes | NULL | - |

**Indexes:** Composite `(product_id, store_id, created_at)`.
**Contoh Migrasi:**
```php
Schema::create('stock_movements', function (Blueprint $table) {
    $table->id();
    $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
    $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
    $table->enum('movement_type', ['in', 'out']);
    $table->integer('qty');
    $table->integer('balance_after');
    $table->morphs('reference');
    $table->timestamps();
    
    $table->index(['product_id', 'store_id', 'created_at']);
});
```

#### Tabel `activity_logs`
Catatan jejak audit aktivitas pengguna.

| Column | Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Auto Increment | Primary key |
| `user_id` | BIGINT UNSIGNED | Yes | NULL | Aktor |
| `action` | VARCHAR(100) | No | - | create, update, delete |
| `description` | TEXT | No | - | Penjelasan |
| `model_type` | VARCHAR(100) | Yes | NULL | Polimorfik entitas |
| `model_id` | BIGINT | Yes | NULL | Polimorfik ID |
| `old_values` | JSON | Yes | NULL | Data sebelum |
| `new_values` | JSON | Yes | NULL | Data sesudah |
| `ip_address` | VARCHAR(45) | Yes | NULL | IP Aktor |
| `user_agent` | TEXT | Yes | NULL | Browser Aktor |
| `created_at` | TIMESTAMP | Yes | NULL | - |

**Indexes:** `user_id`, Composite `(model_type, model_id)`, `action`, `created_at`.
**Contoh Migrasi:**
```php
Schema::create('activity_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('action', 100);
    $table->text('description');
    $table->string('model_type', 100)->nullable();
    $table->bigInteger('model_id')->nullable();
    $table->json('old_values')->nullable();
    $table->json('new_values')->nullable();
    $table->string('ip_address', 45)->nullable();
    $table->text('user_agent')->nullable();
    $table->timestamp('created_at')->nullable();
    
    $table->index(['model_type', 'model_id']);
    $table->index('action');
});
```

---

## 4. Urutan Migrasi (Migration Order)

Pastikan timestamp migrasi berurutan seperti ini agar foreign key constraint tidak error:

1. `create_stores_table`
2. `create_users_table` (update dari default Laravel)
3. `create_roles_permissions_tables` (Spatie)
4. `create_settings_table`
5. `create_customers_table`
6. `create_categories_table`
7. `create_units_table`
8. `create_products_table`
9. `create_product_stock_table` **(BARU v2.1 — harus setelah products & stores, sebelum stock_movements)**
10. `create_unit_conversions_table`
11. `create_suppliers_table`
12. `create_purchases_table`
13. `create_purchase_items_table`
14. `create_shifts_table`
15. `create_transactions_table`
16. `create_transaction_items_table`
17. `create_held_transactions_table`
18. `create_stock_adjustments_table`
19. `create_stock_opnames_table`
20. `create_stock_opname_items_table`
21. `create_stock_movements_table`
22. `create_activity_logs_table`

---

## 5. Strategi Seeder

Urutan eksekusi seeder (`php artisan db:seed`) harus menyesuaikan dependensi data:
1. **StoreSeeder:** Buat toko utama.
2. **RolesAndPermissionsSeeder:** Inisialisasi Role Spatie.
3. **UserSeeder:** Buat akun Owner, Admin, dan Kasir (terhubung ke Store).
4. **SettingSeeder:** Pengaturan dasar sistem (nama toko, info struk).
5. **CustomerSeeder:** Buat pelanggan default/umum.
6. **CategoryAndUnitSeeder:** Data satuan (Pcs, Kg, Dus) dan Kategori.
7. **ProductSeeder:** Master produk. **Setiap produk yang dibuat wajib langsung membuat baris `product_stock` awal (qty default sesuai kebutuhan testing, minimal 1 baris per kombinasi product_id + store_id)** — jangan biarkan produk tanpa baris `product_stock`, karena query pencarian/dashboard mengasumsikan baris ini selalu ada.
8. **SupplierSeeder:** Data pemasok.
9. **TransactionSeeder:** Data transaksi dummy untuk pengujian POS dan Laporan.
10. **LargeCatalogSeeder (khusus load testing):** Seeder terpisah untuk generate 2000+ produk dummy beserta `product_stock`-nya, dipakai di skenario load test (lihat `TESTING.md`). Gunakan `insert()` batch (chunk 500 baris) alih-alih `Model::create()` satu-satu agar seeding sendiri tidak lambat.
