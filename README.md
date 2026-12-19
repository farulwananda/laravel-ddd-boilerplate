# laravel-ddd-boilerplate

Boilerplate API backend (tanpa frontend) di Laravel 13 dan PHP 8.3+, dengan struktur DDD modular. Versi lain dengan fitur dan struktur yang sama: [laravel-go-ddd-boilerplate](https://github.com/farulwananda/laravel-go-ddd-boilerplate) (Go) dan [laravel-rust-ddd-boilerplate](https://github.com/farulwananda/laravel-rust-ddd-boilerplate) (Rust).

Aturan kerja lengkap (untuk manusia dan agent AI) ada di [AGENTS.md](AGENTS.md).

## Fitur

| Modul | Isi |
| --- | --- |
| `Auth` | daftar, login, login Google, lupa/reset password, access token + refresh token (Sanctum), peran dan izin |
| `Catalog` | kategori dan produk, stok, log aktivitas perubahan staf |
| `Order` | pesanan dengan reservasi stok, kedaluwarsa otomatis, email kuitansi |
| `Payment` | Virtual Account dan QRIS lewat gateway pembayaran (implementasi bawaan: DOKU), webhook, cek status berkala |

Bersama untuk semua modul: envelope respons yang seragam, `X-Api-Key`, idempotency key, CORS dan trusted host, public id ULID, pesan bahasa Indonesia, mail lewat SMTP2GO, dan file lewat S3.

## Struktur folder

```text
app/Modules/<Modul>/                  satu modul bisnis (Auth, Catalog, Order, Payment)
  Contracts/                          permukaan publik: interface, DTO, dan izin yang boleh dipakai modul lain
  Events/                             event yang boleh didengar modul lain
  Domain/                             Models/, Enums/, Policies/, Exceptions/ (tanpa HTTP)
  Application/                        Actions/ (use case), Data/ (DTO), Services/ (implementasi Contracts),
                                      Listeners/, Mail/
  Http/Client/                        channel pelanggan  (/api/v1): Controllers/, Requests/, Resources/, routes.php
  Http/Backoffice/                    channel staf       (/api/backoffice/v1): idem
  Http/Webhooks/                      channel webhook    (/api/webhooks): idem
  Console/                            perintah artisan modul
  Infrastructure/                     adapter layanan eksternal di balik interface domain (Google, Doku)
  <Modul>ServiceProvider.php          mendaftarkan binding, perintah, jadwal, dan listener modul
                                      (didaftarkan di bootstrap/providers.php)
app/Modules/ModuleServiceProvider.php kelas dasar provider modul: memasang routes.php tiap channel di prefix-nya
app/Shared/                           kernel bersama, tidak mengenal modul mana pun
  Http/                               Controller dasar, ApiResource, envelope, renderer error
  Http/Middleware/                    app key, CORS, trusted host, idempotency, normalisasi input, security headers
  Domain/                             HasPublicId (public id ULID)
  Infrastructure/Mail/                transport mail SMTP2GO
lang/id/                              semua teks untuk klien (api, validation, enums, mail)
database/                             migrations/, factories/, seeders/
tests/                                Feature/ (tes HTTP) dan Unit/ModuleBoundariesTest.php (batas antarmodul)
```

### Taruh di mana?

| Yang mau ditambah | Tempatnya | Contoh |
| --- | --- | --- |
| Validasi request | Form Request di `Http/<Channel>/Requests/`; pesan dan nama field di `lang/id/validation.php` | `Catalog/Http/Backoffice/Requests/ProductRequest.php` |
| Bentuk respons (resource) | `Http/<Channel>/Resources/` | `Catalog/Http/Backoffice/Resources/ProductResource.php` |
| Endpoint baru | controller + `routes.php` channel | `Order/Http/Client/routes.php` |
| Otorisasi per data | Policy di `Domain/Policies/` | `Order/Domain/Policies/OrderPolicy.php` |
| Use case | `Application/Actions/` (`final`, nama `*Action`) | `Order/Application/Actions/PlaceOrderAction.php` |
| Model dan aturan bisnis | `Domain/` | `Order/Domain/Models/Order.php` |
| API untuk modul lain | interface di `Contracts/`, implementasi di `Application/Services/` | `Catalog/Contracts/ProductCatalog.php` |
| Event dan listener | event di `Events/`, listener di `Application/Listeners/`, didaftarkan di service provider modul | `Order/Events/OrderPaid.php` |
| Perintah dan jadwal | `Console/` + service provider modul | `Order/Console/ExpireOrdersCommand.php` |
| Izin | `Contracts/<Modul>Permission.php`, peran di enum `Role` modul Auth | `Catalog/Contracts/CatalogPermission.php` |
| Teks untuk klien | `lang/id/*.php`, dipanggil lewat `__()` | `lang/id/api.php` |
| Integrasi layanan luar | `Infrastructure/` di balik interface `Domain/Contracts/` | `Payment/Infrastructure/Doku/DokuGateway.php` |
| Tabel, factory, seeder | `database/` | `database/migrations` |
| Tes | `tests/Feature/<Modul>/` (Pest) | `tests/Feature/Order` |

Modul lain hanya dipakai lewat `Contracts/` dan `Events/`-nya. `tests/Unit/ModuleBoundariesTest.php` memeriksa aturan ini.

## Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
# isi DB_*, API_KEY (dikirim klien lewat header X-Api-Key) dan FRONTEND_URL
php artisan migrate
php artisan auth:sync-roles
php artisan db:seed      # opsional: akun staf dan katalog contoh
php artisan serve        # atau buka lewat Laravel Herd
```

Lokal memakai MySQL. Queue dan scheduler juga harus jalan:

```bash
php artisan queue:work
php artisan schedule:work
```

## Endpoint

Semua respons memakai envelope `{code, success, message, data?, meta?, server_time}`.

| Prefix | Isi | Syarat |
| --- | --- | --- |
| `/api/v1` | auth, katalog, pesanan, pembayaran untuk pelanggan | header `X-Api-Key`; rute pengguna butuh `Authorization: Bearer <access token>` |
| `/api/backoffice/v1` | pengguna dan peran, katalog, pesanan, pembayaran untuk staf | `X-Api-Key`, access token, izin `backoffice.access` |
| `/api/webhooks` | notifikasi gateway pembayaran | tanda tangan gateway |
| `/up` | health check | — |

Daftar lengkap: `php artisan route:list`. `POST` pesanan dan pembayaran menerima header `Idempotency-Key`.

## Perintah

| Perintah | Kapan |
| --- | --- |
| `auth:sync-roles` | setiap deploy, sesudah `migrate` |
| `sanctum:prune-expired --hours=24` | harian |
| `activitylog:clean` | harian |
| `orders:expire` | tiap menit |
| `payments:check-pending` | tiap 5 menit |

## Docker

Satu image FrankenPHP menjalankan tiga peran lewat `docker/entrypoint.sh`: `web` (menjalankan `migrate --force` dan `auth:sync-roles` bila `RUN_MIGRATIONS=true`), `worker` (queue), dan `scheduler`.

```bash
docker compose up -d --build
```

`docker-compose.yml` memakai network eksternal `dokploy-network`; buat dulu (`docker network create dokploy-network`) atau hapus bagian itu bila tidak memakai Dokploy.

## Tes

```bash
composer test          # Pest, SQLite in-memory
composer analyse       # Larastan level 8
vendor/bin/pint --dirty
```

Layanan luar (Google, gateway pembayaran, SMTP2GO) dipalsukan di tes.

## Lisensi

MIT.
