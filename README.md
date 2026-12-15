# RakBaca: Sistem Informasi Perpustakaan Taman Baca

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
| Video demo | 3–5 menit (bagian 8) |
