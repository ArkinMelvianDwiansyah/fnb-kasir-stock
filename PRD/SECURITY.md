# Security Guide
**Version**: 1.0  
**Last Updated**: 2026-07-22  
**Status**: Active  

Dokumen ini mendefinisikan standar keamanan dan panduan implementasi untuk aplikasi ARKIN (Kasir & Stock).

## 1. Backend Security

Standar mitigasi kerentanan pada backend Laravel.

| Ancaman | Mitigasi | Implementasi Laravel | Contoh Kode |
| --- | --- | --- | --- |
| **SQL Injection** | Menggunakan PDO parameter binding, ORM Eloquent, hindari raw query jika memungkinkan | Eloquent ORM, Query Builder, *prepared statements* pada `DB::raw` (jika harus) | `User::where('email', $request->email)->first();` |
| **XSS (Cross-Site Scripting)** | Output encoding, hindari merender tag HTML dari user input | Blade auto-escape dengan `{{ }}`, jangan pakai `{!! !!}` tanpa sanitasi (contoh: Purifier). Implementasikan CSP Header | `<div>{{ $user->bio }}</div>` |
| **CSRF (Cross-Site Request Forgery)** | CSRF token untuk semua request non-GET (POST, PUT, DELETE) | Menggunakan `@csrf` directive di Blade, dan cookie middleware (Sanctum) untuk API | `<form method="POST"> @csrf ... </form>` |
| **Mass Assignment** | Mendefinisikan kolom yang boleh diisi secara massal (fillable) | `protected $fillable = [...]` pada model. Jangan gunakan `$guarded = []` pada model penting. | `protected $fillable = ['name', 'price'];` |
| **Brute Force Login** | Rate limiting pada endpoint login dan autentikasi | `RateLimiter::for('login', ...)` atau `ThrottleRequests` middleware | `Route::post('/login', ...)->middleware('throttle:5,1');` |
| **Session Hijacking** | Enkripsi session, secure cookie flags, bind session ke IP/User Agent jika perlu | Mengatur `config/session.php` (`secure` => env('SESSION_SECURE_COOKIE', true), `http_only` => true, `same_site` => 'strict') | N/A (Konfigurasi session.php) |
| **File Upload (RCE/Malware)** | Validasi tipe MIME, ekstensi, batas ukuran. Simpan di luar direktori public atau sanitize nama file | Validasi di Form Request: `mimes`, `max`. | `'avatar' => 'required\|file\|mimes:jpg,png\|max:2048'` |
| **Privilege Escalation** | RBAC, Authorization gates/policies | Spatie Permission, Policies/Gates untuk memastikan role sesuai | `$user->hasPermissionTo('manage_users')` |
| **Directory Traversal** | Validasi dan sanitasi input path, jangan berikan akses direct path file. | Menggunakan `Storage::disk('local')` atau validasi base name file. | `Storage::download('invoices/' . basename($file))` |
| **Insecure Deserialization** | Hindari `unserialize()` dari data user | Gunakan JSON format (seperti `json_decode`) daripada serialisasi objek native PHP. | `json_decode($request->input('data'), true)` |

*Contoh Rate Limiter Brute Force (Login)*:
```php
// app/Providers/RouteServiceProvider.php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)->by($request->email.$request->ip());
});
```

## 2. Frontend Security

Panduan mitigasi kerentanan di sisi klien.

| Ancaman | Mitigasi | Implementasi Alpine.js / Blade |
| --- | --- | --- |
| **DOM XSS** | Hindari evaluasi HTML string dari input pengguna | Gunakan `x-text` (bukan `x-html`) pada Alpine.js untuk menampilkan data text. |
| **Clickjacking** | Menggunakan frame options untuk memblokir embedding dari situs eksternal | Atur response header `X-Frame-Options: DENY` atau `SAMEORIGIN`. |
| **Sensitive Data Exposure** | Jangan simpan data sensitif seperti API keys atau token auth yang tahan lama di LocalStorage | Gunakan HttpOnly cookies untuk autentikasi (Laravel Sanctum). Simpan state minimal di `localStorage`. |
| **CORS (Cross-Origin Resource Sharing)** | Batasi origin domain yang bisa mengakses API | Konfigurasi `config/cors.php` di Laravel, tentukan *allowed origins* yang valid. |

## 3. RBAC Permission Matrix

Matriks otorisasi default untuk peran sistem:

| Permission | Owner | Admin | Kasir |
| --- | :---: | :---: | :---: |
| `manage_users` | ✅ | ❌ | ❌ |
| `manage_roles` | ✅ | ❌ | ❌ |
| `manage_settings` | ✅ | ❌ | ❌ |
| `manage_products` | ✅ | ✅ | ❌ |
| `manage_categories` | ✅ | ✅ | ❌ |
| `manage_stock` | ✅ | ✅ | ❌ |
| `perform_opname` | ✅ | ✅ | ❌ |
| `create_transaction` | ✅ | ✅ | ✅ |
| `void_transaction` | ✅ | ✅ | ❌ |
| `print_receipt` | ✅ | ✅ | ✅ |
| `view_reports` | ✅ | ✅ | ❌ |

## 4. Password Policy

Untuk memastikan keamanan akun pengguna, sistem menerapkan kebijakan password sebagai berikut:
- **Panjang Minimal**: 8 karakter.
- **Kompleksitas**: Mengandung setidaknya satu huruf (kecil/besar) dan satu angka.
- **Hashing Algorithm**: Bcrypt (default Laravel).
- **Implementasi (Validation Rule)**:
```php
'password' => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed']
// Atau menggunakan Laravel Password rule helper:
use Illuminate\Validation\Rules\Password;
'password' => ['required', Password::min(8)->letters()->numbers()]
```

## 5. Audit Logging

Mencatat aktivitas penting yang dilakukan pengguna untuk kebutuhan investigasi dan audit.

- **Apa yang dicatat**: 
  - Login/Logout.
  - Perubahan harga produk.
  - Pembatalan transaksi (void).
  - Penghapusan data master (produk, kategori, user).
  - Penyesuaian stok manual (stock adjustments).
- **Log Format & Retention**: Disimpan di database, dengan retensi data selama 90 hari (auto-prune via command/scheduler).
- **Implementasi**: Menggunakan [Spatie Activitylog](https://spatie.be/docs/laravel-activitylog).

*Contoh Implementasi Activity Log*:
```php
// Pada controller atau model observer
activity()
   ->causedBy(auth()->user())
   ->performedOn($transaction)
   ->withProperties(['reason' => 'Customer requested refund'])
   ->log('void_transaction');
```

## 6. Security Headers

Konfigurasi keamanan berbasis response headers untuk Nginx server (web server configuration):

```nginx
server {
    # ...konfigurasi server lainnya...

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;

    # ...konfigurasi lokasi...
}
```

## 7. Security Checklist (Pre-Deployment)

Gunakan checklist ini sebelum melakukan perilisan aplikasi ke *production*:

- [ ] `APP_DEBUG` diset ke `false` di `.env`.
- [ ] `APP_ENV` diset ke `production`.
- [ ] Session configuration (`secure` dan `http_only` diset ke `true` di HTTPS env).
- [ ] Nginx/Apache directory listing telah dinonaktifkan.
- [ ] Akses langsung ke folder `/storage` dan dotfiles (e.g. `.env`, `.git`) ditutup pada level webserver.
- [ ] Semua endpoint yang memodifikasi state sudah terproteksi CSRF atau token (Sanctum).
- [ ] Matriks permission/Role sudah diverifikasi (Kasir tidak bisa Void).
- [ ] Konfigurasi upload limit pada php.ini (`upload_max_filesize`, `post_max_size`) sesuai kebutuhan aplikasi (misal: max 5MB).
- [ ] File `.gitignore` mengikutsertakan `.env`, `vendor/`, `storage/`, `node_modules/`.

## 8. Kepatuhan UU PDP (Perlindungan Data Pribadi)

Untuk mematuhi **UU No. 27 Tahun 2022** tentang Perlindungan Data Pribadi, sistem mengimplementasikan berbagai kontrol pada data pribadi pengguna (nama, email, no HP, alamat yang tersimpan di tabel `users` dan `customers`).

**Kewajiban dan Pemenuhan:**
1. **Persetujuan (Consent)**: Terdapat penambahan checkbox persetujuan (consent) saat registrasi pelanggan.
2. **Hak Akses**: Pelanggan berhak meminta data mereka (difasilitasi melalui fitur export data).
3. **Hak Hapus**: Pelanggan berhak meminta penghapusan data. Sistem melakukan *anonymize* (bukan *hard delete* untuk menjaga integritas transaksi).
4. **Pemberitahuan Kebocoran**: Wajib melaporkan insiden kebocoran data (data breach) dalam waktu 3x24 jam.
5. **Penyimpanan Terbatas**: Data pelanggan yang tidak aktif selama lebih dari 2 tahun akan di-*anonymize* secara otomatis.

**Implementasi Teknis:**
- Enkripsi kolom sensitif (seperti `email` dan `phone`) menggunakan fitur encrypt/decrypt bawaan Laravel.
- Log audit untuk mencatat akses terhadap data pribadi.
- Endpoint `GET /api/v1/customers/{id}/export-data` untuk mengekspor data pelanggan.
- Endpoint `POST /api/v1/customers/{id}/anonymize` untuk menganonimkan data (mengubah nama menjadi 'Pelanggan Dihapus' dan menghapus data phone/email).
- Retention policy di database menggunakan *scheduled job* bulanan untuk melakukan *anonymize* pada data pelanggan yang tidak aktif selama lebih dari 2 tahun.

## 9. Keamanan Terminal Kasir

Terminal kasir (Point of Sale) memiliki profil risiko spesifik karena ditempatkan di area publik. Sistem mengimplementasikan:

- **Auto-lock**: Sesi terminal akan otomatis terkunci setelah 5 menit tidak ada aktivitas (idle).
- **PIN Cepat (Quick PIN)**: Otentikasi menggunakan PIN singkat untuk membuka kunci terminal secara cepat, menggantikan keharusan memasukkan password penuh berulang kali.
- **Manajemen Sesi Per Terminal**: Sesi dikelola secara independen per perangkat fisik terminal, memastikan isolasi dan pelacakan transaksi sesuai perangkat kasir yang digunakan.
