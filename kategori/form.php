<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$data   = ['nama' => '', 'deskripsi' => ''];
$errors = [];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM kategori WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Kategori tidak ditemukan.');
        redirect('kategori/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['nama']      = post('nama');
    $data['deskripsi'] = post('deskripsi');

    // Validasi sisi server
    if ($data['nama'] === '' || mb_strlen($data['nama']) > 60) {
        $errors['nama'] = 'Nama kategori wajib diisi (maks. 60 karakter).';
    }
    if (mb_strlen($data['deskripsi']) > 255) {
        $errors['deskripsi'] = 'Deskripsi maksimal 255 karakter.';
    }
    $cek = db()->prepare('SELECT COUNT(*) FROM kategori WHERE nama = ? AND id <> ?');
    $cek->execute([$data['nama'], $id]);
    if ($cek->fetchColumn() > 0) {
        $errors['nama'] = 'Nama kategori sudah digunakan.';
    }

    if (!$errors) {
        if ($isEdit) {
            $stmt = db()->prepare('UPDATE kategori SET nama = ?, deskripsi = ? WHERE id = ?');
            $stmt->execute([$data['nama'], $data['deskripsi'] ?: null, $id]);
            flash('success', 'Kategori berhasil diperbarui.');
        } else {
            $stmt = db()->prepare('INSERT INTO kategori (nama, deskripsi) VALUES (?, ?)');
            $stmt->execute([$data['nama'], $data['deskripsi'] ?: null]);
            flash('success', 'Kategori berhasil ditambahkan.');
        }
        redirect('kategori/index.php');
    }
}

$pageTitle  = $isEdit ? 'Edit Kategori' : 'Tambah Kategori';
$activeMenu = 'kategori';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:640px">
    <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="nama">Nama Kategori <span class="text-danger">*</span></label>
                <input type="text" id="nama" name="nama" maxlength="60" required
                       class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($data['nama']) ?>">
                <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama kategori wajib diisi.') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="255"
                          class="form-control <?= isset($errors['deskripsi']) ? 'is-invalid' : '' ?>"><?= e($data['deskripsi']) ?></textarea>
                <div class="invalid-feedback"><?= e($errors['deskripsi'] ?? '') ?></div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
