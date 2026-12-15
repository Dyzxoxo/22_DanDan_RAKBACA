<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
sync_status_terlambat();

$q      = get('q');
$status = get('status');
$where  = ['(p.kode LIKE ? OR a.nama LIKE ? OR a.kode_anggota LIKE ? OR b.judul LIKE ? OR b.isbn LIKE ?)'];
$params = array_fill(0, 5, "%$q%");

if ($status === 'aktif') {
    $where[] = "p.status IN ('Dipinjam','Terlambat')";
} elseif (in_array($status, ['Dipinjam', 'Terlambat', 'Dikembalikan'], true)) {
    $where[]  = 'p.status = ?';
    $params[] = $status;
}

$stmt = db()->prepare("SELECT p.*, a.nama AS anggota, a.kode_anggota, b.judul, b.isbn,
            CASE WHEN p.tanggal_kembali IS NULL THEN DATEDIFF(CURDATE(), p.batas_kembali)
                 ELSE DATEDIFF(p.tanggal_kembali, p.batas_kembali) END AS hari_telat
        FROM peminjaman p
        JOIN anggota a ON a.id = p.anggota_id
        JOIN buku b    ON b.id = p.buku_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(p.status, 'Terlambat', 'Dipinjam', 'Dikembalikan'), p.tanggal_pinjam DESC, p.id DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$statusOptions = ['' => 'Semua status', 'aktif' => 'Masih dipinjam (aktif)', 'Dipinjam' => 'Dipinjam',
                  'Terlambat' => 'Terlambat', 'Dikembalikan' => 'Dikembalikan'];

$pageTitle  = 'Peminjaman & Pengembalian';
$activeMenu = 'peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <form class="row g-2 align-items-center" method="get">
            <div class="col-12 col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari kode, anggota, judul, atau ISBN...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select" data-autosubmit>
                    <?php foreach ($statusOptions as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $status === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Cari</button>
                <a href="form.php" class="btn btn-primary flex-fill"><i class="bi bi-plus-lg"></i> <span class="d-none d-lg-inline">Pinjam</span></a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead><tr><th>Kode</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Tgl Kembali</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Transaksi tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): $aktif = $r['status'] !== 'Dikembalikan'; ?>
                <tr class="<?= $r['status'] === 'Terlambat' ? 'table-danger' : '' ?>">
                    <td data-label="Kode"><code><?= e($r['kode']) ?></code></td>
                    <td data-label="Anggota"><?= e($r['anggota']) ?><br><small class="text-muted"><?= e($r['kode_anggota']) ?></small></td>
                    <td data-label="Buku"><?= e($r['judul']) ?></td>
                    <td data-label="Tgl Pinjam"><?= tgl($r['tanggal_pinjam']) ?></td>
                    <td data-label="Batas Kembali"><?= tgl($r['batas_kembali']) ?></td>
                    <td data-label="Tgl Kembali"><?= tgl($r['tanggal_kembali']) ?></td>
                    <td data-label="Status">
                        <?= status_badge($r['status']) ?>
                        <?php if ($r['hari_telat'] > 0): ?>
                            <br><small class="text-danger"><?= (int) $r['hari_telat'] ?> hari telat</small>
                        <?php endif; ?>
                    </td>
                    <td class="table-actions text-end">
                        <?php if ($aktif): ?>
                            <form action="kembali.php" method="post" class="d-inline"
                                  data-confirm="Proses pengembalian buku &quot;<?= e($r['judul']) ?>&quot; dari <?= e($r['anggota']) ?> hari ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-sm btn-success" title="Kembalikan"><i class="bi bi-box-arrow-in-down-left"></i> <span class="d-none d-xl-inline">Kembalikan</span></button>
                            </form>
                        <?php endif; ?>
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form action="hapus.php" method="post" class="d-inline"
                              data-confirm="Hapus transaksi <?= e($r['kode']) ?>?<?= $aktif ? ' Stok buku akan dikembalikan.' : '' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><small class="text-muted"><?= count($rows) ?> transaksi</small></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
