<?php
require_once __DIR__ . '/includes/init.php';
require_login();
sync_status_terlambat();

$pdo = db();

// --- Metrik utama (semua dari database) ---
$stat = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM buku)                                          AS judul_buku,
        (SELECT COALESCE(SUM(stok_total), 0) FROM buku)                      AS total_eksemplar,
        (SELECT COUNT(*) FROM peminjaman WHERE status IN ('Dipinjam','Terlambat')) AS sedang_dipinjam,
        (SELECT COUNT(*) FROM peminjaman WHERE status = 'Terlambat')         AS terlambat,
        (SELECT COUNT(*) FROM anggota WHERE status = 'Aktif')                AS anggota_aktif
")->fetch();

// --- Peminjaman terlambat / jatuh tempo terdekat ---
$jatuhTempo = $pdo->query("
    SELECT p.id, p.kode, p.batas_kembali, p.status, a.nama AS anggota, b.judul,
           DATEDIFF(CURDATE(), p.batas_kembali) AS selisih
    FROM peminjaman p
    JOIN anggota a ON a.id = p.anggota_id
    JOIN buku b    ON b.id = p.buku_id
    WHERE p.status IN ('Dipinjam','Terlambat')
    ORDER BY p.batas_kembali ASC
    LIMIT 6
")->fetchAll();

// --- Transaksi terbaru ---
$terbaru = $pdo->query("
    SELECT p.kode, p.tanggal_pinjam, p.status, a.nama AS anggota, b.judul
    FROM peminjaman p
    JOIN anggota a ON a.id = p.anggota_id
    JOIN buku b    ON b.id = p.buku_id
    ORDER BY p.created_at DESC, p.id DESC
    LIMIT 6
")->fetchAll();

// --- Buku per kategori ---
$perKategori = $pdo->query("
    SELECT k.nama, COUNT(b.id) AS jumlah
    FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
    GROUP BY k.id, k.nama
    ORDER BY jumlah DESC, k.nama
")->fetchAll();
$maxKategori = max(array_column($perKategori, 'jumlah') ?: [1]) ?: 1;

$cards = [
    ['Total Koleksi Buku', $stat['judul_buku'], $stat['total_eksemplar'] . ' eksemplar', 'bi-book', 'primary'],
    ['Sedang Dipinjam',    $stat['sedang_dipinjam'], 'eksemplar di tangan anggota', 'bi-arrow-left-right', 'info'],
    ['Terlambat',          $stat['terlambat'], 'melewati batas kembali', 'bi-alarm', 'danger'],
    ['Anggota Aktif',      $stat['anggota_aktif'], 'terdaftar & aktif', 'bi-people', 'warning'],
];

$pageTitle  = 'Dasbor';
$activeMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-3">
    <?php foreach ($cards as [$label, $value, $sub, $icon, $color]): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex gap-3 align-items-center">
                    <div class="stat-icon bg-soft-<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
                    <div>
                        <div class="stat-value"><?= (int) $value ?></div>
                        <div class="stat-label"><?= e($label) ?></div>
                        <small class="text-muted d-none d-md-block"><?= e($sub) ?></small>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-alarm"></i> Jatuh Tempo & Terlambat</span>
                <a href="<?= e(base_url('peminjaman/index.php?status=Terlambat')) ?>" class="btn btn-sm btn-outline-danger">Lihat terlambat</a>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0 table-responsive-cards">
                    <thead><tr><th>Kode</th><th>Anggota</th><th>Buku</th><th>Batas</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (!$jatuhTempo): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada peminjaman aktif.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($jatuhTempo as $r): ?>
                        <tr>
                            <td data-label="Kode"><a href="<?= e(base_url('peminjaman/form.php?id=' . $r['id'])) ?>"><?= e($r['kode']) ?></a></td>
                            <td data-label="Anggota"><?= e($r['anggota']) ?></td>
                            <td data-label="Buku"><?= e($r['judul']) ?></td>
                            <td data-label="Batas">
                                <?= tgl($r['batas_kembali']) ?>
                                <?php if ($r['selisih'] > 0): ?>
                                    <br><small class="text-danger"><?= (int) $r['selisih'] ?> hari lewat</small>
                                <?php elseif ($r['selisih'] >= -2): ?>
                                    <br><small class="text-warning-emphasis">segera jatuh tempo</small>
                                <?php endif; ?>
                            </td>
                            <td data-label="Status"><?= status_badge($r['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-tags"></i> Koleksi per Kategori</div>
            <div class="card-body">
                <?php foreach ($perKategori as $k): ?>
                    <div class="d-flex justify-content-between small"><span><?= e($k['nama']) ?></span><span class="fw-semibold"><?= (int) $k['jumlah'] ?> judul</span></div>
                    <div class="progress mb-2" style="height:8px">
                        <div class="progress-bar" style="width:<?= round($k['jumlah'] / $maxKategori * 100) ?>%;background:var(--rb-primary)"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history"></i> Transaksi Terbaru</span>
                <a href="<?= e(base_url('peminjaman/form.php')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Pinjam</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php foreach ($terbaru as $t): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-semibold"><?= e($t['judul']) ?></div>
                            <small class="text-muted"><?= e($t['kode']) ?> · <?= e($t['anggota']) ?> · <?= tgl($t['tanggal_pinjam']) ?></small>
                        </div>
                        <?= status_badge($t['status']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
