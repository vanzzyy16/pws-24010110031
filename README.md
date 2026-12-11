# pws-24010110031 — REST API Wilayah (Province, City, District)

Tugas 1 & 2 Praktikum Pemrograman Web Service. Project ini melanjutkan project webservice dari praktikum Pertemuan 9 dan 10, memakai Laravel 13 dan database MySQL/MariaDB `webservice-laravel` (XAMPP).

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
php artisan migrate --seed
php artisan serve
```

`.env.example` memakai SQLite dan file `database/database.sqlite` sudah ada di repository, jadi project langsung jalan tanpa menyiapkan server database. `php artisan migrate --seed` membuat tabel lalu mengisinya lewat `ProvinceSeeder`, `CitySeeder`, dan `DistrictSeeder` (urutan dari induk ke anak).

Kalau ingin memakai MySQL XAMPP seperti di praktikum, ubah bagian ini di `.env` lalu jalankan `php artisan migrate:fresh --seed`:

```dotenv
DB_CONNECTION=mariadb
DB_DATABASE=webservice-laravel
DB_USERNAME=root
DB_PASSWORD=
```

Semua request diuji dari Postman dengan header `Accept: application/json`.

## Daftar endpoint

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
