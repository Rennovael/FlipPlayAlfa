# FlipPlay - Demo Modul 6

Frontend statis FlipPlay terhubung ke REST API Laravel pada root repository. Halaman utama mengambil katalog dari API, menyediakan register dan login JWT, membatasi Creator Studio berdasarkan role, serta mendukung tambah, edit, hapus, dan upload cover.

## Teknologi

- HTML, CSS, dan JavaScript murni untuk frontend.
- Laravel REST API, JWT, dan SQLite/MySQL untuk backend.
- FormData untuk upload cover.

## Menjalankan demo lokal

### 1. Jalankan backend

Buka terminal pertama di root repository (folder yang berisi `artisan`):

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8097
```

Server API harus tetap berjalan selama demo. Jika project belum memiliki key Laravel dan secret JWT, siapkan sekali dengan `php artisan key:generate`, publish config JWT, lalu `php artisan jwt:secret` seperti petunjuk di README backend.

### 2. Jalankan frontend

Buka `index.html` dengan ekstensi **Live Server** di VS Code. Origin yang umum adalah `http://127.0.0.1:5500` atau `http://localhost:5500`.

Frontend memakai satu konfigurasi base URL di `js/config.js`:

```js
window.FLIPPLAY_CONFIG = Object.freeze({
  apiBaseUrl: 'http://127.0.0.1:8097'
});
```

Jika frontend memakai port lain, tambahkan origin tersebut ke `CORS_ALLOWED_ORIGINS` di `.env`, lalu jalankan `php artisan config:clear`.

## Akun demo

| Role | Email | Password |
| --- | --- | --- |
| user | `demo@flipplay.test` | `password` |
| creator | `creator@flipplay.test` | `password` |

Form register membuat akun role `user`. Untuk demo Creator Studio, login dengan akun creator seeder.

## Alur demo Modul 6

1. Buka beranda; katalog dimuat dari `GET /api/media` dan menampilkan status loading atau pesan error.
2. Register akun baru atau login. JWT dan profil role disimpan di `localStorage`.
3. Login sebagai user: katalog tersedia, tetapi menu Creator Studio disembunyikan. Akses langsung ke hash Creator Studio diarahkan kembali dan diberi pesan.
4. Logout, lalu login sebagai creator. Menu dan halaman Creator Studio tampil.
5. Tambahkan konten; input cover dikirim melalui `FormData`. Error validasi `422` ditampilkan per field.
6. Edit atau hapus konten melalui tombol di kartu/list Creator Studio. Hapus meminta konfirmasi.
7. Cover yang sudah disimpan ditampilkan melalui URL dari API.
8. Logout memanggil endpoint API dan menghapus token dari browser. Token kedaluwarsa yang menghasilkan `401` membuka form login dengan pesan sesi berakhir.

## Request API terpusat

`js/flipplay-demo.js` mengirim request lewat satu fungsi `apiFetch`. Fungsi ini memakai base URL terpusat, menambahkan Bearer token untuk route protected, membaca respons/error JSON, dan menangani `401` secara global. Saat body berupa `FormData`, browser mengisi header multipart beserta boundary secara otomatis; frontend tidak mengatur `Content-Type` secara manual.

Dokumentasi lengkap method, endpoint, auth, role, dan deskripsi ada di [API.md](../API.md). Koleksi pengujian ada di `../postman/FlipPlay_Modul5_Demo.postman_collection.json`.

## Struktur penting

- `index.html`: halaman katalog, form auth, dan Creator Studio.
- `js/config.js`: base URL API.
- `js/flipplay-demo.js`: alur autentikasi dan integrasi API.
- `css/style.css`: tampilan frontend dan komponen demo Modul 6.
- `..`: Laravel backend Modul 5.
- `index.php`: demo OOP PHP yang sudah ada sebelum integrasi API.
