# RakBaca
 
Proyek akhir Pemrograman Web 2026 (Kelas B), topik Library Management.
 
**Daniel Yunus Yumame** | NRP 5025231305 
 
RakBaca dipakai pengelola taman baca untuk mencatat koleksi buku, kategori, penulis, dan anggota, serta transaksi peminjaman dan pengembalian. Dasbor menampilkan jumlah koleksi, buku yang sedang dipinjam, peminjaman yang terlambat, dan daftar buku yang mendekati batas kembali.
 
[Video demo](LINK_VIDEO) · [Desain UI Figma](https://www.figma.com/design/9huqo3lADN0NlFmuDuKJYr/RakBaca-UI?node-id=0-1&t=MO5kXpi90S3Tsz7D-1)
 
## Checklist UAS
 
- [x] Autentikasi login dan logout dengan `password_hash()` dan `password_verify()`
- [x] CRUD buku, kategori, penulis, anggota, pengelola, dan peminjaman
- [x] Pencarian buku berdasarkan judul, penulis, atau ISBN, dengan filter kategori dan stok
- [x] Dasbor dengan data dari database
- [x] Validasi JavaScript dan validasi server
- [x] Prepared statements (PDO) di semua query yang menerima input
- [x] Tampilan responsif dengan Bootstrap 5
- [x] [Desain tabel](#desain-tabel) dan [arsitektur aplikasi](#arsitektur-aplikasi)
 
## Instalasi dengan XAMPP
 
Butuh PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql`, serta MySQL 5.7+ atau MariaDB 10.4+.
 
1. Jalankan Apache dan MySQL dari XAMPP Control Panel.
2. Salin folder `rakbaca` ke `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin/`, pilih **Import**, lalu unggah `database/UAS_PemrogramanWeb_5025231305_DanielYunusYumame.sql`. File ini membuat basis data `rakbaca`, semua tabel, dan data contoh. Jika basis data `rakbaca` sudah ada, isinya akan dihapus dan dibuat ulang.
4. Konfigurasi bawaan memakai `127.0.0.1:3306`, pengguna `root`, dan kata sandi kosong. Jika pengaturan MySQL berbeda, ubah konstanta di `config/database.php`.
5. Buka `http://localhost/rakbaca/`.
 
Alternatif tanpa Apache (MySQL tetap harus aktif), jalankan dari `C:\xampp\htdocs` lalu buka `http://localhost:8000/rakbaca/`:
 
```
C:\xampp\php\php.exe -S localhost:8000
```
 
Bootstrap dan Bootstrap Icons disimpan di `assets/vendor`, jadi aplikasi tetap bisa dipakai tanpa internet.
 
## Akun demo
 
| Username | Kata sandi |
|---|---|
| `admin` | `admin123` |
| `petugas` | `petugas123` |
 
Akun ini tersedia setelah impor SQL. Tanggal pada data contoh dihitung dari hari impor, sehingga selalu ada transaksi yang aktif, terlambat, dan sudah dikembalikan. Untuk mengulang data demo, impor ulang file SQL.
 
## Penggunaan
 
1. Masuk untuk melihat dasbor. Klik **Lihat terlambat** untuk membuka daftar peminjaman yang melewati batas kembali.
2. Kelola data master lewat menu **Kategori**, **Penulis**, dan **Anggota**. Kode anggota dibuat otomatis. Kategori atau penulis yang masih dipakai buku tidak bisa dihapus. Anggota yang punya riwayat peminjaman tidak bisa dihapus, jadi ubah statusnya menjadi Nonaktif.
3. Di menu **Buku**, tambah buku dengan ISBN 10 atau 13 digit, judul, kategori, penulis, dan jumlah eksemplar. Cari berdasarkan judul, penulis, atau ISBN, lalu saring dengan kategori dan ketersediaan stok.
4. Di menu **Peminjaman**, klik **Pinjam**, pilih anggota dan buku, lalu simpan. Batas kembali terisi otomatis 7 hari setelah tanggal pinjam. Stok tersedia berkurang satu setiap kali buku dipinjam.
5. Klik **Kembalikan** pada transaksi yang masih aktif. Tanggal kembali diisi hari ini, status menjadi Dikembalikan, dan stok bertambah satu. Jika melewati batas kembali, pesan sukses menampilkan jumlah hari terlambat.
6. Menu **Pengelola** dipakai untuk menambah akun. Kosongkan kolom kata sandi saat edit jika tidak ingin mengubahnya.
7. Klik nama pengguna di kanan atas, lalu **Logout**.
 
Aturan peminjaman:
 
- Satu transaksi untuk satu eksemplar buku.
- Buku dengan stok tersedia 0 tidak bisa dipinjam.
- Hanya anggota Aktif yang bisa meminjam, maksimal 3 buku yang belum dikembalikan.
- Status Dipinjam berubah menjadi Terlambat jika batas kembali sudah lewat. Pengecekan dilakukan saat dasbor atau daftar peminjaman dibuka.
- Stok total buku tidak bisa diturunkan di bawah jumlah eksemplar yang sedang dipinjam.
- Menghapus transaksi yang belum dikembalikan akan mengembalikan stok bukunya.
 
## Desain tabel
 
| Tabel | Kolom | Kunci unik | Kunci asing |
|---|---|---|---|
| `pengguna` | id, nama, username, password_hash | username | - |
| `kategori` | id, nama, deskripsi | nama | - |
| `penulis` | id, nama, asal | - | - |
| `buku` | id, isbn, judul, kategori_id, penulis_id, penerbit, tahun_terbit, stok_total, stok_tersedia | isbn | kategori_id ke kategori.id, penulis_id ke penulis.id |
| `anggota` | id, kode_anggota, nama, telepon, alamat, tanggal_daftar, status | kode_anggota | - |
| `peminjaman` | id, kode, anggota_id, buku_id, pengguna_id, tanggal_pinjam, batas_kembali, tanggal_kembali, status, catatan | kode | anggota_id ke anggota.id, buku_id ke buku.id, pengguna_id ke pengguna.id |
 
Semua tabel memakai `id` sebagai kunci primer. Satu kategori dan satu penulis bisa dipakai banyak buku. Satu buku dan satu anggota bisa punya banyak transaksi peminjaman. Relasi ke kategori, penulis, buku, dan anggota memakai `ON DELETE RESTRICT` supaya riwayat transaksi tidak hilang. Relasi ke pengguna memakai `ON DELETE SET NULL`, sehingga akun pengelola bisa dihapus tanpa menghapus transaksi yang pernah dicatatnya. Detail tipe kolom ada di file SQL pada folder `database/`.
 
## Arsitektur aplikasi
 
```
Browser <-> halaman PHP per modul (buku/, peminjaman/, ...) <-> includes/init.php
                     |                                               |
          includes/header.php, footer.php, assets/             PDO <-> MySQL
```
 
- **Browser** menampilkan HTML, CSS, dan Bootstrap 5. `assets/js/app.js` menangani validasi form, modal konfirmasi, batas kembali otomatis, info stok buku, dan filter otomatis.
- **Halaman modul.** Setiap modul punya `index.php` (daftar dan pencarian), `form.php` (tambah/edit dan validasi server), dan `hapus.php` (hapus lewat POST). Modul peminjaman punya tambahan `kembali.php`.
- **`includes/init.php`** mengatur sesi, proteksi login (`require_login()`), token CSRF, flash message, dan fungsi bantu. Koneksi PDO ada di `config/database.php`.
- **Peminjaman dan pengembalian** berjalan dalam satu transaksi MySQL. Baris buku dikunci dengan `SELECT ... FOR UPDATE`, stok dicek, lalu data transaksi dan stok disimpan bersamaan.
 
## Struktur folder
 
```
rakbaca/
├── index.php, login.php, logout.php, dashboard.php
├── config/database.php
├── includes/        init.php, header.php, footer.php
├── buku/  kategori/  penulis/  anggota/  peminjaman/  pengguna/
├── assets/          css/, js/, vendor/ (Bootstrap offline)
└── database/        file SQL
```

<!-- # RakBaca: Sistem Informasi Perpustakaan Taman Baca

Ujian Praktik Pemrograman Web Berbasis Project (Individu)
**Daniel Yunus Yumame (5025231305)**

RakBaca adalah aplikasi web untuk mengelola perpustakaan taman baca. Aplikasi ini mencatat data buku, kategori, penulis, anggota, serta transaksi peminjaman dan pengembalian. Stok buku dan status keterlambatan diperbarui otomatis.

---

## 1. Teknologi

| Lapisan | Teknologi |
|---|---|
| Front End | HTML5, CSS3, JavaScript (validasi & interaksi), Bootstrap 5.3 + Bootstrap Icons (disimpan lokal di `assets/vendor`, jadi bisa jalan tanpa internet) |
| Back End | PHP Native 8.x (PDO) |
| Database | MySQL / MariaDB (XAMPP) |
| Keamanan | `password_hash()` / `password_verify()`, prepared statements PDO, token CSRF, `htmlspecialchars()` untuk output, `session_regenerate_id()` saat login |

## 2. Struktur Folder

```
rakbaca/
├── index.php               → redirect ke login / dasbor
├── login.php               → form login (password_verify)
├── logout.php              → logout (POST + CSRF)
├── dashboard.php           → dasbor ringkasan
├── config/
│   └── database.php        → konfigurasi & koneksi PDO
├── includes/
│   ├── init.php            → sesi, helper, CSRF, proteksi login
│   ├── header.php          → layout atas (sidebar, topbar)
│   └── footer.php          → layout bawah, modal konfirmasi, script
├── buku/                   → index.php (daftar + cari), form.php (tambah/edit), hapus.php
├── kategori/               → index.php, form.php, hapus.php
├── penulis/                → index.php, form.php, hapus.php
├── anggota/                → index.php, form.php, hapus.php
├── peminjaman/             → index.php, form.php, kembali.php, hapus.php
├── pengguna/               → index.php, form.php, hapus.php (akun pengelola)
├── assets/
│   ├── css/style.css
│   ├── js/app.js           → validasi form, modal konfirmasi, interaksi
│   └── vendor/             → Bootstrap & Bootstrap Icons (offline)
└── database/
    └── UAS_PemrogramanWeb_5025231305_DanielYunusYumame.sql
```

Setiap modul punya pola yang sama: `index.php` (Read + pencarian), `form.php` (Create & Update, sekaligus validasi server), dan `hapus.php` (Delete, hanya lewat POST + CSRF).

## 3. Rancangan Database

```
pengguna (id PK, nama, username UQ, password_hash, created_at)

kategori (id PK, nama UQ, deskripsi)          penulis (id PK, nama, asal)
      │ 1                                           │ 1
      └──────────────┐                ┌─────────────┘
                     ▼ N              ▼ N
buku (id PK, isbn UQ, judul, kategori_id FK, penulis_id FK,
      penerbit, tahun_terbit, stok_total, stok_tersedia)
                     │ 1
                     ▼ N
peminjaman (id PK, kode UQ, anggota_id FK, buku_id FK, pengguna_id FK,
            tanggal_pinjam, batas_kembali, tanggal_kembali NULL,
            status ENUM('Dipinjam','Terlambat','Dikembalikan'), catatan)
                     ▲ N
                     │ 1
anggota (id PK, kode_anggota UQ, nama, telepon, alamat, tanggal_daftar,
         status ENUM('Aktif','Nonaktif'))
```

Aturan relasi:

- `buku → kategori/penulis`, `peminjaman → buku/anggota`: **ON DELETE RESTRICT**. Data yang masih dipakai tidak bisa dihapus, dan aplikasi menampilkan pesan yang jelas.
- `peminjaman → pengguna`: **ON DELETE SET NULL**. Riwayat transaksi tetap ada walaupun akun pengelola dihapus.

## 4. Aturan Bisnis

1. Satu transaksi peminjaman mencatat satu eksemplar buku.
2. Saat **meminjam**, stok tersedia harus > 0. Stok tersedia berkurang 1. Proses ini berjalan dalam transaksi DB dengan `SELECT … FOR UPDATE`.
3. Saat **mengembalikan**, tanggal kembali diisi hari ini, status menjadi *Dikembalikan*, dan stok tersedia bertambah 1.
4. Status *Dipinjam* otomatis berubah menjadi *Terlambat* bila batas kembali sudah lewat. Ini dicek setiap kali dasbor atau daftar peminjaman dibuka.
5. Batas kembali default = tanggal pinjam + 7 hari (diisi otomatis lewat JavaScript).
6. Satu anggota maksimal meminjam **3 buku** sekaligus, dan hanya anggota berstatus *Aktif* yang bisa meminjam.
7. Stok total buku tidak bisa diturunkan di bawah jumlah eksemplar yang sedang dipinjam.
8. Menghapus transaksi yang masih aktif akan mengembalikan stok buku.

## 5. Instalasi (XAMPP + VS Code)

1. Jalankan **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.
2. Salin folder `rakbaca` ke `C:\xampp\htdocs\` sehingga menjadi `C:\xampp\htdocs\rakbaca`.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, pilih file `database/UAS_PemrogramanWeb_5025231305_DanielYunusYumame.sql`, lalu klik **Import**.
   File ini otomatis membuat database `rakbaca` beserta tabel dan data awal. Kalau database `rakbaca` sudah ada, isinya akan **dihapus dan dibuat ulang**.
4. Bila password MySQL Anda bukan kosong, ubah `DB_USER` / `DB_PASS` di `config/database.php`.
5. Buka **http://localhost/rakbaca** di browser.
6. (Opsional) Buka folder `rakbaca` di VS Code untuk melihat atau mengubah kode.

> Tanggal pada data awal dihitung dari hari import (`CURDATE()`), jadi selalu ada contoh peminjaman yang aktif, terlambat, dan sudah dikembalikan. Untuk mengulang data demo, cukup import ulang file `.sql`.

### Akun Uji Coba

| Username | Password |
|---|---|
| `admin` | `admin123` |
| `petugas` | `petugas123` |

## 6. Fitur & Cara Pakai

| Fitur | Lokasi |
|---|---|
| Login / Logout + proteksi sesi | `login.php`, menu profil kanan atas → Logout. Halaman lain akan mengarahkan ke login bila belum masuk. |
| Dasbor | Total koleksi (judul & eksemplar), sedang dipinjam, terlambat, anggota aktif, daftar jatuh tempo, koleksi per kategori, transaksi terbaru |
| Pencarian buku | Menu **Buku** → cari judul / penulis / ISBN, filter kategori & ketersediaan stok, paginasi |
| CRUD Buku, Kategori, Penulis, Anggota | Menu masing-masing → tombol **Tambah**, ikon ✏️ (edit), ikon 🗑️ (hapus dengan modal konfirmasi) |
| Peminjaman | Menu **Peminjaman** → **Pinjam**, atau tombol pinjam di daftar buku |
| Pengembalian | Menu **Peminjaman** → tombol **Kembalikan** |
| Akun pengelola | Menu **Pengelola** → tambah/edit akun (password disimpan dengan `password_hash()`) |

**Validasi klien (JavaScript):** field wajib, format ISBN 10/13 digit, telepon 10–15 digit, username, batas kembali ≥ tanggal pinjam, konfirmasi password, dan stok minimal. Ada juga info stok langsung saat memilih buku, batas kembali otomatis, dan penghitung karakter.
**Validasi server (PHP):** semua aturan di atas dicek ulang, ditambah cek data unik (ISBN, username, nama kategori) dan cek stok/batas pinjam.

## 7. Panduan Screenshot (untuk PDF)

Simpan dengan nama yang jelas, lalu satukan ke `UAS_PemrogramanWeb_5025231305_DanielYunusYumame.pdf`:

1. **Login**: halaman `login.php`, lalu sekali lagi saat password salah (pesan error).
2. **Dasbor**: tampilan desktop dan mobile (DevTools → Toggle device toolbar, Ctrl+Shift+M).
3. **CRUD**: ambil contoh dari modul Buku dan Peminjaman.
   - Tambah: form terisi, lalu daftar dengan pesan "berhasil ditambahkan".
   - Edit: form edit, lalu pesan "berhasil diperbarui".
   - Hapus: modal konfirmasi, lalu pesan "berhasil dihapus".
4. **Pencarian**: hasil cari "Tere" atau ISBN `9789793062792` di menu Buku.
5. **Hasil pengujian**: isi tabel di bawah, lalu screenshot buktinya (pesan validasi, stok berubah, status terlambat).
6. **Database**: struktur tabel dan relasi di phpMyAdmin (tab **Designer**).

### Tabel Pengujian (Black Box)

| No | Skenario | Langkah | Hasil yang Diharapkan | Hasil |
|---|---|---|---|---|
| 1 | Akses tanpa login | Buka `/rakbaca/dashboard.php` | Diarahkan ke login | ✅ |
| 2 | Login salah | admin / salah | Pesan "Username atau password salah" | ✅ |
| 3 | Login benar | admin / admin123 | Masuk ke dasbor | ✅ |
| 4 | Validasi buku | ISBN "12ab", judul kosong | Form tidak terkirim, pesan merah | ✅ |
| 5 | ISBN duplikat | Isi ISBN yang sudah ada | "ISBN sudah terdaftar" | ✅ |
| 6 | Tambah buku | Data valid | Buku muncul di daftar | ✅ |
| 7 | Cari buku | Kata kunci "Tere" | 3 buku Tere Liye | ✅ |
| 8 | Pinjam buku | Pilih anggota & buku | Stok tersedia −1 | ✅ |
| 9 | Stok habis | Pinjam buku stok 0 | Ditolak "stok sedang habis" | ✅ |
| 10 | Batas pinjaman | Anggota pinjam buku ke-4 | Ditolak | ✅ |
| 11 | Kembalikan | Klik Kembalikan | Status Dikembalikan, stok +1 | ✅ |
| 12 | Terlambat | Batas kembali < hari ini | Status Terlambat, masuk hitungan dasbor | ✅ |
| 13 | Hapus data terpakai | Hapus kategori "Novel" | Ditolak, pesan relasi | ✅ |
| 14 | Keamanan input | Cari `' OR 1=1 --` | Tidak ada data bocor (prepared statement) | ✅ |
| 15 | Logout | Menu profil → Logout | Kembali ke login, halaman terkunci | ✅ |

## 8. Alur Video Demo (3–5 menit)

| Waktu | Isi |
|---|---|
| 0:00–0:20 | Perkenalan: nama, NRP, judul aplikasi, teknologi |
| 0:20–0:45 | Coba buka dasbor tanpa login (ditolak), login salah, lalu login benar |
| 0:45–1:15 | Jelaskan dasbor: 4 metrik, jatuh tempo, koleksi per kategori. Tunjukkan tampilan mobile. |
| 1:15–2:15 | CRUD Buku: tambah (tunjukkan validasi JS dulu), cari, filter, edit, hapus |
| 2:15–3:30 | Peminjaman: pinjam buku (stok berkurang), coba stok habis/batas 3 buku, kembalikan (stok bertambah), tunjukkan status Terlambat |
| 3:30–4:15 | Sekilas CRUD Anggota/Kategori, hapus data yang masih terpakai (ditolak) |
| 4:15–4:45 | Tunjukkan kode: `password_hash`/`password_verify` di `pengguna/form.php` & `login.php`, prepared statement, tabel di phpMyAdmin |
| 4:45–5:00 | Logout & penutup |

## 9. Berkas Pengumpulan

| Berkas | Isi |
|---|---|
| `UAS_PemrogramanWeb_5025231305_DanielYunusYumame.zip` | Seluruh folder `rakbaca` |
| `UAS_PemrogramanWeb_5025231305_DanielYunusYumame.sql` | Ada di folder `database/` |
| `UAS_PemrogramanWeb_5025231305_DanielYunusYumame.pdf` | Screenshot + tabel pengujian (bagian 7) |
| Video demo | 3–5 menit (bagian 8) | -->
