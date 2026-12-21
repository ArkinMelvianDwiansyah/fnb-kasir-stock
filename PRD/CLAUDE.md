# CLAUDE.md - AI Coding Assistant Instructions

**Version:** 1.1
**Last Updated Date:** 2026-07-27
**Status:** Active

> [!IMPORTANT]
> **Changelog v1.1:** Ditambahkan section Git Workflow (§12), aturan Atomic Stock Update (§3) — termasuk idempotency check, urutan produk anti-deadlock, dan retry attempts — catatan instalasi `taste-skill` untuk pekerjaan frontend (§13), dan update aturan CSS mengikuti keputusan Tailwind v4 di `PRD_CODE_LEAN.md`.

## 1. Project Context
Sistem POS (Point of Sale) + Inventory ditargetkan untuk UKM/Retail di Indonesia.
**Tech Stack:**
- **Backend:** Laravel 11 (PHP 8.3)
- **Frontend:** Alpine.js 3.x + Blade Templates + Vanilla CSS (Monolith architecture, NOT SPA)
- **Database:** MySQL 8
- **Cache/Session/Queue:** Redis

## 2. Coding Style Rules
- **Standard:** Patuhi standar PSR-12 untuk semua file PHP.
- **Strict Typing:** Wajib mendeklarasikan `declare(strict_types=1);` di baris pertama setelah `<?php` pada semua file PHP.
- **Naming:** Gunakan bahasa Inggris untuk nama variabel, fungsi, class, dan database. Komentar penjelasan (inline/docblocks) diperbolehkan menggunakan Bahasa Indonesia.
- **Single Responsibility:** Maksimal 1 class per file.
- **Method Size:** Usahakan maksimal 30 baris per method (idealnya). Refactor jika lebih panjang.

## 3. Backend Rules

- **Form Request:** SELALU gunakan Form Request untuk validasi input. Jangan validasi di dalam controller.
  ```php
  <?php
  
  declare(strict_types=1);
  
  namespace App\Http\Requests;
  
  use Illuminate\Foundation\Http\FormRequest;
  
  class StoreProductRequest extends FormRequest
  {
      public function authorize(): bool
      {
          return true;
      }
  
      public function rules(): array
      {
          return [
              'name' => ['required', 'string', 'max:255'],
              'price' => ['required', 'numeric', 'min:0'],
              'stock' => ['required', 'integer', 'min:0'],
          ];
      }
  }
  ```

- **DB Transaction:** SELALU gunakan Database Transaction untuk operasi multi-tabel (misal: insert transaksi dan kurangi stok).
  ```php
  use Illuminate\Support\Facades\DB;
  
  DB::transaction(function () use ($validatedData) {
      $transaction = Transaction::create($validatedData);
      $transaction->details()->createMany($validatedData['items']);
  });
  ```

- **Eager Loading:** SELALU gunakan eager loading, JANGAN biarkan N+1 query problem terjadi.
  ```php
  // GOOD
  $products = Product::with('category')->get();
  
  // BAD
  $products = Product::all(); // N+1 when accessing $product->category
  ```

- **Service Layer Pattern:** Pisahkan business logic ke dalam Service layer. (Controller → Service → Model).
- **API Resource:** Gunakan API Resource untuk response JSON jika membuat endpoint API.
  ```php
  use Illuminate\Http\Resources\Json\JsonResource;
  
  class ProductResource extends JsonResource
  {
      public function toArray($request): array
      {
          return [
              'id' => $this->id,
              'name' => $this->name,
              'price' => (float) $this->price,
          ];
      }
  }
  ```

- **Enum:** Gunakan Enum PHP 8.1+ untuk status atau tipe.
  ```php
  <?php
  
  declare(strict_types=1);
  
  namespace App\Enums;
  
  enum TransactionStatus: string
  {
      case PENDING = 'pending';
      case PAID = 'paid';
      case CANCELLED = 'cancelled';
  }
  ```
- **Repository Pattern:** Opsional, gunakan jika logika query sangat kompleks dan dapat digunakan ulang.

- **Atomic Stock Update (WAJIB):** Setiap operasi yang mengubah saldo `product_stock` (checkout, void, purchase, adjustment, opname) **DILARANG** memakai pola "baca stok dulu di PHP → cek di if-else → baru update" — ini rawan race condition saat dua kasir checkout produk yang sama secara bersamaan (oversell). WAJIB pakai atomic conditional update dalam satu statement SQL, di dalam `DB::transaction()`, dan tetap tulis baris audit ke `stock_movements` dalam transaksi yang sama.

  **3 aturan tambahan yang wajib diikuti bersamaan (bukan opsional):**

  1. **Idempotency check dulu, sebelum apapun.** Checkout WAJIB menerima `idempotency_key` (UUID) dari client. Cek dulu apakah key ini sudah pernah diproses — kalau sudah, langsung kembalikan hasil transaksi yang lama, JANGAN proses ulang. Ini mencegah double-potong stok akibat kasir double-klik atau retry jaringan.
  2. **Urutkan produk sebelum diproses**, untuk mencegah deadlock saat 2 transaksi bersamaan sama-sama mengunci beberapa produk yang overlap dengan urutan berbeda.
  3. **Pakai retry attempts** pada `DB::transaction()` untuk auto-retry kalau MySQL tetap mendeteksi deadlock (`ER_LOCK_DEADLOCK`), alih-alih transaksi langsung gagal ke user.

  ```php
  public function checkout(array $items, string $idempotencyKey, int $shiftId): Transaction
  {
      // 1. Idempotency check di LUAR transaction utama, sebelum apapun diproses
      if ($existing = Transaction::where('idempotency_key', $idempotencyKey)->first()) {
          return $existing; // sudah pernah diproses, jangan ulangi
      }

      // 2. Urutkan item by product_id — mencegah deadlock antar transaksi bersamaan
      $sortedItems = collect($items)->sortBy('product_id');

      // 3. Retry attempts (3x) kalau kena deadlock
      return DB::transaction(function () use ($sortedItems, $idempotencyKey, $shiftId) {
          $transaction = Transaction::create([
              'idempotency_key' => $idempotencyKey,
              'shift_id' => $shiftId,
              // ...field lain
          ]);

          foreach ($sortedItems as $item) {
              $affected = DB::table('product_stock')
                  ->where('product_id', $item['product_id'])
                  ->where('store_id', $item['store_id'])
                  ->where('qty', '>=', $item['qty'])
                  ->decrement('qty', $item['qty']);

              if ($affected === 0) {
                  throw new StockInsufficientException(/* ... */);
              }

              StockMovement::create([/* ...catat ke ledger, reference ke $transaction... */]);
          }

          return $transaction;
      }, 3); // <- retry attempts, parameter kedua DB::transaction()
  }
  ```
  Lihat `DATA_MODEL.md` (tabel `product_stock`, kolom `idempotency_key` di `transactions`) untuk detail schema dan alasan lengkapnya.

## 4. Frontend Rules

- **Alpine.js:** Gunakan Alpine.js untuk interaktivitas komponen. JANGAN menggunakan Vue atau React.
- **CSS:** Gunakan **Tailwind CSS v4** via `@tailwindcss/vite` (JIT engine). JANGAN concat string class secara dinamis (contoh dilarang: `class="text-{{ $color }}-500"`) karena membuat JIT gagal purge — tulis class lengkap secara eksplisit atau pakai conditional ternary. Rujuk design token warna/spacing/radius di `PRD_VERIFIKASI_VISUAL.md` §2 saat konfigurasi `tailwind.config`.
- **Defer JS:** Semua file eksternal JavaScript harus dimuat menggunakan atribut `defer`.
- **Lazy Loading:** Gambar wajib menerapkan lazy loading dan memiliki atribut `width` dan `height` untuk mencegah Cumulative Layout Shift (CLS).
  ```html
  <img src="/path/to/image.jpg" loading="lazy" width="400" height="300" alt="Deskripsi gambar">
  ```
- **Debounce:** Gunakan `x-on:input.debounce.300ms` untuk input pencarian guna menghindari spam request.
- **Component Splitting:** Pecah state Alpine (`x-data`) menjadi komponen atau file eksternal jika terlalu kompleks.
  
  *Contoh Blade + Alpine Component:*
  ```html
  <div x-data="productSearch()" class="search-container">
      <input type="text" 
             x-model="query" 
             x-on:input.debounce.300ms="fetchResults"
             placeholder="Cari produk...">
      
      <ul x-show="results.length > 0">
          <template x-for="item in results" :key="item.id">
              <li x-text="item.name"></li>
          </template>
      </ul>
  </div>
  
  <script>
  document.addEventListener('alpine:init', () => {
      Alpine.data('productSearch', () => ({
          query: '',
          results: [],
          async fetchResults() {
              if (this.query.length < 3) {
                  this.results = [];
                  return;
              }
              const response = await fetch(`/api/search?q=${this.query}`);
              this.results = await response.json();
          }
      }))
  })
  </script>
  ```

## 5. Database Rules

- **Migration Down:** Method `down()` di migration wajib ada dan ditulis dengan benar untuk membalikkan operasi `up()`.
- **Seeder:** Wajib membuat seeder untuk data dummy menggunakan Factory pattern guna memudahkan pengujian.
- **Indexing:** Tambahkan Index pada kolom yang sering digunakan untuk kondisi `WHERE`, `JOIN`, atau `ORDER BY`.
- **Soft Delete:** Gunakan trait `SoftDeletes` untuk data-data penting (seperti transaksi, produk, user).
- **Select Specific Columns:** JANGAN pernah menggunakan `SELECT *` terutama saat join. Selalu pilih kolom yang spesifik.
  
  *Contoh Migration dengan Index:*
  ```php
  use Illuminate\Database\Migrations\Migration;
  use Illuminate\Database\Schema\Blueprint;
  use Illuminate\Support\Facades\Schema;
  
  return new class extends Migration {
      public function up(): void
      {
          Schema::create('products', function (Blueprint $table) {
              $table->id();
              $table->string('sku')->unique();
              $table->string('name');
              $table->decimal('price', 15, 2);
              $table->foreignId('category_id')->constrained()->cascadeOnDelete();
              $table->timestamps();
              $table->softDeletes();
  
              $table->index('name'); // Index for search
          });
      }
  
      public function down(): void
      {
          Schema::dropIfExists('products');
      }
  };
  ```

## 6. Performance Rules

- **Query Caching:** Lakukan cache query berat (seperti laporan atau dashboard) minimal 5 menit.
  ```php
  use Illuminate\Support\Facades\Cache;
  
  $monthlyReport = Cache::remember('report_monthly_' . $month, 300, function () use ($month) {
      return ReportService::calculateMonthly($month);
  });
  ```
- **Pagination:** Batasi pagination maksimal 50 baris per halaman.
- **Response Compression:** Pastikan web server dikonfigurasi untuk memampatkan response (gzip/brotli).
- **Asset Split:** Pisahkan CSS kritis untuk dimuat inline (critical CSS), dan muat CSS non-kritis secara asynchronous.

## 7. Security Rules

- **Never Trust Input:** Selalu validasi dan sanitasi input pengguna sebelum diproses.
- **Blade Escaping:** Gunakan sintaks `{{ $var }}` di Blade untuk XSS protection. JANGAN gunakan `{!! $var !!}` kecuali sangat diperlukan dan data sudah disanitasi.
- **Rate Limiting:** Terapkan rate limit pada login endpoint (maksimal 5x per menit).
- **CSRF:** CSRF token wajib ada (`@csrf`) di semua form dengan method POST/PUT/DELETE.
- **Mass Assignment:** Tentukan `$fillable` di dalam Model. JANGAN gunakan `$guarded = []`.
  
  *Contoh Middleware (Rate Limiter di Route):*
  ```php
  use Illuminate\Support\Facades\Route;
  
  Route::post('/login', [AuthController::class, 'login'])
      ->middleware(['guest', 'throttle:5,1']); // 5 requests per 1 minute
  ```

## 8. Testing Rules

- **Minimal Coverage:** Wajib memiliki Unit Test untuk logika kompleks seperti kalkulasi harga/diskon, dan Feature Test untuk alur transaksi utama.
- **Database Testing:** Gunakan SQLite in-memory untuk testing.
- **Mocking:** Gunakan Factory dan Seeder untuk mem-bootstrap data test.
  
  *Contoh Test Case:*
  ```php
  <?php
  
  declare(strict_types=1);
  
  namespace Tests\Feature;
  
  use App\Models\Product;
  use App\Models\User;
  use Illuminate\Foundation\Testing\RefreshDatabase;
  use Tests\TestCase;
  
  class ProductTest extends TestCase
  {
      use RefreshDatabase;
  
      public function test_user_can_view_products_list(): void
      {
          $user = User::factory()->create();
          Product::factory()->count(3)->create();
  
          $response = $this->actingAs($user)->get('/products');
  
          $response->assertStatus(200);
          $response->assertViewHas('products');
      }
  }
  ```

## 9. Folder Structure
- `app/Http/Controllers/`: Logika routing dan request handling.
- `app/Http/Requests/`: Form request (validasi).
- `app/Services/`: Business logic yang terpisah dari controller.
- `app/Models/`: Eloquent models dengan `$fillable` dan relasi.
- `app/Enums/`: Enumeration classes.
- `resources/views/`: Blade templates dan Alpine.js integration.
- `tests/Feature/` & `tests/Unit/`: File test aplikasi.

## 10. FORBIDDEN LIST (❌)
DILARANG KERAS MELAKUKAN HAL-HAL BERIKUT:
- ❌ Meninggalkan `dd()` atau `dump()` di environment production.
- ❌ Hardcode credentials (API keys, password DB) di dalam kode. Selalu gunakan `.env`.
- ❌ Menggunakan `SELECT *` atau memanggil `Model::all()` tanpa select/limit yang jelas pada data besar.
- ❌ Menggunakan raw SQL query yang tidak menggunakan binding parameter (potensi SQL Injection).
- ❌ Meninggalkan `console.log()` di file JS production.
- ❌ Menggunakan inline style (`style="..."`) berlebihan di file Blade.
- ❌ Mendeklarasikan `protected $guarded = [];` pada Model.
- ❌ Menggunakan `sleep()` di dalam controller.

## 12. Git Workflow & Version Control

- **Branching:**
  - `main` — production, selalu deployable, dilindungi Branch Protection (lihat `DEPLOYMENT_CHECKLIST.md` §13).
  - `develop` — staging, tempat integrasi fitur sebelum rilis.
  - `feature/nama-fitur` — satu branch per fitur, dibuat dari `develop`.
  - `hotfix/nama-bug` — dibuat langsung dari `main` untuk perbaikan darurat production.
- **Commit Convention:** Wajib pakai [Conventional Commits](https://www.conventionalcommits.org/): `feat:`, `fix:`, `perf:`, `refactor:`, `docs:`, `test:`, `chore:`. Contoh: `feat: tambah import produk massal via excel`.
- **Pull Request:** Setiap PR ke `main`/`develop` wajib lolos job `test` dan `build-assets` di CI (lihat `DEPLOYMENT_CHECKLIST.md` §13) sebelum bisa di-merge.
- **Tagging Rilis:** Tag Git (`vX.Y.Z`) mengikuti Semantic Versioning yang sama dengan `CHANGELOG.md`. Setiap rilis ke `main` wajib disertai entri baru di `CHANGELOG.md`.

## 13. Frontend Design Tooling (Opsional)

Untuk pekerjaan UI/frontend (terutama saat membangun Blade component baru dari nol), agent boleh menggunakan [`taste-skill`](https://github.com/Leonxlnx/taste-skill) sebagai panduan tambahan desain (layout, tipografi, hierarki visual) agar hasil tidak generic. Install dengan:
```bash
npx skills add https://github.com/Leonxlnx/taste-skill --skill "design-taste-frontend"
```
Ini bersifat tooling tambahan, bukan pengganti aturan desain wajib di `PRD_VERIFIKASI_VISUAL.md` — token warna, spacing, dan komponen di dokumen tersebut tetap jadi acuan utama.

## 14. Naming Conventions

| Tipe File / Class | Aturan Penamaan | Contoh |
| --- | --- | --- |
| **Model** | PascalCase, Singular | `Product`, `Transaction` |
| **Controller** | PascalCase, Singular + Controller | `ProductController` |
| **Migration** | snake_case, Plural, Prefix action | `2024_01_01_000000_create_products_table.php` |
| **Seeder** | PascalCase, Plural + Seeder | `ProductsTableSeeder` |
| **Form Request** | PascalCase, Action + Model + Request | `StoreProductRequest` |
| **Service** | PascalCase, Model/Domain + Service | `TransactionService` |
| **Event** | PascalCase, Action happened | `ProductCreated` |
| **Listener** | PascalCase, Action reaction | `SendProductNotification` |
| **Job** | PascalCase, Action to do | `ProcessTransactionReport` |
| **Enum** | PascalCase, Domain + Status/Type | `TransactionStatus` |
| **Blade View** | kebab-case.blade.php | `product-list.blade.php`, `edit-form.blade.php` |
