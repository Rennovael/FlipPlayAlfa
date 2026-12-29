# FlipPlay API

Base URL lokal: `http://127.0.0.1:8097`
Semua route mengembalikan JSON kecuali endpoint cover yang mengirim file gambar. Kirim `Accept: application/json`. Untuk route berlabel Bearer, kirim `Authorization: Bearer <access_token>`.

## Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
| --- | --- | --- | --- | --- |
| POST | `/api/auth/register` | Tidak | Publik | Membuat akun role user dan mengembalikan JWT. |
| POST | `/api/auth/login` | Tidak | Publik | Login, mengembalikan `access_token`, tipe token, dan profil. |
| GET | `/api/media` | Tidak | Publik | Mengambil katalog; mendukung query opsional `search` dan `category`. |
| GET | `/api/media/{media}` | Tidak | Publik | Mengambil detail media. |
| GET | `/api/media/{media}/cover` | Tidak | Publik | Menampilkan file cover yang telah diunggah. |
| GET | `/api/me` | Bearer | User/creator | Mengambil profil dan role akun aktif. |
| POST | `/api/auth/logout` | Bearer | User/creator | Membatalkan token aktif. |
| GET | `/api/creator/studio/media` | Bearer | Creator | Mengambil media untuk Creator Studio. |
| POST | `/api/creator/studio/media` | Bearer | Creator | Membuat konten; menerima JSON atau multipart dengan cover opsional. |
| GET | `/api/creator/studio/media/{media}` | Bearer | Creator | Mengambil detail konten di Creator Studio. |
| PATCH | `/api/creator/studio/media/{media}` | Bearer | Creator | Memperbarui data konten. Untuk upload multipart, kirim POST dengan `_method=PATCH`. |
| DELETE | `/api/creator/studio/media/{media}` | Bearer | Creator | Menghapus konten dan file cover terkait. |
| POST | `/api/creator/studio/media/{media}/cover` | Bearer | Creator | Mengunggah atau mengganti cover. Field file: `cover`. |
| GET | `/api/users/{user}/collection` | Bearer pemilik | User/creator | Melihat koleksi milik akun yang sedang login. |
| POST | `/api/users/{user}/collection/{media}` | Bearer pemilik | User/creator | Menambahkan media ke koleksi akun. |
| DELETE | `/api/users/{user}/collection/{media}` | Bearer pemilik | User/creator | Melepas media dari koleksi akun. |

## Data konten

Field wajib untuk tambah konten: `title`, `category`, `genre`, `synopsis`, dan `release_year`. Kategori yang diterima: `Anime`, `Manga`, `Drama`, dan `Light Novel`. Cover opsional saat membuat atau mengedit konten: JPG, JPEG, PNG, atau WEBP, maksimal 2 MB.

Response media menyediakan `id`, `title`, `category`, `genre`, `synopsis`, `release_year`, `cover_path`, dan `cover_url`. Response register/login menyediakan `data` berisi profil pengguna, `access_token`, `token_type`, dan `expires_in`.

## Status yang umum

- `200`: request berhasil.
- `201`: akun atau media berhasil dibuat.
- `204`: media berhasil dihapus.
- `401`: token tidak ada, tidak valid, kedaluwarsa, atau telah logout.
- `403`: role bukan creator atau akun bukan pemilik koleksi.
- `404`: media atau cover tidak ditemukan.
- `422`: validasi gagal; properti `errors` memuat pesan per field.

## Postman

Import `postman/FlipPlay_Modul5_Demo.postman_collection.json`. Koleksi itu menguji endpoint Modul 5 yang digunakan demo frontend Modul 6.
