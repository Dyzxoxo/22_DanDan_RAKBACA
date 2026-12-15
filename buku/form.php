<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$id       = (int) ($_GET['id'] ?? 0);
$isEdit   = $id > 0;
$errors   = [];
$dipinjam = 0;   // jumlah eksemplar yang sedang dipinjam (untuk mode edit)
$data     = ['isbn' => '', 'judul' => '', 'kategori_id' => '', 'penulis_id' => '',
             'penerbit' => '', 'tahun_terbit' => '', 'stok_total' => '1'];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM buku WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Buku tidak ditemukan.');
        redirect('buku/index.php');
    }
    $dipinjam = (int) $data['stok_total'] - (int) $data['stok_tersedia'];
}

$kategoriList = db()->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$penulisList  = db()->query('SELECT id, nama FROM penulis ORDER BY nama')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['isbn', 'judul', 'kategori_id', 'penulis_id', 'penerbit', 'tahun_terbit', 'stok_total'] as $f) {
        $data[$f] = post($f);
    }
    $data['isbn'] = strtoupper(str_replace(['-', ' '], '', $data['isbn']));

    // --- Validasi sisi server ---
    if (!preg_match('/^(\d{13}|\d{9}[\dX])$/', $data['isbn'])) {
        $errors['isbn'] = 'ISBN harus 10 atau 13 digit angka.';
    } else {
        $cek = db()->prepare('SELECT COUNT(*) FROM buku WHERE isbn = ? AND id <> ?');
        $cek->execute([$data['isbn'], $id]);
        if ($cek->fetchColumn() > 0) $errors['isbn'] = 'ISBN sudah terdaftar.';
    }
    if ($data['judul'] === '' || mb_strlen($data['judul']) > 150) {
        $errors['judul'] = 'Judul wajib diisi (maks. 150 karakter).';
    }
    if (!in_array((int) $data['kategori_id'], array_map('intval', array_column($kategoriList, 'id')), true)) {
        $errors['kategori_id'] = 'Pilih kategori yang valid.';
    }
    if (!in_array((int) $data['penulis_id'], array_map('intval', array_column($penulisList, 'id')), true)) {
        $errors['penulis_id'] = 'Pilih penulis yang valid.';
    }
    if (mb_strlen($data['penerbit']) > 100) {
        $errors['penerbit'] = 'Penerbit maksimal 100 karakter.';
    }
    if ($data['tahun_terbit'] !== '' &&
        (!ctype_digit($data['tahun_terbit']) || $data['tahun_terbit'] < 1901 || $data['tahun_terbit'] > (int) date('Y'))) {
        $errors['tahun_terbit'] = 'Tahun terbit antara 1901 dan ' . date('Y') . '.';
    }
    if (!ctype_digit($data['stok_total']) || (int) $data['stok_total'] < 1 || (int) $data['stok_total'] > 999) {
        $errors['stok_total'] = 'Stok harus angka 1–999.';
    } elseif ((int) $data['stok_total'] < $dipinjam) {
        $errors['stok_total'] = "Stok minimal $dipinjam karena $dipinjam eksemplar sedang dipinjam.";
    }

    if (!$errors) {
        $stokTotal    = (int) $data['stok_total'];
        $stokTersedia = $stokTotal - $dipinjam;
        $tahun        = $data['tahun_terbit'] === '' ? null : (int) $data['tahun_terbit'];

        if ($isEdit) {
            $stmt = db()->prepare('UPDATE buku SET isbn=?, judul=?, kategori_id=?, penulis_id=?, penerbit=?,
                                   tahun_terbit=?, stok_total=?, stok_tersedia=? WHERE id=?');
            $stmt->execute([$data['isbn'], $data['judul'], (int) $data['kategori_id'], (int) $data['penulis_id'],
                            $data['penerbit'] ?: null, $tahun, $stokTotal, $stokTersedia, $id]);
            flash('success', 'Data buku berhasil diperbarui.');
        } else {
            $stmt = db()->prepare('INSERT INTO buku (isbn, judul, kategori_id, penulis_id, penerbit, tahun_terbit,
                                   stok_total, stok_tersedia) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$data['isbn'], $data['judul'], (int) $data['kategori_id'], (int) $data['penulis_id'],
                            $data['penerbit'] ?: null, $tahun, $stokTotal, $stokTotal]);
            flash('success', 'Buku berhasil ditambahkan.');
        }
        redirect('buku/index.php');
    }
}

function invalid(array $errors, string $f): string
{
    return isset($errors[$f]) ? 'is-invalid' : '';
}

$pageTitle  = $isEdit ? 'Edit Buku' : 'Tambah Buku';
$activeMenu = 'buku';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:820px">
    <div class="card-body">
        <?php if (!$kategoriList || !$penulisList): ?>
            <div class="alert alert-warning">Tambahkan minimal satu <a href="../kategori/form.php">kategori</a> dan satu <a href="../penulis/form.php">penulis</a> terlebih dahulu.</div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label" for="isbn">ISBN <span class="text-danger">*</span></label>
                    <input type="text" id="isbn" name="isbn" maxlength="13" required data-rule="isbn" inputmode="numeric"
                           class="form-control <?= invalid($errors, 'isbn') ?>" value="<?= e($data['isbn']) ?>" placeholder="13 digit, mis. 9786020822150">
                    <div class="invalid-feedback"><?= e($errors['isbn'] ?? 'ISBN harus 10 atau 13 digit angka.') ?></div>
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="judul">Judul <span class="text-danger">*</span></label>
                    <input type="text" id="judul" name="judul" maxlength="150" required
                           class="form-control <?= invalid($errors, 'judul') ?>" value="<?= e($data['judul']) ?>">
                    <div class="invalid-feedback"><?= e($errors['judul'] ?? 'Judul wajib diisi.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="kategori_id">Kategori <span class="text-danger">*</span></label>
                    <select id="kategori_id" name="kategori_id" required class="form-select <?= invalid($errors, 'kategori_id') ?>">
                        <option value="">-- Pilih kategori --</option>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= (int) $k['id'] ?>" <?= (int) $data['kategori_id'] === (int) $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['kategori_id'] ?? 'Pilih kategori.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="penulis_id">Penulis <span class="text-danger">*</span></label>
                    <select id="penulis_id" name="penulis_id" required class="form-select <?= invalid($errors, 'penulis_id') ?>">
                        <option value="">-- Pilih penulis --</option>
                        <?php foreach ($penulisList as $p): ?>
                            <option value="<?= (int) $p['id'] ?>" <?= (int) $data['penulis_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['penulis_id'] ?? 'Pilih penulis.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="penerbit">Penerbit</label>
                    <input type="text" id="penerbit" name="penerbit" maxlength="100"
                           class="form-control <?= invalid($errors, 'penerbit') ?>" value="<?= e($data['penerbit']) ?>">
                    <div class="invalid-feedback"><?= e($errors['penerbit'] ?? '') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="tahun_terbit">Tahun Terbit</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" min="1901" max="<?= date('Y') ?>"
                           class="form-control <?= invalid($errors, 'tahun_terbit') ?>" value="<?= e($data['tahun_terbit']) ?>">
                    <div class="invalid-feedback"><?= e($errors['tahun_terbit'] ?? 'Tahun antara 1901 dan ' . date('Y') . '.') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="stok_total">Jumlah Eksemplar <span class="text-danger">*</span></label>
                    <input type="number" id="stok_total" name="stok_total" min="1" max="999" required
                           <?= $dipinjam > 0 ? 'data-min="' . $dipinjam . '"' : '' ?>
                           class="form-control <?= invalid($errors, 'stok_total') ?>" value="<?= e($data['stok_total']) ?>">
                    <div class="invalid-feedback"><?= e($errors['stok_total'] ?? 'Stok harus 1–999.') ?></div>
                    <?php if ($isEdit): ?><div class="form-text"><?= $dipinjam ?> sedang dipinjam.</div><?php endif; ?>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
