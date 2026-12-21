# Error Handling Standards
**Version**: 1.0  
**Last Updated**: 2026-07-22  
**Status**: Active  

Dokumen ini menjelaskan standar pengelolaan error dan exception, mulai dari level Backend (Laravel) hingga representasi di Frontend (Alpine.js / Blade).

## 1. HTTP Status Code Reference

Standar pengkodean status HTTP pada API dan response aplikasi:

| Status Code | Tipe Error | Kapan Digunakan | Contoh Kasus |
| --- | --- | --- | --- |
| **400** | Bad Request | Input tidak sesuai format dasar (bukan validasi bisnis), payload cacat. | Header atau parameter tidak valid di request API. |
| **401** | Unauthorized | User belum autentikasi (login) atau session expired. | Mencoba mengakses dashboard tanpa login. |
| **403** | Forbidden | User telah autentikasi, tetapi tidak punya izin akses sumber daya tersebut. | Kasir (Role) mencoba membatalkan (void) transaksi. |
| **404** | Not Found | Sumber daya (URI atau Data) tidak ditemukan. | Mengakses `/products/999` namun ID 999 tidak ada. |
| **409** | Conflict | Terjadi konflik *state* bisnis (biasanya terkait kondisi khusus aplikasi). | Stok tidak cukup, atau shift sudah ditutup. |
| **422** | Unprocessable Entity | Validasi input gagal, payload valid secara format namun isian salah. | Form registrasi dengan email yang sudah ada, atau format field tidak sesuai. |
| **429** | Too Many Requests | Rate limiting, terlalu banyak request dalam satu waktu. | Melebihi batas login gagal (brute force protection). |
| **500** | Internal Server Error | Kesalahan tak terduga pada server (database down, syntax error, bug fatal). | Koneksi ke Redis putus, atau *fatal error* di code. |

## 2. Custom Exception Classes

Semua error yang berkaitan dengan *business logic* (aturan bisnis khusus) didefinisikan sebagai *custom exceptions* dengan HTTP status code terkait.

### Exception: StockInsufficientException (409)
```php
<?php
namespace App\Exceptions;
use Exception;

class StockInsufficientException extends Exception
{
    public function __construct(string $productName, int $requested, int $available)
    {
        $message = "Stok untuk {$productName} tidak cukup. Diminta: {$requested}, Tersedia: {$available}.";
        parent::__construct($message, 409);
    }
}
```

### Exception: ShiftNotOpenException (409)
```php
<?php
namespace App\Exceptions;
use Exception;

class ShiftNotOpenException extends Exception
{
    public function __construct(string $message = "Shift aktif belum dibuka. Silahkan buka shift terlebih dahulu.")
    {
        parent::__construct($message, 409);
    }
}
```

### Exception: TransactionAlreadyVoidedException (409)
```php
<?php
namespace App\Exceptions;
use Exception;

class TransactionAlreadyVoidedException extends Exception
{
    public function __construct(string $transactionId)
    {
        $message = "Transaksi #{$transactionId} sudah dalam status Void.";
        parent::__construct($message, 409);
    }
}
```

### Exception: InvalidPaymentAmountException (422)
```php
<?php
namespace App\Exceptions;
use Exception;

class InvalidPaymentAmountException extends Exception
{
    public function __construct(string $message = "Nominal pembayaran tidak mencukupi total tagihan.")
    {
        parent::__construct($message, 422);
    }
}
```

### Exception: ReportDateRangeException (422)
```php
<?php
namespace App\Exceptions;
use Exception;

class ReportDateRangeException extends Exception
{
    public function __construct(string $message = "Rentang waktu laporan tidak valid (maksimal 31 hari).")
    {
        parent::__construct($message, 422);
    }
}
```

## 3. Exception Handler

Implementasi format output error standar pada global exception handler (untuk JSON API).

```php
// bootstrap/app.php (Laravel 11)
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Exceptions\StockInsufficientException;
//...

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(...)
    ->withExceptions(function (Exceptions $exceptions) {
        
        $exceptions->render(function (Exception $e, Request $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                
                $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : ($e->getCode() >= 400 ? $e->getCode() : 500);
                
                // Tangkap custom exceptions
                if ($e instanceof StockInsufficientException || $e instanceof \App\Exceptions\ShiftNotOpenException) {
                    $status = 409;
                }

                return response()->json([
                    'success' => false,
                    'error'   => class_basename($e),
                    'message' => $e->getMessage(),
                    'code'    => $status
                ], $status == 0 ? 500 : $status);
            }
        });

    })->create();
```

## 4. Frontend Error Display

Strategi menampilkan error kepada pengguna di UI/Frontend menggunakan komponen Blade + Alpine.js.

| Tipe Error | Komponen UI | Behavior | Alpine.js Implementation |
| --- | --- | --- | --- |
| **Validasi Form** | Inline Red Text | Muncul tepat di bawah input *field* yang salah, merah. | `x-show="errors.email" x-text="errors.email"` |
| **Stok Tidak Cukup / Konflik Bisnis** | Toast Notification (Merah) | Muncul pop-up di kanan atas/bawah layar selama 3-5 detik. | Dispatch event `toast`, tampil komponen x-data="{ toasts: [] }" |
| **Session Expired (401)** | Modal Fullscreen | Memblokir background, menginstruksikan user untuk login kembali. | `window.location.href = '/login'` atau buka x-modal. |
| **Server Error 500** | Toast / Banner | Menampilkan pesan "Kesalahan sistem. Hubungi admin". | `x-show="serverError"` |
| **Network Error (Timeout)** | Banner | Menampilkan pesan koneksi terputus dan tombol Retry. | Deteksi catch block pada `fetch`/`axios`, set `networkError = true`. |

*Contoh Implementasi Toast Notification di Alpine.js (komponen global)*:
```html
<!-- Toast Component Blade -->
<div x-data="toastManager()" @notify.window="add($event.detail)" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition class="p-4 rounded shadow-lg text-white"
             :class="{
                 'bg-green-500': toast.type === 'success',
                 'bg-red-500': toast.type === 'error',
                 'bg-yellow-500': toast.type === 'warning'
             }">
            <span x-text="toast.message"></span>
        </div>
    </template>
</div>

<script>
function toastManager() {
    return {
        toasts: [],
        add(toast) {
            const id = Date.now();
            this.toasts.push({ id, ...toast });
            setTimeout(() => {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }, 3000);
        }
    }
}
</script>

<!-- Cara trigger error (Contoh dari komponen lain): -->
<button @click="$dispatch('notify', { type: 'error', message: 'Stok tidak mencukupi!' })">
    Test Error
</button>
```

## 5. Logging Strategy

Semua aktivitas dan error di *backend* harus dicatat. Standar level logging:

| Level | Kapan Digunakan | Contoh Kasus | Retensi |
| --- | --- | --- | --- |
| **INFO** | Kejadian normal (informatif), aktivitas reguler. | User login, Open Shift. | 30 Hari |
| **WARNING** | Kejadian yang tidak terduga namun sistem masih berjalan normal. | Rate limit tersentuh, API 3rd-party *timeout* (dan menggunakan fallback). | 30 Hari |
| **ERROR** | Exception atau error aplikasi yang menggagalkan operasi spesifik. | Gagal menyimpan transaksi karena DB constraint violation. | 90 Hari |
| **CRITICAL** | Kerusakan major atau service down. | Database tidak bisa terkoneksi, Redis Down, Storage full. | 90 Hari (Alert) |

*Konfigurasi Log Rotation (config/logging.php)*:
Menggunakan channel `daily`, menyimpan maksimum 30 file log harian untuk error standar.
```php
'daily' => [
    'driver' => 'daily',
    'path' => storage_path('logs/laravel.log'),
    'level' => env('LOG_LEVEL', 'debug'),
    'days' => 30, // Retention
],
```

## 6. Error Monitoring

Untuk level *production*, selain mencatat di file log lokal, aplikasi direkomendasikan untuk menggunakan sistem error tracking terpusat (contoh: **Sentry** atau **Bugsnag**).

- Integrasikan SDK terkait di `bootstrap/app.php` exception handler.
- Pastikan alert via Email/Slack dikonfigurasikan khusus untuk error level `ERROR` dan `CRITICAL`.
- Jangan log data sensitif (password, nomor kartu kredit, token session) ke dalam error monitoring. Filter field ini sebelum dilempar ke Sentry.
