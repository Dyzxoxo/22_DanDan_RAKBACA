<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q      = get('q');
$status = get('status');
$where  = ['(a.nama LIKE ? OR a.kode_anggota LIKE ? OR a.telepon LIKE ?)'];
$params = ["%$q%", "%$q%", "%$q%"];
if (in_array($status, ['Aktif', 'Nonaktif'], true)) {
    $where[]  = 'a.status = ?';
    $params[] = $status;
}

$stmt = db()->prepare("SELECT a.*,
            (SELECT COUNT(*) FROM peminjaman p WHERE p.anggota_id = a.id AND p.status IN ('Dipinjam','Terlambat')) AS pinjam_aktif
        FROM anggota a WHERE " . implode(' AND ', $where) . " ORDER BY a.kode_anggota");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle  = 'Anggota Taman Baca';
$activeMenu = 'anggota';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <form class="row g-2 align-items-center" method="get">
            <div class="col-12 col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama, kode, atau telepon...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select" data-autosubmit>
                    <option value="">Semua status</option>
                    <option <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option <?= $status === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </div>
            <div class="col-6 col-md-3 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Cari</button>
                <a href="form.php" class="btn btn-primary flex-fill"><i class="bi bi-plus-lg"></i> <span class="d-none d-lg-inline">Tambah</span></a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead><tr><th>Kode</th><th>Nama</th><th>Telepon</th><th>Alamat</th><th>Terdaftar</th><th>Status</th><th>Dipinjam</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Anggota tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="Kode"><code><?= e($r['kode_anggota']) ?></code></td>
                    <td data-label="Nama" class="fw-semibold"><?= e($r['nama']) ?></td>
                    <td data-label="Telepon"><?= e($r['telepon'] ?: '-') ?></td>
                    <td data-label="Alamat"><small><?= e($r['alamat'] ?: '-') ?></small></td>
                    <td data-label="Terdaftar"><?= tgl($r['tanggal_daftar']) ?></td>
                    <td data-label="Status"><span class="badge <?= $r['status'] === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($r['status']) ?></span></td>
                    <td data-label="Dipinjam">
                        <a href="<?= e(base_url('peminjaman/index.php?q=' . urlencode($r['kode_anggota']))) ?>" class="badge text-bg-light text-decoration-none"><?= (int) $r['pinjam_aktif'] ?> buku</a>
                    </td>
                    <td class="table-actions text-end">
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form action="hapus.php" method="post" class="d-inline"
                              data-confirm="Hapus anggota &quot;<?= e($r['nama']) ?>&quot;?">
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
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
