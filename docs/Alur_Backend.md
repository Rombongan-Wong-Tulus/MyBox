# MyBox - Alur Backend

## Gambaran alur web

MyBox menjadi sistem inventaris aset per divisi. Super Admin mencetak stiker QR kosong dalam batch (misalnya 1.000), lalu stiker ditempel dan diisi data barang saat pertama kali dipindai. Dokumen ini mengikuti spesifikasi terbaru dan soal UAS.

```mermaid
stateDiagram-v2
    [*] --> UNCLAIMED: Super Admin generate batch
    UNCLAIMED --> ACTIVE: klaim
    ACTIVE --> UNCLAIMED: unclaim (Super Admin)
    ACTIVE --> REVOKED: hapus barang / ganti stiker
    UNCLAIMED --> REVOKED: revoke (Super Admin)
```

Unclaim dan revoke hanya oleh Super Admin. Semua perubahan masuk audit log.

**Saat QR dipindai** (URL di stiker: `/q/{token}`):

| Kondisi QR | Publik (tanpa login) | Pengguna login |
| --- | --- | --- |
| UNCLAIMED | Pesan netral “QR belum tersedia” | Form klaim dan isi data |
| ACTIVE | Halaman baca-saja, field aman saja | Detail dan aksi sesuai peran |
| REVOKED | Pesan netral yang sama | Info QR nonaktif |
| Token tidak dikenal | 404 | 404 |

## Peran dan hak akses

| Aksi | Super Admin | Admin | User | Publik |
| --- | --- | --- | --- | --- |
| Lihat daftar dan detail barang | Semua divisi | Divisinya | Divisinya | Tidak |
| Halaman publik hasil scan | Ya | Ya | Ya | Ya |
| Klaim QR dan tambah barang | Semua divisi | Divisinya | Divisinya | Tidak |
| Ubah dan hapus barang | Semua | Divisinya | Miliknya, di divisinya | Tidak |
| Riwayat audit barang | Semua | Divisinya | Divisinya | Tidak |
| Audit log global | Ya | Tidak | Tidak | Tidak |
| Daftarkan akun Admin | Ya | Tidak | Tidak | Tidak |
| Daftarkan akun User | Ya | Di divisinya | Tidak | Tidak |
| Pindahkan User ke divisi lain | Ya | User di divisinya | Tidak | Tidak |
| Pindahkan Admin, ubah peran | Ya | Tidak | Tidak | Tidak |
| Pindah divisi barang, ganti QR, unclaim, revoke | Ya | Tidak | Tidak | Tidak |
| Kelola divisi dan batch QR | Ya | Tidak | Tidak | Tidak |

**Kasus tepi**

- Admin atau User tanpa `division_id` ditolak di semua data divisi.
- User tidak bisa memilih atau mengubah divisinya sendiri.
- Admin hanya bisa memindahkan User dari divisinya; setelah dipindah, User itu di luar kewenangannya.
- User yang pindah divisi tidak bisa lagi mengubah barang lamanya, dan barang itu tetap di divisi asal.
- Pengguna login yang memindai barang divisi lain hanya melihat halaman publik.
- `created_by` diisi server. `division_id` barang juga diisi server; hanya Super Admin yang boleh memilihnya.
- Super Admin terakhir tidak boleh dihapus atau diturunkan perannya.

## Alur per fitur backend

Urutan request: **route → auth:sanctum → Form Request (422) → Policy (403) → Controller → Model → API Resource**.

**Pendaftaran akun (tidak ada registrasi terbuka)**

1. Super Admin membuat divisi, lalu mendaftarkan akun Admin untuk tiap divisi.
2. Admin mendaftarkan akun User. Server mengisi `role = USER` dan `division_id` dari divisi Admin, bukan dari input.
3. User login dengan akun itu dan tidak bisa mengubah divisi atau perannya.

**Pindah divisi User**

1. Admin divisi asal atau Super Admin mengirim divisi tujuan.
2. Policy memastikan targetnya ber-role User dan, untuk Admin, berasal dari divisinya.
3. Server mengubah `division_id` dan menulis audit `DIVISION_CHANGE`.

**Login:** `POST /login` memberi token, `POST /logout` menghapusnya.

**Generate batch**

1. Super Admin mengirim jumlah (1–1.000).
2. Server membuat token acak (`Str::random(32)`) berstatus UNCLAIMED dalam satu transaksi.
3. Frontend menampilkan grid label A4 (4 × 6, 42 halaman untuk 1.000 kode), lalu dicetak atau disimpan sebagai PDF.

**Klaim QR (aman dari rebutan)**

1. Scan membuka form di HP; kirim `POST /q/{token}/claim`.
2. Dalam transaksi, kunci baris QR dengan `lockForUpdate()`.
3. Jika status bukan UNCLAIMED, balas 409 dan data yang sudah ada tidak tertimpa.
4. Buat barang, ubah QR menjadi ACTIVE, isi `claimed_by` dan `claimed_at`, tulis audit `CLAIM`.
5. Unique index pada `items.qr_code_id` menjadi pengaman kedua.

**Hapus, unclaim, ganti stiker**

- Hapus barang: soft delete, QR menjadi REVOKED agar stiker lama tidak terpakai ulang.
- Unclaim: barang diarsipkan, `qr_code_id` dikosongkan, QR kembali UNCLAIMED.
- Ganti stiker: barang pindah ke QR kosong, QR lama menjadi REVOKED.

## Skema database

| Tabel | Kolom utama | Aturan |
| --- | --- | --- |
| `divisions` | name, code | code unik |
| `users` | name, email, password, role, division\_id | role: SUPER\_ADMIN, ADMIN, USER; division\_id boleh null untuk Super Admin |
| `qr_codes` | token, batch\_code, status, claimed\_by, claimed\_at | token unik |
| `items` | qr\_code\_id, division\_id, created\_by, code, name, category, condition, location, description, image\_url, public\_fields\_config, updated\_at, deleted\_at | qr\_code\_id unik, boleh null; code unik |
| `audit_logs` | actor\_user\_id, action, target\_type, target\_id, before\_json, after\_json, created\_at | hanya ditambah, tidak diubah |

Relasi: divisi punya banyak user dan barang; satu QR punya paling banyak satu barang; user membuat banyak barang. Kolom `code`, `password`, `deleted_at`, serta aksi audit `REVOKE` dan `DIVISION_CHANGE` adalah tambahan di luar spesifikasi.

## Endpoint dan validasi

Semua di bawah prefix `/api`.

| Endpoint | Akses | Validasi dan catatan |
| --- | --- | --- |
| `POST /login`, `POST /logout`, `GET /me` | Publik / login | email, password; rate limit |
| `GET /q/{token}` | Publik, token opsional | respons menyesuaikan status dan peran |
| `POST /q/{token}/claim` | Login | name, category, condition wajib; foto maks. 2 MB; 409 jika sudah diklaim |
| `GET /items` | Login | search, filter category/condition/division, page; dibatasi divisi |
| `GET, PATCH, DELETE /items/{id}` | Policy | 403 jika di luar hak |
| `GET /items/{id}/history` | Policy | riwayat audit barang |
| `POST /items/{id}/move`, `/reassign` | Super Admin | divisi tujuan ada; QR tujuan UNCLAIMED |
| `POST /qr-codes/{id}/unclaim`, `/revoke` | Super Admin | status asal harus sesuai |
| `GET, POST /qr-batches`, `GET /qr-batches/{code}` | Super Admin | quantity 1–1000 |
| CRUD `/divisions` | Super Admin | code unik |
| `GET, POST, PATCH /users` | Super Admin, Admin | Admin: hanya User di divisinya; email unik; role dan division\_id dari Admin diabaikan |
| `POST /users/{id}/division` | Super Admin, Admin | divisi tujuan ada; 403 jika di luar hak |
| `DELETE /users/{id}` | Super Admin | Super Admin terakhir ditolak |
| `GET /audit-logs` | Super Admin | filter aksi, user, tanggal |

Halaman publik memakai Resource khusus dengan daftar putih: name, code, nama divisi, condition, foto, description. Lokasi, pemilik, dan data internal tidak ikut kecuali diaktifkan di `public_fields_config`.

## Tech stack

- **Backend:** Laravel, Sanctum, Policy, Form Request, MySQL.
- **Frontend:** Blade sebagai kerangka halaman, JavaScript Fetch API, CSS responsif.
- **QR:** dibuat di browser dengan library JavaScript, supaya 1.000 kode tidak bergantung pada API luar; scan dengan html5-qrcode atau kamera HP.
- **Deploy:** satu aplikasi Laravel di hosting PHP dengan HTTPS (kamera browser membutuhkannya).

## Yang berubah dari README

README di repo perlu disesuaikan agar tim tidak mengerjakan versi lama:

- Inventaris pribadi menjadi inventaris per divisi dengan tiga peran.
- QR dibuat lebih dulu, bukan otomatis saat barang ditambah.
- Tabel `categories`, `locations`, `item_logs` diganti: kategori dan lokasi jadi kolom, riwayat masuk `audit_logs`.
- QR lokasi dan registrasi terbuka dihapus.
- `is_public` diganti daftar field publik.
- Akun uji perlu satu untuk tiap peran, di dua divisi berbeda.

## Urutan pengerjaan

| Urutan | Pekerjaan | Peran di README |
| --- | --- | --- |
| 1 | Proyek Laravel, `php artisan install:api`, `.env.example` | Backend Lead |
| 2 | Migration, model, relasi | Backend Lead |
| 3 | Seeder: divisi, akun tiap peran, contoh QR dan barang | Backend Lead |
| 4 | Login, Policy, pembatasan divisi | Backend Lead |
| 5 | CRUD divisi, pendaftaran akun, pindah divisi, batch QR | API Engineer |
| 6 | Scan, klaim dengan transaksi | API Engineer |
| 7 | CRUD barang, cari, filter, paginasi, audit log | API Engineer |
| 8 | Uji hak akses dan klaim ganda (401, 403, 404, 409, 422) | Berdua |