# Dokumentasi Strategi Pengujian (Testing Strategy)

**Versi**: 1.1  
**Terakhir Diperbarui**: 2026-07-27  
**Status**: Aktif  

> [!IMPORTANT]
> **Changelog v1.1:** Ditambahkan skenario Load Testing (katalog 2000+ produk) dan Concurrency Testing (race condition stok) di §10 dan §11, menyusul revisi arsitektur stok (`product_stock`) di `DATA_MODEL.md`.

## 1. Filosofi Pengujian (Testing Philosophy)
Proyek ARKIN menggunakan konsep **Test Pyramid**:
- **Unit Tests (Banyak)**: Menguji logika bisnis secara mandiri (Services, Helpers, Kalkulasi). Fokus pada kecepatan dan isolasi.
- **Feature Tests (Sedang)**: Menguji integrasi antar komponen (Controllers, Database, HTTP Response, API).
- **End-to-End/E2E Tests (Sedikit)**: Menguji alur sistem secara keseluruhan melalui browser atau simulasi interaksi pengguna yang kompleks.

## 2. Persiapan Lingkungan Pengujian (Test Environment Setup)

### Konfigurasi `phpunit.xml` (SQLite In-Memory)
Gunakan SQLite in-memory untuk mempercepat eksekusi pengujian. Pastikan baris berikut aktif:
```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

### Konfigurasi `.env.testing`
```env
APP_ENV=testing
APP_KEY=base64:xxx...
BCRYPT_ROUNDS=4
CACHE_DRIVER=array
DB_CONNECTION=sqlite
DB_DATABASE=:memory:
MAIL_MAILER=array
QUEUE_CONNECTION=sync
SESSION_DRIVER=array
TELESCOPE_ENABLED=false
```

### Trait `RefreshDatabase`
Gunakan trait `Illuminate\Foundation\Testing\RefreshDatabase` di setiap class pengujian yang membutuhkan interaksi database.

## 3. Unit Tests

| Test Class | Method | Deskripsi | Assert |
|------------|--------|-----------|--------|
| **TransactionServiceTest** | `test_calculate_subtotal()` | Menguji kalkulasi subtotal dari daftar item | `assertEquals` |
| | `test_calculate_change_amount()` | Menguji uang kembalian | `assertEquals` |
| **StockServiceTest** | `test_calculate_hpp_average()` | Menguji perhitungan HPP rata-rata | `assertEquals` |
| | `test_reduce_stock()` | Menguji pengurangan stok setelah transaksi | `assertDatabaseHas` |
| | `test_cannot_reduce_below_zero()` | Memastikan stok tidak bisa negatif | `expectException` |
| | `test_stock_movement_creates_log()` | Menguji pencatatan log pergerakan stok | `assertDatabaseHas` |
| **ProductServiceTest** | `test_calculate_margin()` | Menguji perhitungan margin keuntungan | `assertEquals` |
| | `test_unit_conversion()` | Menguji konversi satuan (misal Dus -> Pcs) | `assertEquals` |

### Contoh Kode (5 Key Unit Tests)

```php
<?php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\TransactionService;
use App\Services\StockService;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CoreServicesTest extends TestCase
{
    use RefreshDatabase;

    // 1. TransactionService: Calculate Subtotal
    public function test_calculate_subtotal()
    {
        $service = new TransactionService();
        $items = [
            ['price' => 10000, 'qty' => 2], // 20000
            ['price' => 15000, 'qty' => 1], // 15000
        ];
        
        $subtotal = $service->calculateSubtotal($items);
        $this->assertEquals(35000, $subtotal);
    }

    // 2. TransactionService: Calculate Change Amount
    public function test_calculate_change_amount()
    {
        $service = new TransactionService();
        $grandTotal = 45000;
        $paid = 50000;
        
        $change = $service->calculateChange($grandTotal, $paid);
        $this->assertEquals(5000, $change);
    }

    // 3. StockService: Cannot reduce below zero
    public function test_cannot_reduce_below_zero()
    {
        $product = Product::factory()->create(['stock' => 5]);
        $service = new StockService();
        
        $this->expectException(InsufficientStockException::class);
        $service->reduceStock($product, 10);
    }

    // 4. StockService: Movement creates log
    public function test_stock_movement_creates_log()
    {
        $product = Product::factory()->create(['stock' => 10]);
        $service = new StockService();
        
        $service->addStock($product, 5, 'Restock');
        
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'qty' => 5,
            'type' => 'IN',
            'description' => 'Restock'
        ]);
        $this->assertEquals(15, $product->fresh()->stock);
    }
}
```

## 4. Feature Tests

| Test Class | Method | Deskripsi | HTTP Method | Expected Status |
|------------|--------|-----------|-------------|-----------------|
| **AuthTest** | `test_login_success` | Login dengan kredensial valid | POST | 200/302 |
| | `test_login_fail` | Login dengan kredensial salah | POST | 422/302 |
| | `test_login_rate_limited` | Percobaan login berkali-kali gagal | POST | 429 |
| | `test_unauthorized_access` | Akses rute tertutup tanpa login | GET | 401/302 |
| **TransactionTest** | `test_create_transaction_success` | Membuat transaksi baru dengan data valid | POST | 201/302 |
| | `test_create_with_insufficient_stock`| Transaksi gagal karena stok habis | POST | 409 |
| | `test_void_transaction_restores_stock`| Membatalkan transaksi (void) dan stok kembali | POST/DELETE| 200/302 |
| | `test_hold_and_recall_transaction`| Menahan (hold) dan memanggil kembali transaksi | POST/GET | 200/302 |
| **ProductTest** | `test_crud_product` | Tes lengkap Create, Read, Update, Delete | Multiple | 200/201/204 |
| | `test_search_product` | Pencarian produk via API/Ajax | GET | 200 |
| | `test_low_stock_filter` | Menampilkan produk yang stoknya menipis | GET | 200 |
| **ShiftTest** | `test_open_shift` | Membuka shift kasir | POST | 200/302 |
| | `test_close_shift_with_summary` | Menutup shift dengan rangkuman saldo | POST | 200/302 |
| | `test_cannot_open_second_shift` | Memastikan 1 kasir hanya punya 1 shift aktif | POST | 409 |
| **ReportTest** | `test_sales_grouped_by_day` | Laporan penjualan dikelompokkan per hari | GET | 200 |
| | `test_profit_calculation` | Perhitungan total profit akurat | GET | 200 |
| **RBACTest** | `test_kasir_cannot_delete_product` | Peran 'Kasir' dilarang menghapus produk | DELETE | 403 |
| | `test_admin_can_manage_products` | Peran 'Admin' dapat mengelola produk | POST/PUT | 200/302 |
| | `test_owner_can_manage_users` | Peran 'Owner' dapat mengelola pengguna | POST | 200/302 |

### Contoh Kode (5 Key Feature Tests)

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FeatureTransactionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Setup user as Cashier
        $this->user = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($this->user);
    }

    // 1. Transaction: Create with valid data
    public function test_create_transaction_success()
    {
        $product = Product::factory()->create(['stock' => 10, 'price' => 10000]);
        
        $response = $this->post('/transactions', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 2, 'price' => 10000]
            ],
            'payment_method' => 'cash',
            'amount_paid' => 20000
        ]);
        
        $response->assertStatus(201); // or 302 if redirect
        $this->assertDatabaseHas('transactions', ['total_amount' => 20000]);
        $this->assertEquals(8, $product->fresh()->stock);
    }

    // 2. Transaction: Create with insufficient stock
    public function test_create_with_insufficient_stock()
    {
        $product = Product::factory()->create(['stock' => 1, 'price' => 10000]);
        
        $response = $this->post('/transactions', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 5, 'price' => 10000]
            ],
            'payment_method' => 'cash',
            'amount_paid' => 50000
        ], ['Accept' => 'application/json']);
        
        $response->assertStatus(409); // Conflict / Validation error
    }

    // 3. RBAC: Kasir cannot delete product
    public function test_kasir_cannot_delete_product()
    {
        $product = Product::factory()->create();
        
        $response = $this->delete("/products/{$product->id}");
        
        $response->assertStatus(403);
    }

    // 4. Shift: Cannot open second shift
    public function test_cannot_open_second_shift()
    {
        // Open first shift
        $this->post('/shifts/open', ['starting_cash' => 100000]);
        
        // Try opening second shift
        $response = $this->post('/shifts/open', ['starting_cash' => 50000]);
        
        $response->assertStatus(409); // Or redirect with error
    }

    // 5. Auth: Login Rate Limited
    public function test_login_rate_limited()
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'wrong@email.com',
                'password' => 'wrongpass'
            ]);
        }
        
        $response = $this->post('/login', [
            'email' => 'wrong@email.com',
            'password' => 'wrongpass'
        ]);
        
        $response->assertStatus(429);
    }
}
```

## 5. Frontend Testing (Optional)

### Manual Visual Regression Checklist
- [ ] Tampilan halaman POS di layar 1024x768 (Tablet/Desktop kecil)
- [ ] Modal pembayaran (Z-index, responsivitas)
- [ ] Sidebar navigasi bisa ditekuk/dilebarkan
- [ ] Status *Offline/Online* indikator berfungsi
- [ ] Format cetak struk pas dengan kertas 58mm/80mm

### E2E dengan Cypress/Playwright
Flow utama yang wajib diotomasi jika menggunakan Cypress/Playwright:
**Login → Buka Shift → Input Barcode (Transaksi) → Bayar Cash → Print Struk / Tutup Modal.**

## 6. Test Data (Factories)

### `ProductFactory.php`
```php
public function definition(): array
{
    return [
        'barcode' => $this->faker->unique()->ean13(),
        'name' => $this->faker->words(3, true),
        'stock' => $this->faker->numberBetween(10, 100),
        'price' => $this->faker->randomElement([5000, 10000, 15000, 50000]),
        'capital_price' => function (array $attributes) {
            return $attributes['price'] * 0.7; // HPP 70% dari harga jual
        },
    ];
}
```

### `TransactionFactory.php`
```php
public function definition(): array
{
    return [
        'invoice_number' => 'INV-' . time() . '-' . $this->faker->unique()->numberBetween(100, 999),
        'user_id' => User::factory(),
        'subtotal' => 50000,
        'grand_total' => 50000,
        'payment_method' => 'cash',
        'status' => 'completed',
    ];
}
```

## 7. Target Cakupan (Coverage Targets)
Target *Code Coverage* menggunakan XDebug atau PCOV:
- **Services (Logika Bisnis)**: ≥ 90%
- **Controllers**: ≥ 70%
- **Overall System**: ≥ 60%

Untuk melihat laporan:
```bash
php artisan test --coverage-html build/coverage
```

## 8. Integrasi CI/CD
Semua test dijalankan dalam pipeline sebelum di-*merge* ke branch `main`.
Contoh *GitHub Actions Job*:
```yaml
test:
  runs-on: ubuntu-latest
  steps:
    - uses: actions/checkout@v3
    - name: Setup PHP
      uses: shivammathur/setup-php@v2
      with:
        php-version: '8.3'
        coverage: pcov
    - name: Install Dependencies
      run: composer install -q --no-ansi --no-interaction --no-scripts --no-progress --prefer-dist
    - name: Run Tests
      run: php artisan test --coverage
```

## 9. Checklist Pengujian Sebelum Merge
- [ ] Jalankan `php artisan test` di lokal dan pastikan 100% *PASSED*.
- [ ] Periksa kembali penamaan *Test Method* agar jelas dan mendeskripsikan *behavior*.
- [ ] Pastikan tidak ada data pengujian yang "bocor" (hardcoded tanggal yang bergantung pada waktu saat ini, gunakan `Carbon::setTestNow()`).
- [ ] Jalankan uji manual singkat untuk *Critical Path* (Buka Shift -> Transaksi -> Print).

## 10. Load Testing — Katalog 2000+ Produk

Wajib dijalankan sebelum rilis ke klien dengan katalog besar (lihat `PRD_PERFORMANCE_OPTIMIZATION.md` §11 untuk checklist terkait).

- **Persiapan Data:** Gunakan `LargeCatalogSeeder` (lihat `DATA_MODEL.md` §5) untuk generate 2000+ produk + baris `product_stock` terkait, via bulk `insert()` chunk 500 baris.
- **Skenario k6 (contoh `load-test-search.js`):**
  ```javascript
  import http from 'k6/http';
  import { check, sleep } from 'k6';

  export const options = {
      vus: 20,          // simulasi 20 kasir aktif bersamaan
      duration: '2m',
  };

  export default function () {
      const res = http.get('https://staging.arkin.example/api/v1/products/search?q=indomie', {
          headers: { Authorization: `Bearer ${__ENV.TOKEN}` },
      });
      check(res, {
          'status 200': (r) => r.status === 200,
          'response < 300ms': (r) => r.timings.duration < 300,
      });
      sleep(0.3);
  }
  ```
- **Kriteria Lolos:** P95 response time sesuai target di `PRD_PERFORMANCE_OPTIMIZATION.md` §1 (pencarian < 300ms, dashboard < 500ms), tidak ada request error 5xx selama durasi test.
- **Import Massal:** Jalankan import 2000 baris via UI/Job, ukur waktu proses per chunk, pastikan tidak ada HTTP timeout dan queue worker tidak macet (`supervisorctl status` tetap RUNNING selama proses).

## 11. Concurrency Testing — Race Condition Stok

Karena pengurangan stok sekarang wajib atomic (lihat `DATA_MODEL.md` & `CLAUDE.md` §3 "Atomic Stock Update"), tambahkan test khusus untuk memverifikasi tidak ada oversell saat checkout bersamaan.

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class StockConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_concurrent_checkout_cannot_oversell_last_stock()
    {
        $product = Product::factory()->create();
        DB::table('product_stock')->insert([
            'product_id' => $product->id,
            'store_id' => 1,
            'qty' => 1, // stok tersisa 1
        ]);

        // Simulasikan 2 request checkout "bersamaan" mengurangi qty yang sama
        $results = [];
        for ($i = 0; $i < 2; $i++) {
            $affected = DB::table('product_stock')
                ->where('product_id', $product->id)
                ->where('store_id', 1)
                ->where('qty', '>=', 1)
                ->decrement('qty', 1);
            $results[] = $affected;
        }

        // Hanya SATU dari dua percobaan yang boleh berhasil (affected = 1)
        $this->assertEquals(1, array_sum($results));

        // Stok akhir tidak boleh negatif
        $finalQty = DB::table('product_stock')
            ->where('product_id', $product->id)->where('store_id', 1)->value('qty');
        $this->assertGreaterThanOrEqual(0, $finalQty);
    }
}
```

> [!NOTE]
> Test PHPUnit di atas memverifikasi *logika guard*-nya benar (query kedua akan return `affected = 0` begitu qty sudah 0), tapi tidak mensimulasikan concurrency proses OS yang sesungguhnya. Untuk verifikasi race condition yang lebih realistis (dua koneksi DB benar-benar paralel), tambahkan skenario k6/Artillery yang menembak endpoint checkout dengan 2+ virtual user pada produk stok=1 secara bersamaan, lalu pastikan hanya 1 transaksi yang sukses dan stok final tidak negatif.

### Test Tambahan: Idempotency Checkout (Cegah Double-Klik / Retry Jaringan)

```php
public function test_duplicate_idempotency_key_does_not_double_deduct_stock()
{
    $product = Product::factory()->create();
    DB::table('product_stock')->insert([
        'product_id' => $product->id, 'store_id' => 1, 'qty' => 10,
    ]);

    $payload = [
        'idempotency_key' => 'test-key-abc-123',
        'items' => [['product_id' => $product->id, 'qty' => 2, 'sell_price' => 1000]],
        'payment_method' => 'cash',
        'paid_amount' => 2000,
    ];

    // Kirim request checkout yang SAMA dua kali (simulasi double-klik/retry)
    $first = $this->postJson('/api/v1/transactions', $payload);
    $second = $this->postJson('/api/v1/transactions', $payload);

    $first->assertStatus(201);
    $second->assertStatus(201);
    // Kedua response harus mengarah ke transaksi yang SAMA, bukan 2 transaksi berbeda
    $this->assertEquals($first->json('data.id'), $second->json('data.id'));

    // Stok cuma boleh terpotong SEKALI (10 - 2 = 8), bukan dua kali (10 - 4 = 6)
    $this->assertEquals(8, DB::table('product_stock')
        ->where('product_id', $product->id)->where('store_id', 1)->value('qty'));
}
```
