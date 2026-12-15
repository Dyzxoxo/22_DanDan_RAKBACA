<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$data   = ['nama' => '', 'username' => ''];

if ($isEdit) {
    $stmt = db()->prepare('SELECT id, nama, username FROM pengguna WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Akun tidak ditemukan.');
        redirect('pengguna/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['nama']     = post('nama');
    $data['username'] = strtolower(post('username'));
    $password         = $_POST['password'] ?? '';
    $confirm          = $_POST['password_confirm'] ?? '';

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $errors['nama'] = 'Nama wajib diisi (maks. 100 karakter).';
    }
    if (!preg_match('/^[a-z0-9_]{4,30}$/', $data['username'])) {
        $errors['username'] = 'Username 4–30 karakter: huruf kecil, angka, atau _.';
    } else {
        $cek = db()->prepare('SELECT COUNT(*) FROM pengguna WHERE username = ? AND id <> ?');
        $cek->execute([$data['username'], $id]);
        if ($cek->fetchColumn() > 0) $errors['username'] = 'Username sudah dipakai.';
    }
    // Password wajib saat tambah; opsional saat edit (kosong = tidak diubah)
    if (!$isEdit || $password !== '') {
        if (strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'Konfirmasi password tidak sama.';
        }
    }

    if (!$errors) {
        if ($isEdit) {
            if ($password !== '') {
                db()->prepare('UPDATE pengguna SET nama=?, username=?, password_hash=? WHERE id=?')
                    ->execute([$data['nama'], $data['username'], password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                db()->prepare('UPDATE pengguna SET nama=?, username=? WHERE id=?')
                    ->execute([$data['nama'], $data['username'], $id]);
            }
            if ($id === current_user()['id']) {   // perbarui data sesi bila mengedit akun sendiri
                $_SESSION['user']['nama']     = $data['nama'];
                $_SESSION['user']['username'] = $data['username'];
            }
            flash('success', 'Akun pengelola berhasil diperbarui.');
        } else {
            db()->prepare('INSERT INTO pengguna (nama, username, password_hash) VALUES (?, ?, ?)')
                ->execute([$data['nama'], $data['username'], password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Akun pengelola berhasil dibuat.');
        }
        redirect('pengguna/index.php');
    }
}

$pageTitle  = $isEdit ? 'Edit Pengelola' : 'Tambah Pengelola';
$activeMenu = 'pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:640px">
    <div class="card-body">
        <form method="post" class="needs-validation" novalidate autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="nama">Nama Lengkap <span class="text-danger">*</span></label>
                <input type="text" id="nama" name="nama" maxlength="100" required
                       class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($data['nama']) ?>">
                <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama wajib diisi.') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                <input type="text" id="username" name="username" maxlength="30" required data-rule="username"
                       class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" value="<?= e($data['username']) ?>">
                <div class="invalid-feedback"><?= e($errors['username'] ?? 'Username 4–30 karakter: huruf kecil, angka, atau _.') ?></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="password">Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                    <div class="input-group has-validation">
                        <input type="password" id="password" name="password" minlength="6" <?= $isEdit ? '' : 'required' ?>
                               class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" autocomplete="new-password">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="password"><i class="bi bi-eye"></i></button>
                        <div class="invalid-feedback"><?= e($errors['password'] ?? 'Password minimal 6 karakter.') ?></div>
                    </div>
                    <?php if ($isEdit): ?><div class="form-text">Kosongkan bila tidak ingin mengubah password.</div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirm">Konfirmasi Password</label>
                    <input type="password" id="password_confirm" name="password_confirm"
                           class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" autocomplete="new-password">
                    <div class="invalid-feedback"><?= e($errors['password_confirm'] ?? 'Konfirmasi password tidak sama.') ?></div>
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
