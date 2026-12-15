<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q = get('q');
$sql = 'SELECT k.*, COUNT(b.id) AS jumlah_buku
        FROM kategori k LEFT JOIN buku b ON b.kategori_id = k.id
        WHERE k.nama LIKE ? OR k.deskripsi LIKE ?
        GROUP BY k.id ORDER BY k.nama';
$stmt = db()->prepare($sql);
$stmt->execute(["%$q%", "%$q%"]);
$rows = $stmt->fetchAll();

$pageTitle  = 'Kategori Buku';
$activeMenu = 'kategori';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex gap-2" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari kategori...">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Kategori</a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead><tr><th>#</th><th>Nama</th><th>Deskripsi</th><th>Jumlah Buku</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td data-label="#"><?= $i + 1 ?></td>
                    <td data-label="Nama" class="fw-semibold"><?= e($r['nama']) ?></td>
                    <td data-label="Deskripsi"><?= e($r['deskripsi'] ?: '-') ?></td>
                    <td data-label="Jumlah Buku"><span class="badge text-bg-light"><?= (int) $r['jumlah_buku'] ?> judul</span></td>
                    <td class="table-actions text-end">
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form action="hapus.php" method="post" class="d-inline"
                              data-confirm="Hapus kategori &quot;<?= e($r['nama']) ?>&quot;?">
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
