<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$data   = ['nama' => '', 'asal' => ''];
$errors = [];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM penulis WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Penulis tidak ditemukan.');
        redirect('penulis/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['nama'] = post('nama');
    $data['asal'] = post('asal');

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $errors['nama'] = 'Nama penulis wajib diisi (maks. 100 karakter).';
    }
    if (mb_strlen($data['asal']) > 60) {
        $errors['asal'] = 'Asal maksimal 60 karakter.';
    }

    if (!$errors) {
        if ($isEdit) {
            db()->prepare('UPDATE penulis SET nama = ?, asal = ? WHERE id = ?')
                ->execute([$data['nama'], $data['asal'] ?: null, $id]);
            flash('success', 'Data penulis berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO penulis (nama, asal) VALUES (?, ?)')
                ->execute([$data['nama'], $data['asal'] ?: null]);
            flash('success', 'Penulis berhasil ditambahkan.');
        }
        redirect('penulis/index.php');
    }
}

$pageTitle  = $isEdit ? 'Edit Penulis' : 'Tambah Penulis';
$activeMenu = 'penulis';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:640px">
    <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="nama">Nama Penulis <span class="text-danger">*</span></label>
                <input type="text" id="nama" name="nama" maxlength="100" required
                       class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($data['nama']) ?>">
                <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama penulis wajib diisi.') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="asal">Asal / Kota</label>
                <input type="text" id="asal" name="asal" maxlength="60"
                       class="form-control <?= isset($errors['asal']) ? 'is-invalid' : '' ?>" value="<?= e($data['asal']) ?>">
                <div class="invalid-feedback"><?= e($errors['asal'] ?? '') ?></div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
