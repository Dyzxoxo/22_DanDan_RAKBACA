<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$data   = ['kode_anggota' => '', 'nama' => '', 'telepon' => '', 'alamat' => '',
           'tanggal_daftar' => date('Y-m-d'), 'status' => 'Aktif'];

/** Kode anggota berikutnya, mis. AGT-008 */
function kode_anggota_baru(): string
{
    $max = db()->query("SELECT COALESCE(MAX(CAST(SUBSTRING(kode_anggota, 5) AS UNSIGNED)), 0) FROM anggota")->fetchColumn();
    return 'AGT-' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
}

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM anggota WHERE id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Anggota tidak ditemukan.');
        redirect('anggota/index.php');
    }
} else {
    $data['kode_anggota'] = kode_anggota_baru();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['nama', 'telepon', 'alamat', 'tanggal_daftar', 'status'] as $f) {
        $data[$f] = post($f);
    }

    if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $errors['nama'] = 'Nama wajib diisi (maks. 100 karakter).';
    }
    if ($data['telepon'] !== '' && !preg_match('/^\+?\d{10,15}$/', $data['telepon'])) {
        $errors['telepon'] = 'Nomor telepon harus 10–15 digit angka.';
    }
    if (mb_strlen($data['alamat']) > 255) {
        $errors['alamat'] = 'Alamat maksimal 255 karakter.';
    }
    if (!is_valid_date($data['tanggal_daftar']) || $data['tanggal_daftar'] > date('Y-m-d')) {
        $errors['tanggal_daftar'] = 'Tanggal daftar tidak valid / tidak boleh di masa depan.';
    }
    if (!in_array($data['status'], ['Aktif', 'Nonaktif'], true)) {
        $errors['status'] = 'Status tidak valid.';
    }

    if (!$errors) {
        if ($isEdit) {
            db()->prepare('UPDATE anggota SET nama=?, telepon=?, alamat=?, tanggal_daftar=?, status=? WHERE id=?')
                ->execute([$data['nama'], $data['telepon'] ?: null, $data['alamat'] ?: null,
                           $data['tanggal_daftar'], $data['status'], $id]);
            flash('success', 'Data anggota berhasil diperbarui.');
        } else {
            $data['kode_anggota'] = kode_anggota_baru();
            db()->prepare('INSERT INTO anggota (kode_anggota, nama, telepon, alamat, tanggal_daftar, status)
                           VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$data['kode_anggota'], $data['nama'], $data['telepon'] ?: null,
                           $data['alamat'] ?: null, $data['tanggal_daftar'], $data['status']]);
            flash('success', 'Anggota ' . $data['kode_anggota'] . ' berhasil ditambahkan.');
        }
        redirect('anggota/index.php');
    }
}

$pageTitle  = $isEdit ? 'Edit Anggota' : 'Tambah Anggota';
$activeMenu = 'anggota';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:760px">
    <div class="card-body">
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Anggota</label>
                    <input type="text" class="form-control" value="<?= e($data['kode_anggota']) ?>" readonly disabled>
                    <div class="form-text">Dibuat otomatis.</div>
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="nama">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="nama" name="nama" maxlength="100" required
                           class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($data['nama']) ?>">
                    <div class="invalid-feedback"><?= e($errors['nama'] ?? 'Nama wajib diisi.') ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="telepon">Telepon</label>
                    <input type="tel" id="telepon" name="telepon" maxlength="15" data-rule="phone" placeholder="08xxxxxxxxxx"
                           class="form-control <?= isset($errors['telepon']) ? 'is-invalid' : '' ?>" value="<?= e($data['telepon']) ?>">
                    <div class="invalid-feedback"><?= e($errors['telepon'] ?? 'Nomor telepon harus 10–15 digit angka.') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="tanggal_daftar">Tgl. Daftar <span class="text-danger">*</span></label>
                    <input type="date" id="tanggal_daftar" name="tanggal_daftar" required max="<?= date('Y-m-d') ?>"
                           class="form-control <?= isset($errors['tanggal_daftar']) ? 'is-invalid' : '' ?>" value="<?= e($data['tanggal_daftar']) ?>">
                    <div class="invalid-feedback"><?= e($errors['tanggal_daftar'] ?? 'Tanggal wajib diisi dan tidak di masa depan.') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option <?= $data['status'] === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option <?= $data['status'] === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="alamat">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2" maxlength="255"
                              class="form-control <?= isset($errors['alamat']) ? 'is-invalid' : '' ?>"><?= e($data['alamat']) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['alamat'] ?? '') ?></div>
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
