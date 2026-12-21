# Environment Configuration Guide
**Version**: 1.0  
**Last Updated**: 2026-07-22  
**Status**: Active  

Panduan konfigurasi environment variables (`.env`) untuk aplikasi ARKIN.

## 1. Full `.env` Variable List

Daftar lengkap variabel konfigurasi environment yang digunakan dalam proyek.

| Variabel | Deskripsi | Tipe | Default | Required | Contoh |
| --- | --- | --- | --- | --- | --- |
| `APP_NAME` | Nama Aplikasi | String | Laravel | Ya | `ARKIN_POS` |
| `APP_ENV` | Mode Environment | String | local | Ya | `production`, `local`, `staging` |
| `APP_KEY` | Kunci Enkripsi Aplikasi | String | - | Ya | `base64:xxx...` |
| `APP_DEBUG` | Mode debug error tampilan | Bool | true | Ya | `false` (Prod), `true` (Local) |
| `APP_TIMEZONE`| Zona Waktu Aplikasi | String | UTC | Ya | `Asia/Jakarta` |
| `APP_URL` | URL Utama Aplikasi | URL | localhost | Ya | `https://pos.arkin.id` |
| `DB_CONNECTION` | Driver Database | String | mysql | Ya | `mysql`, `sqlite` |
| `DB_HOST` | Host Database Server | String | 127.0.0.1 | Ya | `127.0.0.1` |
| `DB_PORT` | Port Database | Int | 3306 | Ya | `3306` |
| `DB_DATABASE` | Nama Database | String | - | Ya | `arkin_db` |
| `DB_USERNAME` | Username Database | String | root | Ya | `db_user` |
| `DB_PASSWORD` | Password Database | String | - | Ya | `P@ssw0rdDB` |
| `CACHE_STORE` | Driver Cache System | String | database| Ya | `redis` atau `file` |
| `REDIS_HOST` | Host Redis Server | String | 127.0.0.1 | Tidak | `127.0.0.1` |
| `REDIS_PASSWORD`| Password Redis | String | null | Tidak | `secret` |
| `REDIS_PORT` | Port Redis | Int | 6379 | Tidak | `6379` |
| `SESSION_DRIVER`| Driver penyimpan session | String | database| Ya | `database`, `redis` |
| `QUEUE_CONNECTION`| Driver Antrean (Queue) | String | database| Ya | `redis`, `sync`, `database` |
| `MAIL_MAILER` | Driver Pengiriman Email | String | smtp | Tidak | `smtp`, `log` |
| `RECEIPT_PRINTER`| Tipe printer kasir default | String | thermal | Tidak | `thermal_80mm`, `thermal_58mm` |
| `CURRENCY_SYMBOL`| Simbol mata uang UI | String | Rp | Tidak | `Rp` |

## 2. Environment Differences

Panduan nilai variabel spesifik berdasarkan environment (lingkungan deployment).

| Variable | Local | Staging | Production |
| --- | --- | --- | --- |
| `APP_ENV` | `local` | `staging` | `production` |
| `APP_DEBUG` | `true` | `false` / `true` (debug only) | `false` (Wajib!) |
| `CACHE_STORE` | `file` atau `database` | `redis` | `redis` |
| `SESSION_DRIVER` | `database` | `redis` | `redis` |
| `QUEUE_CONNECTION`| `sync` | `redis` | `redis` |
| `MAIL_MAILER` | `log` | `smtp` (mailtrap) | `smtp` (production SMTP) |

## 3. Complete `.env.example`

Salin isi dari blok di bawah ini untuk inisialisasi `.env` baru pada *development* atau server baru.

```ini
APP_NAME=ARKIN_POS
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=arkin_pos
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

CACHE_STORE=database
CACHE_PREFIX=

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_ENCRYPTION=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

# ARKIN Custom Config
RECEIPT_PRINTER=thermal_80mm
CURRENCY_SYMBOL=Rp
```

## 4. Validation

Untuk mencegah *fatal errors* karena konfigurasi tidak lengkap (terutama di Production), aplikasi wajib memvalidasi ENV yang kritikal pada *boot time*.

*Contoh pada `app/Providers/AppServiceProvider.php`:*

```php
// app/Providers/AppServiceProvider.php
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            $requiredEnvVars = [
                'APP_KEY',
                'DB_HOST',
                'DB_DATABASE',
                'DB_USERNAME',
                'REDIS_HOST',
                'APP_URL',
            ];

            foreach ($requiredEnvVars as $env) {
                if (empty(env($env))) {
                    throw new \Exception("Kritis: Environment variable '{$env}' harus diisi di Production!");
                }
            }
        }
    }
}
```

## 5. Frontend-Exposed Config

Beberapa pengaturan perlu diekspos ke UI (Blade/JS). Variabel berikut aman untuk dilemparkan ke layer presentasi:
- `APP_NAME` (untuk title dokumen)
- `CURRENCY_SYMBOL` (untuk format uang di UI)
- `APP_URL` (sebagai base path request API/Asset)

**CARA AMAN:** Gunakan `config()` helper di Laravel Blade atau kirim via `@json()` ke komponen x-data, bukan men-dump via env() langsung.

## 6. Sensitive Variables

Variabel berikut mengandung data kredensial/sensitif.
- `APP_KEY`
- `DB_PASSWORD`
- `REDIS_PASSWORD`
- `MAIL_PASSWORD`
- `AWS_ACCESS_KEY_ID` / `AWS_SECRET_ACCESS_KEY`

**Aturan Ketat:**
1. File `.env` **HARUS** berada dalam `.gitignore`. JANGAN PERNAH *commit* `.env` ke repository (Git).
2. Hanya commit `.env.example`.
3. Backup kredensial dari `.env` di brankas password/secret manager (seperti AWS Secrets Manager, 1Password, atau Dotenv Vault), bukan disimpan di *plaintext file* yang mudah dishare.

## 7. Docker/Container Config (Opsional)

Jika menjalankan project menggunakan Docker (seperti Sail), beberapa konfigurasi akan diubah otomatis atau menyesuaikan network container:
- `DB_HOST` biasanya menjadi `mysql` atau nama service database.
- `REDIS_HOST` biasanya menjadi `redis`.
- Diperlukan mapping port di `docker-compose.yml` (`FORWARD_DB_PORT=3306`).
