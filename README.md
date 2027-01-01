<p align="center">
  <img src="https://img.shields.io/badge/Khusus%20API-Laravel%2013-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Khusus API">
</p>

<p align="center">
  <a href="https://github.com/Masmas99"><img src="https://img.shields.io/badge/Dibuat%20oleh-Masmas99-181717?style=for-the-badge&logo=github&logoColor=white" alt="Dibuat oleh Masmas99"></a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/MySQL-Database-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Sanctum-Auth-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Sanctum">
  <img src="https://img.shields.io/badge/OpenAPI-Swagger-85EA2D?style=flat-square&logo=swagger&logoColor=black" alt="Swagger">
  <img src="https://img.shields.io/badge/Postman-Collection-FF6C37?style=flat-square&logo=postman&logoColor=white" alt="Postman">
  <a href="https://github.com/Masmas99/mobile-app-template"><img src="https://img.shields.io/badge/Frontend-Mobile%20App%20Template-000000?style=flat-square&logo=expo&logoColor=white" alt="Frontend Mobile App Template"></a>
  <img src="https://img.shields.io/badge/License-MIT-yellow?style=flat-square&logo=opensourceinitiative&logoColor=white" alt="MIT License">
</p>

# Khusus API

REST API berbasis **Laravel 13** (API-only) dengan autentikasi **Sanctum**, manajemen user berbasis **RBAC**, reset password via **OTP email (Gmail SMTP)**, serta manajemen **iklan/banner** untuk mobile app. Dilengkapi dokumentasi **Swagger UI**, koleksi **Postman**, dan pengujian otomatis **PHPUnit**.

## Fitur

- **Health Check**
  - Halaman root `/` menampilkan status server (API Sehat / Tidak Sehat).
  - Endpoint JSON `GET /api/health`.
- **Autentikasi**
  - Login email + password menggunakan Laravel Sanctum (Bearer token).
  - Rate limit login: 5 percobaan per menit per email + IP.
  - `GET /api/user` mengembalikan data user login beserta `role` dan daftar `permissions`.
- **Lupa Password (OTP via Email/Gmail SMTP)**
  - Kirim OTP 6 digit numerik ke email, berlaku 60 detik.
  - Maksimal 3 salah percobaan; setelah itu OTP dihapus dan user diarahkan login kembali (`action: "redirect_login"`).
  - Verifikasi OTP menghasilkan `reset_token` sekali pakai (berlaku 5 menit).
  - Reset password wajib memakai `reset_token` yang valid.
  - Respons generik untuk mencegah user enumeration.
  - Rate limit terpisah untuk forgot-password, verify-otp, dan reset-password.
- **RBAC (Role & Permission)**
  - Role statis berbasis konfigurasi: `superadmin` dan `user`.
  - Permission statis: `users.view`, `users.create`, `users.update`, `users.delete`, `ads.view`, `ads.create`, `ads.update`, `ads.delete`, `roles.view`, `permissions.view`.
  - `superadmin` memiliki semua permission (`*`); `user` biasa tidak memiliki permission admin.
  - Endpoint daftar role, detail role, dan daftar permission.
- **Manajemen User**
  - CRUD lengkap: list (pagination), detail, buat, ubah, hapus.
  - Setiap aksi dilindungi permission masing-masing.
  - User tidak dapat menghapus akunnya sendiri.
  - Validasi email unik dan role valid (`superadmin` / `user`).
- **Manajemen Iklan (Banner Carousel Mobile App)**
  - CRUD iklan dengan permission `ads.*`.
  - **Upload gambar file** (`multipart/form-data`): jpg, jpeg, png, webp, maks 2 MB.
  - Gambar disimpan di storage publik dan dikembalikan sebagai URL lengkap siap pakai.
  - Gambar lama otomatis dihapus saat diganti atau saat iklan dihapus.
  - Field: `category`, `title`, `summary`, `image`, `link` (opsional), `is_active`.
  - Tanpa jadwal mulai/berakhir dan tanpa urutan manual; urutan berdasarkan `id`.
  - Endpoint publik `GET /api/ads/active` untuk mobile app (hanya iklan aktif).
  - Field `date` berformat seperti carousel mobile (`"Hari ini"`, `"31 Des 2027"`).
  - Pencarian (`search` di title/category/summary) dan filter `is_active` untuk admin.
  - Seeder membuat 4 banner contoh otomatis di storage.
- **Dokumentasi API**
  - Swagger UI interaktif di `/api/documentation`.
  - Koleksi Postman siap import di `dokumentasi/postman_collection.json`.
- **Testing**
  - Feature test PHPUnit untuk health, login, user management, RBAC, password reset OTP, dan manajemen iklan.

## Teknologi

- PHP 8.3
- Laravel 13
- Laravel Sanctum 4
- MySQL
- `darkaonline/l5-swagger` 12 (OpenAPI/Swagger)
- Gmail SMTP untuk pengiriman OTP
- PHPUnit 12, Laravel Pint, Laravel Boost

## Persyaratan

- PHP 8.3+ dengan ekstensi `gd`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`
- Composer
- MySQL
- Akun Gmail dengan App Password (untuk fitur OTP)

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database dan email di `.env`:

```env
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=khusus_api
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-email@gmail.com
MAIL_PASSWORD=your-16-char-app-password
MAIL_FROM_ADDRESS="your-email@gmail.com"
```

Lalu jalankan migrasi, seeder, dan symlink storage:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan l5-swagger:generate
```

Jalankan server:

```bash
php artisan serve
```

Atau gunakan composer script:

```bash
composer run dev
```

## Akun Hasil Seeder

| Role | Email | Password |
|---|---|---|
| `superadmin` | `test@example.com` | `password` |
| `user` (9 akun acak) | lihat output seeder | `password` |

## Endpoint API

### Publik

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/` | Halaman status server |
| GET | `/api/health` | Health check JSON |
| POST | `/api/login` | Login, dapat Bearer token |
| POST | `/api/forgot-password` | Kirim OTP ke email |
| POST | `/api/verify-otp` | Verifikasi OTP, dapat `reset_token` |
| POST | `/api/reset-password` | Reset password dengan `reset_token` |
| GET | `/api/ads/active` | Iklan aktif untuk mobile app |

### Perlu Bearer Token

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/api/user` | – (user login) |
| GET | `/api/users` | `users.view` |
| POST | `/api/users` | `users.create` |
| GET | `/api/users/{user}` | `users.view` |
| PUT/PATCH | `/api/users/{user}` | `users.update` |
| DELETE | `/api/users/{user}` | `users.delete` |
| GET | `/api/ads` | `ads.view` |
| POST | `/api/ads` | `ads.create` |
| GET | `/api/ads/{ad}` | `ads.view` |
| PUT/PATCH/POST (`_method`) | `/api/ads/{ad}` | `ads.update` |
| DELETE | `/api/ads/{ad}` | `ads.delete` |
| GET | `/api/roles` | `roles.view` |
| GET | `/api/roles/{role}` | `roles.view` |
| GET | `/api/permissions` | `permissions.view` |

## Catatan Penggunaan Iklan

- **Create iklan**: `POST /api/ads` dengan `multipart/form-data`, field `image` berupa file gambar.
- **Update gambar**: `POST /api/ads/{ad}` dengan field `_method=PATCH` (atau `PUT`) dan `image` file baru. Jika tidak mengganti gambar, update JSON biasa dengan `PATCH`/`PUT` juga didukung.
- **Mobile app**: panggil `GET /api/ads/active`. Field `image` sudah berupa URL lengkap mengikuti host request, sehingga bisa langsung dipakai sebagai source gambar. Pastikan `EXPO_PUBLIC_API_URL` di mobile app mengarah ke alamat IP server yang dapat dijangkau perangkat.
- **Repo frontend**: [Masmas99/mobile-app-template](https://github.com/Masmas99/mobile-app-template).

## Dokumentasi API

- **Swagger UI**: `http://localhost:8000/api/documentation`
- **Postman Collection**: import file `dokumentasi/postman_collection.json`, lalu sesuaikan variable `base_url` dan jalankan request Login untuk mengisi variable `token`.

## Testing

```bash
php artisan test --compact
```

Format kode:

```bash
vendor/bin/pint --dirty --format agent
```

## Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE) — © 2027 Masmas99.
