<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q = get('q');
$stmt = db()->prepare('SELECT p.*, COUNT(b.id) AS jumlah_buku
                       FROM penulis p LEFT JOIN buku b ON b.penulis_id = p.id
                       WHERE p.nama LIKE ? OR p.asal LIKE ?
                       GROUP BY p.id ORDER BY p.nama');
$stmt->execute(["%$q%", "%$q%"]);
$rows = $stmt->fetchAll();

$pageTitle  = 'Penulis';
$activeMenu = 'penulis';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex gap-2" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama / asal...">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Penulis</a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead><tr><th>#</th><th>Nama Penulis</th><th>Asal</th><th>Jumlah Buku</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td data-label="#"><?= $i + 1 ?></td>
                    <td data-label="Nama" class="fw-semibold"><?= e($r['nama']) ?></td>
                    <td data-label="Asal"><?= e($r['asal'] ?: '-') ?></td>
                    <td data-label="Jumlah Buku">
                        <a class="badge text-bg-light text-decoration-none" href="<?= e(base_url('buku/index.php?q=' . urlencode($r['nama']))) ?>"><?= (int) $r['jumlah_buku'] ?> judul</a>
                    </td>
                    <td class="table-actions text-end">
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form action="hapus.php" method="post" class="d-inline"
                              data-confirm="Hapus penulis &quot;<?= e($r['nama']) ?>&quot;?">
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
