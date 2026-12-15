-- =====================================================================
-- RakBaca: Sistem Informasi Perpustakaan Taman Baca
-- Ujian Praktik Pemrograman Web - Daniel Yunus Yumame (5025231305)
-- Kompatibel: MySQL 5.7+/8.x dan MariaDB 10.4+ (XAMPP)
-- =====================================================================

DROP DATABASE IF EXISTS rakbaca;
CREATE DATABASE rakbaca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rakbaca;

-- ---------------------------------------------------------------------
-- 1. Pengguna (akun pengelola). Password disimpan dengan password_hash()
-- ---------------------------------------------------------------------
CREATE TABLE pengguna (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama          VARCHAR(100) NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Kategori buku
-- ---------------------------------------------------------------------
CREATE TABLE kategori (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(60)  NOT NULL UNIQUE,
    deskripsi  VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Penulis
-- ---------------------------------------------------------------------
CREATE TABLE penulis (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama       VARCHAR(100) NOT NULL,
    asal       VARCHAR(60)  NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_penulis_nama (nama)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Buku (stok_tersedia = stok_total - jumlah eksemplar yang dipinjam)
-- ---------------------------------------------------------------------
CREATE TABLE buku (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    isbn          VARCHAR(13)  NOT NULL UNIQUE,
    judul         VARCHAR(150) NOT NULL,
    kategori_id   INT UNSIGNED NOT NULL,
    penulis_id    INT UNSIGNED NOT NULL,
    penerbit      VARCHAR(100) NULL,
    tahun_terbit  YEAR         NULL,
    stok_total    INT UNSIGNED NOT NULL DEFAULT 1,
    stok_tersedia INT UNSIGNED NOT NULL DEFAULT 1,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_buku_judul (judul),
    CONSTRAINT fk_buku_kategori FOREIGN KEY (kategori_id) REFERENCES kategori(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_buku_penulis FOREIGN KEY (penulis_id) REFERENCES penulis(id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Anggota taman baca
-- ---------------------------------------------------------------------
CREATE TABLE anggota (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_anggota   VARCHAR(10)  NOT NULL UNIQUE,
    nama           VARCHAR(100) NOT NULL,
    telepon        VARCHAR(15)  NULL,
    alamat         VARCHAR(255) NULL,
    tanggal_daftar DATE         NOT NULL,
    status         ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Transaksi peminjaman & pengembalian (1 transaksi = 1 eksemplar buku)
-- ---------------------------------------------------------------------
CREATE TABLE peminjaman (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode            VARCHAR(20)  NOT NULL UNIQUE,
    anggota_id      INT UNSIGNED NOT NULL,
    buku_id         INT UNSIGNED NOT NULL,
    pengguna_id     INT UNSIGNED NULL,
    tanggal_pinjam  DATE NOT NULL,
    batas_kembali   DATE NOT NULL,
    tanggal_kembali DATE NULL,
    status          ENUM('Dipinjam','Terlambat','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
    catatan         VARCHAR(255) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_peminjaman_status (status),
    CONSTRAINT fk_pinjam_anggota FOREIGN KEY (anggota_id) REFERENCES anggota(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pinjam_buku FOREIGN KEY (buku_id) REFERENCES buku(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_pinjam_pengguna FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- DATA AWAL (SEED)
-- Akun: admin / admin123  dan  petugas / petugas123
-- =====================================================================
INSERT INTO pengguna (nama, username, password_hash) VALUES
('Daniel Yunus Yumame', 'admin',   '$2y$10$RyIZp3B6N9322LW3jlD1buXATxDnE7hNeQS8vC94iNPUIq4Mu7Coa'),
('Petugas Taman Baca',  'petugas', '$2y$10$Pp0153K/6YPig0GoAQ7gHelYsj9Os3lnrN7n1TqA..Kem0p/j7rc.');

INSERT INTO kategori (nama, deskripsi) VALUES
('Novel',          'Fiksi panjang karya sastra Indonesia dan terjemahan'),
('Cerita Anak',    'Buku bergambar dan dongeng untuk anak-anak'),
('Pengembangan Diri', 'Motivasi, kebiasaan, dan produktivitas'),
('Sains & Teknologi', 'Ilmu pengetahuan populer dan komputer'),
('Sejarah',        'Sejarah Indonesia dan dunia'),
('Agama',          'Buku keagamaan dan renungan');

INSERT INTO penulis (nama, asal) VALUES
('Andrea Hirata',        'Belitung'),
('Pramoedya Ananta Toer','Blora'),
('Tere Liye',            'Lahat'),
('Dee Lestari',          'Bandung'),
('Murti Bunanta',        'Jakarta'),
('Henry Manampiring',    'Jakarta'),
('Ahmad Fuadi',          'Maninjau'),
('Yuval Noah Harari',    'Israel'),
('Abdul Kadir',          'Yogyakarta'),
('Ayu Utami',            'Bogor');

INSERT INTO buku (isbn, judul, kategori_id, penulis_id, penerbit, tahun_terbit, stok_total, stok_tersedia) VALUES
('9789793062792', 'Laskar Pelangi',                     1, 1, 'Bentang Pustaka',      2005, 4, 4),
('9789793062808', 'Sang Pemimpi',                       1, 1, 'Bentang Pustaka',      2006, 2, 2),
('9789799731234', 'Bumi Manusia',                       1, 2, 'Lentera Dipantara',    2005, 3, 3),
('9786020822150', 'Hujan',                              1, 3, 'Gramedia Pustaka Utama', 2016, 3, 3),
('9786020332956', 'Pulang',                             1, 3, 'Republika',            2015, 2, 2),
('9786022910114', 'Supernova: Kesatria, Putri, dan Bintang Jatuh', 1, 4, 'Bentang Pustaka', 2012, 1, 1),
('9789797095123', 'Si Kancil dan Buaya',                2, 5, 'Kelompok Pencinta Bacaan Anak', 2010, 5, 5),
('9789797095246', 'Timun Mas',                          2, 5, 'Kelompok Pencinta Bacaan Anak', 2011, 3, 3),
('9786024125189', 'Filosofi Teras',                     3, 6, 'Penerbit Buku Kompas', 2018, 3, 3),
('9789792248616', 'Negeri 5 Menara',                    1, 7, 'Gramedia Pustaka Utama', 2009, 2, 2),
('9786024246945', 'Sapiens: Riwayat Singkat Umat Manusia', 5, 8, 'KPG',              2017, 2, 2),
('9789792908001', 'Pengenalan Algoritma dan Pemrograman', 4, 9, 'Andi Offset',       2012, 2, 2),
('9789799106112', 'Saman',                              1, 10,'KPG',                  1998, 1, 1),
('9786020324784', 'Rindu',                              6, 3, 'Republika',            2014, 2, 2);

INSERT INTO anggota (kode_anggota, nama, telepon, alamat, tanggal_daftar, status) VALUES
('AGT-001', 'Siti Nurhaliza',   '081234567801', 'Jl. Keputih Gg. 2 No. 5, Sukolilo', DATE_SUB(CURDATE(), INTERVAL 120 DAY), 'Aktif'),
('AGT-002', 'Budi Santoso',     '081234567802', 'Jl. Arief Rahman Hakim No. 12',     DATE_SUB(CURDATE(), INTERVAL 100 DAY), 'Aktif'),
('AGT-003', 'Yohana Kambu',     '081234567803', 'Jl. Gebang Lor No. 30',             DATE_SUB(CURDATE(), INTERVAL 90 DAY),  'Aktif'),
('AGT-004', 'Rizky Pratama',    '081234567804', 'Jl. Mulyosari No. 88',              DATE_SUB(CURDATE(), INTERVAL 60 DAY),  'Aktif'),
('AGT-005', 'Maria Fatem',      '081234567805', 'Jl. Kejawan Putih Tambak No. 7',    DATE_SUB(CURDATE(), INTERVAL 45 DAY),  'Aktif'),
('AGT-006', 'Ahmad Fauzi',      '081234567806', 'Jl. Klampis Jaya No. 21',           DATE_SUB(CURDATE(), INTERVAL 30 DAY),  'Aktif'),
('AGT-007', 'Dewi Lestari Putri','081234567807', 'Jl. Manyar Kertoarjo No. 3',       DATE_SUB(CURDATE(), INTERVAL 200 DAY), 'Nonaktif');

-- Tanggal transaksi dibuat relatif terhadap hari impor, sehingga ada
-- contoh peminjaman aktif, terlambat, dan sudah dikembalikan.
INSERT INTO peminjaman (kode, anggota_id, buku_id, pengguna_id, tanggal_pinjam, batas_kembali, tanggal_kembali, status, catatan) VALUES
('PJM-0001', 1, 1,  1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 23 DAY), DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Dikembalikan', 'Kondisi baik'),
('PJM-0002', 2, 9,  1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY), DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'Dikembalikan', 'Dikembalikan terlambat 3 hari'),
('PJM-0003', 3, 7,  2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 13 DAY), NULL, 'Dipinjam', NULL),
('PJM-0004', 4, 11, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY),  NULL, 'Dipinjam', NULL),
('PJM-0005', 5, 1,  2, DATE_SUB(CURDATE(), INTERVAL 5 DAY),  DATE_ADD(CURDATE(), INTERVAL 2 DAY),  NULL, 'Dipinjam', NULL),
('PJM-0006', 1, 4,  1, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(CURDATE(), INTERVAL 4 DAY),  NULL, 'Dipinjam', 'Untuk tugas resensi'),
('PJM-0007', 6, 12, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY),  DATE_ADD(CURDATE(), INTERVAL 5 DAY),  NULL, 'Dipinjam', NULL),
('PJM-0008', 2, 3,  2, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  DATE_ADD(CURDATE(), INTERVAL 6 DAY),  NULL, 'Dipinjam', NULL),
('PJM-0009', 3, 10, 1, DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 33 DAY), DATE_SUB(CURDATE(), INTERVAL 34 DAY), 'Dikembalikan', NULL);

-- Tandai peminjaman yang melewati batas kembali sebagai 'Terlambat'
UPDATE peminjaman SET status = 'Terlambat'
WHERE status = 'Dipinjam' AND batas_kembali < CURDATE();

-- Sinkronkan stok tersedia dengan peminjaman yang masih aktif
UPDATE buku b SET b.stok_tersedia = b.stok_total - (
    SELECT COUNT(*) FROM peminjaman p
    WHERE p.buku_id = b.id AND p.status IN ('Dipinjam','Terlambat')
);
