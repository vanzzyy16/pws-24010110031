# pws-24010110031 — REST API Wilayah (Province, City, District)

Tugas 1 & 2 Praktikum Pemrograman Web Service. Project ini melanjutkan project webservice dari praktikum Pertemuan 9 dan 10, lalu dipakai lagi untuk Modul 11 (JWT) dan Tugas 3 (hak akses admin, operator, user dan restore data). Project memakai Laravel 13 dan database MySQL/MariaDB `webservice-laravel` (XAMPP).

## Identitas

| Keterangan | Isi |
| --- | --- |
| Nama | Afif Ridho Militan |
| NIM | 24010110031 |
| Kelas | A |
| Repositori | https://github.com/vanzzyy16/pws-24010110031 |
| Database | `webservice-laravel` |
| Base URL | `http://127.0.0.1:8000/api` |

## Perhitungan nomor provinsi

Rumus dari bagian A soal: nomor provinsi = (dua digit terakhir NIM mod 38) + 1.

- Dua digit terakhir NIM 24010110031 = 31
- 31 mod 38 = 31
- Nomor provinsi = 31 + 1 = 32
- Nomor 32 pada daftar soal = **Maluku Utara**, kode wilayah Kemendagri 82

`ProvinceSeeder` menyimpan provinsi ini dengan kode singkatan `MALUT`, mengikuti pola `NTB` dan `NTT` dari praktikum. Seluruh kode kota di `CitySeeder` dan kode kecamatan di `DistrictSeeder` memakai kode Kemendagri berawalan 82 supaya data mudah ditelusuri.

## Cara menjalankan

```bash
git clone https://github.com/vanzzyy16/pws-24010110031
cd pws-24010110031
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

`.env.example` memakai SQLite dan file `database/database.sqlite` sudah ada di repository, jadi project langsung jalan tanpa menyiapkan server database. `php artisan migrate --seed` membuat tabel lalu mengisinya lewat `ProvinceSeeder`, `CitySeeder`, `DistrictSeeder`, dan `UserSeeder` (urutan dari induk ke anak, terakhir akun uji).

Kalau ingin memakai MySQL XAMPP seperti di praktikum, ubah bagian ini di `.env` lalu jalankan `php artisan migrate:fresh --seed`:

```dotenv
DB_CONNECTION=mariadb
DB_DATABASE=webservice-laravel
DB_USERNAME=root
DB_PASSWORD=
```

Semua request diuji dari Postman dengan header `Accept: application/json`.

## Autentikasi JWT (Pertemuan 11)

Semua endpoint wilayah sekarang wajib memakai token. Alurnya: login untuk mendapat `access_token`, lalu kirim header `Authorization: Bearer <token>`.

Akun uji dari `UserSeeder`:

| Email | Password | Role |
| --- | --- | --- |
| admin@example.com | admin123 | admin |
| operator@example.com | operator123 | operator |
| user@example.com | user123 | user |

| Method | URL | Siapa yang boleh | Status |
| --- | --- | --- | --- |
| POST | `/api/auth/login` | semua orang, maksimal 5 kali per menit | 200 / 401 / 422 / 429 |
| POST | `/api/auth/refresh` | pemegang token (termasuk yang sudah kedaluwarsa) | 200 / 401 |
| GET | `/api/auth/me` | user yang login | 200 / 401 |
| POST | `/api/auth/logout` | user yang login | 204 / 401 |

Aturan akses endpoint wilayah (berlaku sejak Tugas 3):

| Endpoint | Tanpa token | user | operator | admin |
| --- | --- | --- | --- | --- |
| GET semua endpoint provinces, cities, districts | 401 | 200 | 200 | 200 |
| POST, PUT, PATCH, DELETE `/api/provinces` | 401 | 403 | 403 | boleh |
| POST, PUT, PATCH, DELETE `/api/cities` dan `/api/districts` | 401 | 403 | boleh | boleh |
| POST `/api/cities/{id}/restore` dan `/api/districts/{id}/restore` | 401 | 403 | 403 | boleh |

Aturan ini dipasang lewat tiga Gate di `AppServiceProvider` dan middleware `can:` di `routes/api.php`: `manage-provinces` (admin), `manage-regions` (admin dan operator), `restore-regions` (admin).

Contoh login dan memakai token:

```bash
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"admin123"}'

curl http://127.0.0.1:8000/api/provinces \
  -H "Accept: application/json" -H "Authorization: Bearer <access_token>"
```

Respons login:

```json
{ "access_token": "eyJ0eX...", "token_type": "bearer", "expires_in": 3600 }
```

Catatan:

- Email tidak terdaftar dan password salah dibalas pesan yang sama, `Invalid credentials.`, supaya email terdaftar tidak bisa ditebak.
- Tamu dibalas `401 {"message":"Unauthenticated."}` tanpa redirect ke halaman login.
- Token yang sudah logout atau sudah di-refresh masuk blacklist, jadi tidak bisa dipakai lagi.
- Umur token 60 menit (`ttl` di `config/jwt.php`), batas refresh 2 minggu.
- Kolom `role` sengaja tidak masuk `#[Fillable]`, jadi tidak ada yang bisa menjadikan dirinya admin lewat request.

### Menguji dengan Postman

1. Buat collection **Web Service**, tab Authorization pilih **Bearer Token** dengan nilai `{{token}}`.
2. Request `POST /api/auth/login` diset **No Auth**, isi body `email` dan `password`, lalu di tab Scripts → Post-response tulis `pm.collectionVariables.set("token", pm.response.json().access_token);`.
3. Request lain memakai **Inherit auth from parent** dan header `Accept: application/json`.
4. Urutan pengujian: GET `/api/provinces` tanpa token (401) → login password salah (401) → login email tidak terdaftar (401, pesan sama) → login `user@example.com` (200) → GET `/api/auth/me` (200) → GET `/api/provinces` (200) → POST `/api/provinces` (403) → login admin (200) → POST `/api/provinces` code `BLI` (201) → POST `/api/auth/refresh` (200) → GET `/api/auth/me` dengan token lama (401) → POST `/api/auth/logout` (204) → GET `/api/auth/me` (401) → login salah 6 kali (429).

## Tugas 3: Restore City dan District

City dan District memakai soft delete, jadi data yang dihapus masih tersimpan dengan `deleted_at` terisi. Dua endpoint berikut mengembalikannya, tanpa body, dan hanya boleh dipakai admin (Gate `restore-regions`).

| Method | URL | Siapa yang boleh | Status |
| --- | --- | --- | --- |
| POST | `/api/cities/{id}/restore` | admin | 200 / 401 / 403 / 404 / 409 |
| POST | `/api/districts/{id}/restore` | admin | 200 / 401 / 403 / 404 / 409 |

| Keadaan | Status | Body |
| --- | --- | --- |
| Tanpa token atau token rusak | 401 | `{"message":"Unauthenticated."}` |
| Token user atau operator | 403 | `{"message":"This action is unauthorized."}` |
| ID tidak ada atau datanya tidak sedang terhapus | 404 | `{"message":"Data not found."}` |
| Kota yang provinsinya sudah dihapus | 409 | `{"message":"Province is deleted."}` |
| Kecamatan yang kotanya sudah dihapus | 409 | `{"message":"City is deleted."}` |

Contoh restore berhasil, `POST /api/cities/6/restore` dengan token admin, membalas **200**:

```json
{
  "data": {
    "id": 6,
    "province_id": 4,
    "code": "99.99",
    "name": "Kota Uji",
    "province": {
      "id": 4,
      "code": "PRB",
      "name": "Provinsi Uji",
      "created_at": "2026-12-25T07:39:26.000000Z",
      "updated_at": "2026-12-25T07:39:26.000000Z"
    },
    "created_at": "2026-12-25T07:39:26.000000Z",
    "updated_at": "2026-12-25T07:39:26.000000Z"
  }
}
```

Contoh restore ditolak, `POST /api/cities/6/restore` setelah provinsinya juga dihapus, membalas **409**:

```json
{ "message": "Province is deleted." }
```

## Daftar endpoint

Semua endpoint di bawah ini butuh header `Authorization: Bearer <token>`. Menulis province hanya boleh admin, menulis city dan district boleh admin dan operator, restore city dan district hanya boleh admin.

### Province (praktikum Pertemuan 9 dan 10)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/api/provinces` | Daftar provinsi, paginasi 10 | 200 |
| POST | `/api/provinces` | Tambah provinsi | 201 / 422 |
| GET | `/api/provinces/{province}` | Detail provinsi | 200 / 404 |
| PUT / PATCH | `/api/provinces/{province}` | PUT wajib lengkap, PATCH boleh sebagian | 200 / 422 |
| DELETE | `/api/provinces/{province}` | Soft delete, ditolak kalau masih punya kota | 204 / 409 |

### City (Tugas 1)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/api/cities` | Daftar kota, paginasi 10 per halaman, urut `code` | 200 |
| GET | `/api/provinces/{province}/cities` | Daftar kota di satu provinsi, urut `code` | 200 / 404 |
| GET | `/api/cities/{city}` | Detail kota beserta data `province` | 200 / 404 |
| POST | `/api/cities` | Tambah kota | 201 / 422 |
| PUT / PATCH | `/api/cities/{city}` | PUT wajib lengkap, PATCH boleh sebagian | 200 / 422 |
| DELETE | `/api/cities/{city}` | Soft delete, ditolak kalau masih punya kecamatan | 204 / 409 |
| POST | `/api/cities/{id}/restore` | Pulihkan kota yang terhapus (admin) | 200 / 404 / 409 |

Validasi City: `province_id` wajib integer dan harus ada di `provinces` yang belum dihapus, `code` wajib string maks 10 dan tidak boleh kembar, `name` wajib string maks 100.

### District (Tugas 2)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/api/districts` | Daftar kecamatan, paginasi 10 per halaman, urut `code` | 200 |
| GET | `/api/cities/{city}/districts` | Daftar kecamatan di satu kota, urut `code` | 200 / 404 |
| GET | `/api/districts/{district}` | Detail kecamatan beserta data `city` | 200 / 404 |
| POST | `/api/districts` | Tambah kecamatan | 201 / 422 |
| PUT / PATCH | `/api/districts/{district}` | PUT wajib lengkap, PATCH boleh sebagian | 200 / 422 |
| DELETE | `/api/districts/{district}` | Soft delete | 204 |
| POST | `/api/districts/{id}/restore` | Pulihkan kecamatan yang terhapus (admin) | 200 / 404 / 409 |

Validasi District: `city_id` wajib integer dan harus ada di `cities` yang belum dihapus, `code` wajib string maks 10 dan tidak boleh kembar, `name` wajib string maks 100.

### Status tambahan

| Kondisi | Status | Body |
| --- | --- | --- |
| Provinsi masih punya kota lalu dihapus | 409 | `{"message":"Province still has cities."}` |
| Kota masih punya kecamatan lalu dihapus | 409 | `{"message":"City still has districts."}` |
| Data tidak ada | 404 | `{"message":"Data not found."}` |
| Endpoint tidak ada | 404 | `{"message":"Endpoint not found."}` |
| Method salah | 405 | `{"message":"The POST method is not supported..."}` |
| Validasi gagal | 422 | `{"message":"...","errors":{"code":["..."]}}` |

## Isi data seeder

| Seeder | Isi |
| --- | --- |
| `ProvinceSeeder` | NTB (Nusa Tenggara Barat), NTT (Nusa Tenggara Timur), MALUT (Maluku Utara) |
| `CitySeeder` | 5 kota/kabupaten Maluku Utara: 82.01 Halmahera Barat, 82.02 Halmahera Tengah, 82.04 Halmahera Selatan, 82.71 Kota Ternate, 82.72 Kota Tidore Kepulauan |
| `DistrictSeeder` | 15 kecamatan, 3 kecamatan untuk setiap kota di `CitySeeder` |
| `UserSeeder` | 3 akun uji: admin@example.com (admin), operator@example.com (operator), user@example.com (user) |

## Tugas 4: Audit Log, Dokumentasi, dan Pengujian Otomatis

### Audit log perubahan data

Channel `audit` di `config/logging.php` memakai driver `daily`, file `storage/logs/audit.log` (harian `audit-YYYY-MM-DD.log`, retensi 90 hari lewat `LOG_AUDIT_DAYS`), dan formatter JSON, mengikuti channel `api` dari Pertemuan 12. Isi barisnya perubahan data: satu baris untuk setiap `created`, `updated`, `deleted`, dan `restored` pada Province, City, dan District. Semuanya ditulis satu observer, `App\Observers\AuditObserver`, yang dipasang dengan atribut `#[ObservedBy(AuditObserver::class)]` di ketiga model.

| Isi baris | Keterangan |
| --- | --- |
| `message` | `<entitas>.<aksi>`, contoh `city.updated` |
| `context.user_id` | id user yang login di guard `api`, `null` kalau perubahan terjadi di luar request (misalnya `php artisan tinker`) |
| `context.id` | id data yang berubah |
| `context.changes` | `{ kolom: { old, new } }`; kolom `id`, `created_at`, `updated_at`, `deleted_at` tidak ikut |

Aturan isi `changes`: `created` dan `restored` memuat semua kolom dengan `old` null, `updated` hanya kolom yang berubah, `deleted` memuat semua kolom dengan `new` null. Restore menulis tepat satu baris `restored` karena event `updated` yang ikut terpicu hanya membawa `deleted_at` dan kolom itu sudah dikecualikan. Seeder memakai trait `WithoutModelEvents`, jadi `php artisan migrate:fresh --seed` tidak menambah baris audit. Observer memakai `Context` dari Pertemuan 12, sehingga `extra.request_id` di baris audit sama dengan header `X-Request-Id` pada respons.

Contoh baris audit `city.updated` dari komputer saya, satu baris asli dari `storage/logs/audit-2027-01-01.log` (dirapikan):

```json
{
  "message": "city.updated",
  "context": {
    "user_id": 2,
    "id": 6,
    "changes": { "name": { "old": "Kota Audit", "new": "Kota Audit Baru" } }
  },
  "level": 200,
  "level_name": "INFO",
  "channel": "local",
  "datetime": "2027-01-01T07:43:18.570843+00:00",
  "extra": { "request_id": "5df9d697-e458-467e-9df1-d2259bb647ef" }
}
```

Baris itu muncul setelah login `operator@example.com`, `POST /api/cities` dengan kode `99.01`, lalu `PATCH /api/cities/6` berisi `{"name": "Kota Audit Baru"}`. Request yang ditolak (403, 409, 422) tidak mengubah data sehingga tidak menulis audit log.

### Dokumentasi OpenAPI

`config/scramble.php` berisi deskripsi API wilayah, cara login, dan tabel hak akses, dengan `security_strategy` memakai `MiddlewareAuthSecurityStrategy` supaya endpoint ber-`auth:api` ditandai Bearer token sedangkan login dan refresh tetap publik. Setiap method di controller punya PHPDoc judul dan deskripsi, `store` City dan District membalas 201 secara eksplisit, keempat endpoint daftar punya `#[QueryParameter('page', ...)]`, dan respons yang tidak terbaca otomatis ditambahkan lewat `#[Response]` (409 di hapus city dan province, 404 serta 409 di kedua restore). `api.json` di root project adalah hasil `php artisan scramble:export` dari kode terbaru dan siap diimpor ke Postman.

### Pengujian otomatis

Ada 44 test hijau di `tests/Feature`: 11 test Modul 13 (AuthTest dan ProvinceApiTest) ditambah 33 test Tugas 4, yaitu CityApiTest (8), DistrictApiTest (6), RestoreTest (8), dan AuditLogTest (11). Semua memakai `RefreshDatabase` dan SQLite `:memory:` sehingga database MySQL tidak tersentuh. Helper `captureLog()` dan `logLines()` ada di `tests/TestCase.php`; selama test channel `audit` diarahkan ke driver `null` kecuali test yang memanggil `captureLog()`.

![Output php artisan test hijau](docs/tugas-4-php-artisan-test.png)
