# FlipPlay

FlipPlay adalah aplikasi katalog media untuk anime, manga, drama, dan light novel. Proyek ini menyediakan REST API Laravel serta halaman frontend yang memakai API tersebut. Pengguna dapat melihat katalog dan mengelola koleksi; creator mendapat Creator Studio untuk mengelola konten dan cover.

## Teknologi

- Backend: PHP 8.2 atau lebih baru, Laravel 12, JWT, dan SQLite.
- Frontend: HTML, CSS, dan JavaScript.
- Pengujian endpoint: Postman.

Database lokal memakai SQLite pada `database/database.sqlite`. Karena itu, database proyek ini tidak dibuka lewat phpMyAdmin.

## Instalasi dan konfigurasi

Pastikan PHP 8.2 atau lebih baru dan Composer sudah tersedia. Buka PowerShell di folder backend, yaitu folder yang berisi file `artisan`.

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
```

Untuk salinan proyek yang baru, siapkan key aplikasi dan konfigurasi JWT satu kali:

```powershell
php artisan key:generate
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```

Jangan jalankan ulang perintah pembuat key pada proyek yang sedang digunakan karena token yang sudah dibuat bisa tidak berlaku. Periksa `.env` dan pastikan konfigurasi dasarnya seperti berikut:

```dotenv
APP_URL=http://127.0.0.1:8097
DB_CONNECTION=sqlite
CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173,http://localhost:5500,http://127.0.0.1:5500
```

Laravel memakai `database/database.sqlite` secara default jika `DB_DATABASE` tidak diisi.

Lakukan migrasi dan isi data demo:

```powershell
php artisan migrate --seed
```

Seeder menyiapkan akun demo dan contoh media. Migrasi biasa tidak menghapus data yang sudah tersimpan.

## Menjalankan aplikasi

### Backend API

Buka terminal di folder backend yang berisi file `artisan`, lalu jalankan:

```powershell
php artisan serve --host=127.0.0.1 --port=8097
```

Alamat API: `http://127.0.0.1:8097/api`. Biarkan terminal ini tetap berjalan.

### Frontend

Frontend tersedia di folder `frontend/`. Buka folder tersebut di VS Code, klik kanan `index.html`, lalu pilih **Open with Live Server**. Pastikan `frontend/js/config.js` mengarah ke `http://127.0.0.1:8097`. Jika memakai port frontend selain `5500` atau `5173`, tambahkan origin itu ke `CORS_ALLOWED_ORIGINS`, lalu jalankan `php artisan config:clear` di terminal API.

## Fitur dan cara penggunaan

| Fitur | Cara menggunakan |
| --- | --- |
| Katalog dan pencarian | Buka halaman utama untuk melihat media. Cari berdasarkan judul atau kategori; API publiknya `GET /api/media?search=judul` dan `GET /api/media?category=Anime`. Detail media tersedia di `GET /api/media/{id}`. |
| Register dan login JWT | Daftar lewat form register atau `POST /api/auth/register`, lalu login melalui form atau `POST /api/auth/login`. Login menghasilkan access token. Register membuat role `user`. |
| Akses berdasarkan role | User dapat melihat katalog dan mengelola koleksi miliknya. Creator dapat membuka Creator Studio. Endpoint yang memerlukan login memakai header `Authorization: Bearer <token>`; akses tanpa token ditolak `401`, dan role yang tidak sesuai ditolak `403`. |
| Creator Studio dan CRUD media | Login dengan akun creator, buka Creator Studio, lalu tambah, lihat, edit, atau hapus media. Endpoint backend memakai `/api/creator/studio/media` dengan method `GET`, `POST`, `PATCH`, dan `DELETE`. |
| Upload cover | Saat membuat atau mengedit media, pilih file JPG, JPEG, PNG, atau WEBP maksimal 2 MB. Untuk endpoint upload khusus, kirim `POST /api/creator/studio/media/{id}/cover` sebagai `multipart/form-data` dengan key `cover`. |
| Koleksi pengguna | Saat login, tambahkan media ke koleksi atau lepaskan dari koleksi. Endpoint-nya `POST` dan `DELETE /api/users/{user}/collection/{media}`; daftar koleksi ada di `GET /api/users/{user}/collection`. |
| Validasi dan respons error | Form menampilkan pesan validasi. API mengembalikan `422` untuk input tidak valid, `401` untuk autentikasi gagal, `403` untuk role/akses yang tidak sesuai, dan `404` untuk data yang tidak ditemukan. |
| Pengujian Postman | Import `postman/FlipPlay_Modul5_Demo.postman_collection.json`, jalankan request sesuai urutannya, dan pilih file gambar pada request upload cover. Postman menyimpan token login untuk request yang memerlukan Bearer token. |

## Akun demo

| Role | Email | Password |
| --- | --- | --- |
| User | `demo@flipplay.test` | `password` |
| Creator | `creator@flipplay.test` | `password` |

## Dokumentasi tambahan

- Daftar endpoint dan status respons: [`API.md`](API.md).
- Panduan frontend dan alur demo: [`frontend/README.md`](frontend/README.md).
