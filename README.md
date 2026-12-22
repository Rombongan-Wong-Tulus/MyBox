<p align="center">
  <img src="docs/assets/banner.svg" alt="MyBox: inventaris barang pribadi dengan QR Code" width="100%">
</p>

<p align="center">
  <a href="#"><img alt="Status" src="https://img.shields.io/badge/status-in%20development-orange"></a>
  <a href="#"><img alt="Laravel" src="https://img.shields.io/badge/Laravel-REST%20API-FF2D20?logo=laravel&logoColor=white"></a>
  <a href="#"><img alt="Sanctum" src="https://img.shields.io/badge/Auth-Laravel%20Sanctum-FF2D20?logo=laravel&logoColor=white"></a>
  <a href="#"><img alt="JavaScript" src="https://img.shields.io/badge/Frontend-JavaScript%20(Fetch%20API)-F7DF1E?logo=javascript&logoColor=black"></a>
  <a href="#lisensi"><img alt="License" src="https://img.shields.io/badge/license-TBD-lightgrey"></a>
  <!-- TODO: ganti <username>/<repo> lalu aktifkan badge CI jika memakai GitHub Actions
  <a href="https://github.com/<username>/<repo>/actions"><img alt="CI" src="https://github.com/<username>/<repo>/actions/workflows/ci.yml/badge.svg"></a>
  -->
</p>

<h1 align="center">MyBox</h1>

<p align="center">
  Aplikasi web inventaris barang pribadi dengan QR Code dan mode baca-saja (read-only) publik.<br>
  Pindai stikernya, langsung tahu isi dan lokasinya.
</p>

<p align="center">
  <a href="#demo-dan-tampilan">Demo</a> ·
  <a href="#arsitektur-sistem">Arsitektur</a> ·
  <a href="#dokumentasi-api">API</a> ·
  <a href="#memulai">Memulai</a> ·
  <a href="#tim">Tim</a>
</p>

---

## Daftar Isi

1. [Ringkasan](#ringkasan)
2. [Fitur](#fitur)
3. [Demo dan Tampilan](#demo-dan-tampilan)
4. [Arsitektur Sistem](#arsitektur-sistem)
5. [Teknologi](#teknologi)
6. [Model Data](#model-data)
7. [Dokumentasi API](#dokumentasi-api)
8. [Keamanan dan Privasi](#keamanan-dan-privasi)
9. [Memulai](#memulai)
10. [Struktur Proyek](#struktur-proyek)
11. [Pengujian](#pengujian)
12. [Alur Kerja Tim](#alur-kerja-tim)
13. [Roadmap](#roadmap)
14. [Tim](#tim)
15. [Pemecahan Masalah](#pemecahan-masalah)
16. [Lisensi](#lisensi)

---

## Ringkasan

**Masalah.** Barang pribadi tersebar di banyak tempat (lemari, laci, kardus). Saat dibutuhkan, sulit mengingat apa saja isi sebuah kotak dan di mana sebuah barang disimpan.

**Solusi.** MyBox memungkinkan pemilik mencatat barang dan lokasi penyimpanannya, lalu mencetak **QR Code** untuk ditempel pada barang atau kontainer. Siapa pun yang memindai QR dapat melihat informasi barang dalam mode baca-saja, kecuali pemilik menandainya sebagai **privat**.

| Pengguna | Kebutuhan | Yang didapat dari MyBox |
|---|---|---|
| Pemilik | Mencatat dan menemukan barang | CRUD barang/lokasi, pencarian, filter, paginasi, cetak label QR |
| Pemindai (tanpa akun) | Melihat isi kotak atau info barang | Halaman publik baca-saja hasil scan QR |
| Pemilik (privasi) | Membatasi data tertentu | Toggle publik/privat per barang dan lokasi |

## Fitur

**Fitur inti (MVP)**

- [x] Registrasi, login, dan logout dengan Laravel Sanctum
- [x] CRUD lokasi/kontainer penyimpanan
- [x] CRUD barang asinkron (tanpa reload) dengan pencarian, filter kategori/lokasi, dan paginasi
- [x] QR Code otomatis per barang dan lokasi (`qr_code_token` UUID), lengkap dengan cetak label stiker
- [x] Scan QR lewat kamera di web (html5-qrcode) dan halaman detail publik baca-saja
- [x] State antarmuka: loading, error/validasi (422, 403, 404), dan empty state

**Fitur tambahan**

- [x] Toggle privasi (`is_public`); QR privat mengembalikan `403 Forbidden`
- [x] Riwayat aktivitas (`item_logs`) saat barang dipindahkan atau dipinjamkan

<!-- TODO: ubah centang sesuai status pengerjaan yang sebenarnya -->

## Demo dan Tampilan

<!-- TODO: isi dengan tautan demo dan tangkapan layar asli. Simpan gambar di docs/screenshots/ -->

**Demo langsung:** `https://<domain-demo>` &nbsp;|&nbsp; **Video demo:** `https://<link-video>`

| Dashboard | Form Barang | Label QR |
|---|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) | ![Form barang](docs/screenshots/item-form.png) | ![Label QR](docs/screenshots/qr-label.png) |

| Scan QR | Halaman Publik | Akses Privat (403) |
|---|---|---|
| ![Scan QR](docs/screenshots/scan.png) | ![Halaman publik](docs/screenshots/public-view.png) | ![Akses privat](docs/screenshots/private-403.png) |

| Tampilan Mobile | Empty State | Error Validasi (422) |
|---|---|---|
| ![Mobile](docs/screenshots/mobile.png) | ![Empty state](docs/screenshots/empty-state.png) | ![Validasi](docs/screenshots/validation.png) |

## Arsitektur Sistem

MyBox memakai arsitektur **client-server** dengan pemisahan tegas: frontend sebagai API client dan Laravel sebagai backend REST API yang stateless.

### Gambaran Umum

```mermaid
flowchart LR
    subgraph Client["Klien (Browser / Smartphone)"]
        UI["Frontend UI<br/>(JavaScript, Fetch API)"]
        SCAN["Scanner<br/>(html5-qrcode)"]
    end

    subgraph Server["Backend (Laravel)"]
        ROUTE["routes/api.php"]
        MW["Middleware<br/>auth:sanctum"]
        CTRL["Controllers"]
        REQ["Form Requests<br/>(validasi 422)"]
        MODEL["Eloquent Models"]
    end

    DB[("Database")]
    QRAPI["QRServer API<br/>(gambar QR)"]

    UI -- "JSON + Bearer token" --> ROUTE
    SCAN -- "token hasil scan" --> ROUTE
    ROUTE --> MW --> CTRL
    ROUTE -- "endpoint publik" --> CTRL
    CTRL --> REQ
    CTRL --> MODEL --> DB
    UI -- "membuat gambar QR" --> QRAPI
```

### Alur Scan QR (Publik)

```mermaid
sequenceDiagram
    actor P as Pemindai
    participant F as Frontend
    participant A as Laravel API
    participant D as Database

    P->>F: Pindai QR (kamera)
    F->>A: GET /api/public/items/{qr_code_token}
    A->>D: Cari item berdasarkan token
    alt Token tidak ditemukan
        A-->>F: 404 Not Found
        F-->>P: Pesan "Data tidak ditemukan"
    else is_public = false
        A-->>F: 403 Forbidden
        F-->>P: Minta login sebagai pemilik
    else is_public = true
        A-->>F: 200 OK (data baca-saja)
        F-->>P: Halaman detail tanpa tombol edit/hapus
    end
```

### Alur Autentikasi Pemilik

```mermaid
sequenceDiagram
    actor U as Pemilik
    participant F as Frontend
    participant A as Laravel API (Sanctum)

    U->>F: Isi email dan password
    F->>A: POST /api/login
    A-->>F: 200 OK + token
    F->>F: Simpan token
    U->>F: Kelola barang
    F->>A: Request + Authorization: Bearer token
    A-->>F: 200/201 (data milik user)
    U->>F: Logout
    F->>A: POST /api/logout
    A-->>F: 200 OK (token dihapus)
```

### Keputusan Desain

| Keputusan | Alasan |
|---|---|
| API stateless dengan token Sanctum | Frontend terpisah dari backend; mudah diuji lewat Postman |
| `qr_code_token` berupa UUID, bukan ID berurutan | Token tidak dapat ditebak sehingga data tidak mudah dienumerasi |
| Endpoint publik dipisah di prefix `/api/public/` | Kebijakan akses publik dan pemilik tidak tercampur |
| Validasi lewat Form Request | Aturan validasi terpusat dan menghasilkan respons 422 yang konsisten |
| Gambar QR dibuat dari API eksternal atau library frontend | Backend tidak perlu menyimpan atau membuat gambar |

> **Rekomendasi:** isi QR sebaiknya berupa URL lengkap ke frontend (misalnya `https://<domain>/scan/<token>`), agar kamera bawaan smartphone langsung membuka halaman yang tepat. <!-- TODO: konfirmasi dengan implementasi tim -->

## Teknologi

| Lapisan | Teknologi | Fungsi |
|---|---|---|
| Backend | Laravel | REST API, Eloquent ORM, migration, seeder |
| Autentikasi | Laravel Sanctum | Token API untuk pemilik |
| Database | <!-- TODO: MySQL / PostgreSQL / SQLite --> | Penyimpanan data |
| Frontend | HTML, CSS, JavaScript (Fetch API) | UI dan komunikasi asinkron dengan API |
| Pemindaian QR | html5-qrcode | Scan lewat kamera di browser |
| Pembuatan QR | QRServer API | Gambar QR dari token |
| Pengujian API | Postman / Thunder Client | Uji endpoint |
| Kolaborasi | GitHub (Issues, Projects, PR) | Manajemen tugas dan code review |

## Model Data

```mermaid
erDiagram
    USERS ||--o{ LOCATIONS : memiliki
    USERS ||--o{ ITEMS : memiliki
    CATEGORIES ||--o{ ITEMS : mengelompokkan
    LOCATIONS ||--o{ ITEMS : menyimpan
    ITEMS ||--o{ ITEM_LOGS : mencatat

    USERS {
        bigint id PK
        string name
        string email
        string password
        timestamp created_at
    }
    CATEGORIES {
        bigint id PK
        string name
        string slug
    }
    LOCATIONS {
        bigint id PK
        bigint user_id FK
        string name
        text description
        uuid qr_code_token
        boolean is_public
    }
    ITEMS {
        bigint id PK
        bigint user_id FK
        bigint location_id FK
        bigint category_id FK
        string name
        int quantity
        enum status
        text description
        string image_url
        uuid qr_code_token
        boolean is_public
    }
    ITEM_LOGS {
        bigint id PK
        bigint item_id FK
        string action
        text note
        timestamp created_at
    }
```

**Catatan skema**

- `items.status` bernilai: `Tersedia`, `Dipinjam`, `Rusak`, `Hilang`.
- `qr_code_token` pada `items` dan `locations` bersifat unik.
- `item_logs` bersifat opsional dan mencatat perpindahan lokasi atau peminjaman.

## Dokumentasi API

**Base URL:** `http://127.0.0.1:8000/api` &nbsp;|&nbsp; **Format:** JSON &nbsp;|&nbsp; **Auth:** Bearer token (Sanctum)

Header untuk endpoint pemilik:

```http
Authorization: Bearer <token>
Accept: application/json
Content-Type: application/json
```

### Kode Status

| Kode | Arti | Kapan terjadi |
|---|---|---|
| 200 | OK | Permintaan berhasil |
| 201 | Created | Data baru berhasil dibuat |
| 401 | Unauthorized | Token tidak ada atau tidak valid |
| 403 | Forbidden | Data privat atau bukan milik user |
| 404 | Not Found | Data atau token QR tidak ditemukan |
| 422 | Unprocessable Entity | Validasi gagal |

### Endpoint

| Method | Endpoint | Akses | Deskripsi |
|---|---|---|---|
| POST | `/register` | Publik | Registrasi pemilik |
| POST | `/login` | Publik | Login dan penerbitan token |
| POST | `/logout` | Pemilik | Menghapus token aktif |
| GET | `/items` | Pemilik | Daftar barang. Query: `search`, `location_id`, `category_id`, `page` |
| POST | `/items` | Pemilik | Tambah barang (otomatis membuat `qr_code_token`) |
| PUT / PATCH | `/items/{id}` | Pemilik | Ubah detail, lokasi, atau `is_public` |
| DELETE | `/items/{id}` | Pemilik | Hapus barang |
| GET | `/locations` | Pemilik | Daftar lokasi |
| POST | `/locations` | Pemilik | Tambah lokasi |
| GET | `/public/items/{qr_code_token}` | Publik | Detail barang hasil scan (403 jika privat) |
| GET | `/public/locations/{qr_code_token}` | Publik | Detail lokasi beserta daftar barangnya |

<!-- TODO: tambahkan GET /categories, PUT/DELETE /locations/{id}, GET /items/{id} jika diimplementasikan -->

### Contoh Penggunaan

<details>
<summary><b>Login</b></summary>

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"user@example.com","password":"password"}'
```

<!-- TODO: sesuaikan bentuk respons dengan implementasi -->
```json
{
  "success": true,
  "message": "Login berhasil",
  "data": { "token": "1|abcdef...", "user": { "id": 1, "name": "Contoh" } }
}
```
</details>

<details>
<summary><b>Tambah barang</b></summary>

```bash
curl -X POST http://127.0.0.1:8000/api/items \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Kabel HDMI",
    "location_id": 1,
    "category_id": 2,
    "quantity": 2,
    "status": "Tersedia",
    "is_public": true
  }'
```

```json
{
  "success": true,
  "message": "Barang berhasil ditambahkan",
  "data": {
    "id": 10,
    "name": "Kabel HDMI",
    "qr_code_token": "b3f1c9de-5a52-4c1e-9a0e-2f6d7c8e1a11"
  }
}
```
</details>

<details>
<summary><b>Scan barang publik</b></summary>

```bash
curl http://127.0.0.1:8000/api/public/items/b3f1c9de-5a52-4c1e-9a0e-2f6d7c8e1a11 \
  -H "Accept: application/json"
```
</details>

<details>
<summary><b>Contoh error</b></summary>

**422: validasi gagal**

```json
{
  "success": false,
  "message": "Data yang dikirim tidak valid",
  "errors": { "name": ["Nama barang wajib diisi."] }
}
```

**403: barang privat**

```json
{
  "success": false,
  "message": "Barang ini bersifat privat. Silakan login sebagai pemilik."
}
```

**404: token tidak ditemukan**

```json
{
  "success": false,
  "message": "Data tidak ditemukan."
}
```
</details>

<!-- TODO: tambahkan koleksi Postman, misalnya docs/MyBox.postman_collection.json, lalu tautkan di sini -->

## Keamanan dan Privasi

| Aspek | Penanganan |
|---|---|
| Autentikasi | Token Laravel Sanctum; logout menghapus token aktif |
| Otorisasi | Pemilik hanya dapat mengubah atau menghapus data miliknya sendiri |
| Privasi QR | Kolom `is_public`; data privat dijawab dengan `403 Forbidden` |
| Token QR | UUID acak, tidak berurutan sehingga sulit ditebak |
| Validasi input | Form Request dengan respons `422` yang konsisten |
| Akses publik | Hanya endpoint `GET` baca-saja di bawah `/api/public/` |
| Rahasia | Kredensial disimpan di `.env` yang tidak masuk repositori |

**Saran penguatan (opsional):** pembatasan laju (rate limiting) pada endpoint login dan endpoint publik, serta pembatasan tipe dan ukuran file untuk gambar barang.

## Memulai

### Prasyarat

<!-- TODO: sesuaikan dengan versi yang dipakai tim -->

- PHP >= 8.2 dan Composer
- Database (MySQL/MariaDB atau SQLite)
- Node.js dan npm (jika frontend memakai build tool)
- Git

### Instalasi

```bash
# 1. Clone
git clone https://github.com/<username>/<repo>.git
cd <repo>

# 2. Dependensi
composer install

# 3. Environment
cp .env.example .env
php artisan key:generate
```

Atur database di `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mybox
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 4. Migration dan seeder
php artisan migrate --seed

# 5. Jalankan
php artisan serve
```

Buka `http://127.0.0.1:8000`.

<!-- TODO: jika frontend dipisah, tambahkan langkah npm install dan npm run dev -->

### Akun Uji

| Peran | Email | Password |
|---|---|---|
| Pemilik | <!-- TODO --> | <!-- TODO --> |

### Variabel Environment

| Variabel | Deskripsi | Contoh |
|---|---|---|
| `APP_URL` | URL aplikasi | `http://127.0.0.1:8000` |
| `DB_*` | Koneksi database | lihat di atas |
| `SANCTUM_STATEFUL_DOMAINS` | Domain frontend (jika berbeda asal) | `localhost:5173` |
<!-- TODO: tambahkan variabel lain yang dipakai tim -->

## Struktur Proyek

<!-- TODO: sesuaikan dengan struktur repositori yang sebenarnya -->

```
.
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Items, Locations, Categories, Public QR
│   │   └── Requests/        # Form Request Validation
│   └── Models/              # User, Location, Category, Item, ItemLog
├── database/
│   ├── migrations/
│   └── seeders/
├── docs/
│   ├── assets/              # Banner dan aset dokumentasi
│   └── screenshots/         # Tangkapan layar untuk README
├── public/                  # Aset frontend
├── routes/
│   └── api.php
├── tests/
└── README.md
```

## Pengujian

```bash
php artisan test
```

**Daftar uji manual sebelum demo**

- [ ] Registrasi, login, dan logout berjalan; token dihapus setelah logout
- [ ] CRUD lokasi dan barang berjalan tanpa reload halaman
- [ ] Pencarian, filter kategori/lokasi, dan paginasi menghasilkan data yang benar
- [ ] Validasi menampilkan pesan 422 yang jelas di form
- [ ] QR barang dan lokasi tampil dan dapat dicetak sebagai stiker
- [ ] Scan QR publik menampilkan halaman baca-saja tanpa tombol edit/hapus
- [ ] Barang privat menampilkan 403 saat dipindai tanpa login
- [ ] Token QR yang salah menampilkan 404
- [ ] Loading dan empty state tampil dengan benar
- [ ] Tampilan responsif di mobile dan desktop
- [ ] Tidak ada error di browser console

## Alur Kerja Tim

### Strategi Branch

```mermaid
gitGraph
    commit id: "init"
    branch develop
    checkout develop
    commit id: "setup"
    branch feature/api-items
    checkout feature/api-items
    commit id: "feat: endpoint items"
    checkout develop
    merge feature/api-items id: "PR + review"
    branch feature/qr-scanner
    checkout feature/qr-scanner
    commit id: "feat: scan QR"
    checkout develop
    merge feature/qr-scanner id: "PR + review"
    checkout main
    merge develop id: "rilis demo"
```

| Branch | Fungsi |
|---|---|
| `main` | Versi stabil untuk demo/presentasi. Jangan push langsung |
| `develop` | Integrasi fitur dari seluruh anggota |
| `feature/<nama-fitur>` | Pengerjaan fitur, misalnya `feature/api-items` |

### Aturan Kerja

1. Setiap tugas dibuat sebagai **GitHub Issue** dan dipantau di papan **GitHub Projects** (To Do, In Progress, Review, Done).
2. Kerjakan di branch `feature/...`, lalu buka **Pull Request** ke `develop`.
3. Minimal **1 anggota lain** melakukan review sebelum merge.
4. Pull Request merujuk Issue terkait (contoh: `Closes #12`).

### Konvensi Commit

Format: `<tipe>: <deskripsi singkat>`

| Tipe | Penggunaan | Contoh |
|---|---|---|
| `feat` | Fitur baru | `feat: tambah endpoint public scan QR` |
| `fix` | Perbaikan bug | `fix: validasi upload gambar barang` |
| `docs` | Dokumentasi | `docs: update README endpoint API` |
| `refactor` | Perapian kode tanpa ubah perilaku | `refactor: pisahkan query filter items` |
| `test` | Pengujian | `test: tambah uji akses privat` |
| `chore` | Pekerjaan pendukung | `chore: update dependensi` |

### Definition of Done

- [ ] Fitur berjalan sesuai kriteria pada Issue
- [ ] Validasi dan penanganan error ditangani
- [ ] Tidak ada error di console atau log
- [ ] Sudah di-review minimal 1 anggota lain
- [ ] Dokumentasi (README/endpoint) diperbarui bila perlu

## Roadmap

| Tahap | Fokus | Hasil | Status |
|---|---|---|---|
| 1 | Perancangan dan setup repositori | PRD, ERD, repositori, Issues | ☐ |
| 2 | Implementasi backend API | Migration, model, seeder, auth, endpoint, uji Postman | ☐ |
| 3 | Frontend dan integrasi QR | UI responsif, CRUD asinkron, QR dan scanner | ☐ |
| 4 | Pengujian akhir dan dokumentasi | 0 error console, README lengkap, persiapan demo | ☐ |

<!-- TODO: centang tahap yang selesai -->

**Pengembangan lanjutan (di luar cakupan awal):** ekspor/impor data inventaris, pencarian lintas lokasi, notifikasi pengingat peminjaman, dan dukungan multi-bahasa.

## Tim

| Foto | Nama | Peran | Tanggung jawab |
| :---: | :--- | :--- | :--- |
| <img src="https://avatars.githubusercontent.com/u/182044117?v=4" width="60" style="border-radius: 50%;" alt="Figa Dafa"> | **Figa Dafa**<br>([@figadafa](https://github.com/figadafa)) | Backend Lead & Database | ERD, migration, model Eloquent, relasi, seeder, konfigurasi Sanctum |
| <img src="https://avatars.githubusercontent.com/u/182043996?v=4" width="60" style="border-radius: 50%;" alt="Dicky Novanda"> | **Dicky Novanda**<br>([@dickynovanda](https://github.com/dickynovanda)) | Backend API Engineer | Controller API, Form Request, otorisasi publik/privat, uji endpoint |
| <img src="https://avatars.githubusercontent.com/u/96976873?v=4" width="60" style="border-radius: 50%;" alt="Akbar Noviandi"> | **Akbar Noviandi**<br>([@akbarrt](https://github.com/akbarrt)) | Frontend Lead & UI/UX | UI responsif, modal form, state loading/empty/error |
| <img src="https://avatars.githubusercontent.com/u/97493070?v=4" width="60" style="border-radius: 50%;" alt="Rico Agista"> | **Rico Agista**<br>([@ricoagista](https://github.com/ricoagista)) | Frontend API, QR Integration & DevOps | Fetch API, QR generator, scan kamera, cetak stiker, deployment & konfigurasi server |

Mata kuliah **Pemrograman Web**, Semester Ganjil 2026/2027, **Kelas C**.  
**Universitas Muhammadiyah Malang**  
Dosen Pengampu: **Christian Sri Kusuma Aditya, S.Kom., M.Kom.**

## Pemecahan Masalah

| Gejala | Kemungkinan penyebab | Solusi |
|---|---|---|
| `401 Unauthorized` pada endpoint pemilik | Token hilang atau kedaluwarsa | Login ulang dan pastikan header `Authorization: Bearer <token>` terkirim |
| Respons berupa halaman HTML, bukan JSON | Header `Accept` tidak ada | Tambahkan `Accept: application/json` |
| Kamera scan tidak muncul | Browser memblokir kamera atau situs tidak memakai HTTPS | Izinkan akses kamera; gunakan HTTPS atau `localhost` |
| Gambar QR tidak tampil | QRServer API tidak dapat diakses | Periksa koneksi internet atau gunakan library QR di frontend |
| Error CORS di browser | Frontend berbeda asal dengan backend | Atur `config/cors.php` dan domain Sanctum |
| `migrate` gagal | Koneksi database di `.env` salah | Periksa `DB_*` lalu jalankan ulang `php artisan migrate:fresh --seed` |

## Lisensi

<!-- TODO: pilih lisensi (misalnya MIT) dan tambahkan berkas LICENSE, atau tulis bahwa proyek ini untuk keperluan akademik -->

---

<p align="center">Dibuat oleh tim MyBox untuk keperluan UAS Pemrograman Web.</p>
