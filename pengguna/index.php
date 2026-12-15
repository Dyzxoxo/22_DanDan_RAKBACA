<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q = get('q');
$stmt = db()->prepare('SELECT id, nama, username, created_at FROM pengguna
                       WHERE nama LIKE ? OR username LIKE ? ORDER BY nama');
$stmt->execute(["%$q%", "%$q%"]);
$rows = $stmt->fetchAll();
$me   = current_user()['id'];

$pageTitle  = 'Akun Pengelola';
$activeMenu = 'pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex gap-2" method="get">
            <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama / username...">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
        <a href="form.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Tambah Pengelola</a>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead><tr><th>#</th><th>Nama</th><th>Username</th><th>Dibuat</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td data-label="#"><?= $i + 1 ?></td>
                    <td data-label="Nama" class="fw-semibold"><?= e($r['nama']) ?>
                        <?php if ((int) $r['id'] === $me): ?><span class="badge text-bg-info">Anda</span><?php endif; ?>
                    </td>
                    <td data-label="Username">@<?= e($r['username']) ?></td>
                    <td data-label="Dibuat"><?= tgl($r['created_at']) ?></td>
                    <td class="table-actions text-end">
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php if ((int) $r['id'] !== $me): ?>
                            <form action="hapus.php" method="post" class="d-inline"
                                  data-confirm="Hapus akun pengelola &quot;<?= e($r['username']) ?>&quot;?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
