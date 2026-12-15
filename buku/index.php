<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$q         = get('q');
$kategori  = (int) get('kategori', '0');
$tersedia  = get('tersedia');            // '', 'ya', 'habis'
$perPage   = 10;
$page      = max(1, (int) get('page', '1'));

// --- Bangun WHERE dinamis, semua nilai lewat parameter (prepared statement) ---
$where  = ['(b.judul LIKE ? OR p.nama LIKE ? OR b.isbn LIKE ?)'];
$params = ["%$q%", "%$q%", "%$q%"];
if ($kategori > 0) {
    $where[]  = 'b.kategori_id = ?';
    $params[] = $kategori;
}
if ($tersedia === 'ya') {
    $where[] = 'b.stok_tersedia > 0';
} elseif ($tersedia === 'habis') {
    $where[] = 'b.stok_tersedia = 0';
}
$whereSql = implode(' AND ', $where);

$from = 'FROM buku b
         JOIN kategori k ON k.id = b.kategori_id
         JOIN penulis p  ON p.id = b.penulis_id';

$count = db()->prepare("SELECT COUNT(*) $from WHERE $whereSql");
$count->execute($params);
$total      = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT b.*, k.nama AS kategori, p.nama AS penulis
                       $from WHERE $whereSql
                       ORDER BY b.judul LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$kategoriList = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();

function page_url(int $p): string
{
    return '?' . http_build_query(array_merge($_GET, ['page' => $p]));
}

$pageTitle  = 'Data Buku';
$activeMenu = 'buku';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <form class="row g-2 align-items-center" method="get">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari judul, penulis, atau ISBN...">
                </div>
            </div>
            <div class="col-6 col-md-3">
                <select name="kategori" class="form-select" data-autosubmit>
                    <option value="0">Semua kategori</option>
                    <?php foreach ($kategoriList as $k): ?>
                        <option value="<?= (int) $k['id'] ?>" <?= $kategori === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="tersedia" class="form-select" data-autosubmit>
                    <option value="">Semua stok</option>
                    <option value="ya" <?= $tersedia === 'ya' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="habis" <?= $tersedia === 'habis' ? 'selected' : '' ?>>Habis</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button class="btn btn-outline-secondary flex-fill">Cari</button>
                <a href="form.php" class="btn btn-primary flex-fill" title="Tambah Buku"><i class="bi bi-plus-lg"></i></a>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0 table-responsive-cards">
            <thead>
            <tr><th>ISBN</th><th>Judul</th><th>Penulis</th><th>Kategori</th><th>Tahun</th><th>Stok</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Buku tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td data-label="ISBN"><code><?= e($r['isbn']) ?></code></td>
                    <td data-label="Judul" class="fw-semibold"><?= e($r['judul']) ?>
                        <?php if ($r['penerbit']): ?><br><small class="text-muted fw-normal"><?= e($r['penerbit']) ?></small><?php endif; ?>
                    </td>
                    <td data-label="Penulis"><?= e($r['penulis']) ?></td>
                    <td data-label="Kategori"><span class="badge text-bg-light"><?= e($r['kategori']) ?></span></td>
                    <td data-label="Tahun"><?= e($r['tahun_terbit'] ?: '-') ?></td>
                    <td data-label="Stok">
                        <span class="badge <?= $r['stok_tersedia'] > 0 ? 'text-bg-success' : 'text-bg-danger' ?>">
                            <?= (int) $r['stok_tersedia'] ?>/<?= (int) $r['stok_total'] ?>
                        </span>
                    </td>
                    <td class="table-actions text-end">
                        <?php if ($r['stok_tersedia'] > 0): ?>
                            <a href="<?= e(base_url('peminjaman/form.php?buku_id=' . $r['id'])) ?>" class="btn btn-sm btn-outline-success" title="Pinjamkan"><i class="bi bi-box-arrow-up-right"></i></a>
                        <?php endif; ?>
                        <a href="form.php?id=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form action="hapus.php" method="post" class="d-inline"
                              data-confirm="Hapus buku &quot;<?= e($r['judul']) ?>&quot;?">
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
    <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <small class="text-muted">Menampilkan <?= count($rows) ?> dari <?= $total ?> buku</small>
        <?php if ($totalPages > 1): ?>
            <nav><ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url($page - 1)) ?>">&laquo;</a></li>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(page_url($p)) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(page_url($page + 1)) ?>">&raquo;</a></li>
            </ul></nav>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
