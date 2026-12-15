<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

const MAKS_PINJAM_AKTIF = 3;   // batas buku yang boleh dipinjam bersamaan per anggota

$pdo    = db();
$id     = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$errors = [];
$today  = date('Y-m-d');
$data   = [
    'anggota_id'      => '',
    'buku_id'         => (string) (int) ($_GET['buku_id'] ?? 0),   // bisa diisi dari tombol "Pinjamkan"
    'tanggal_pinjam'  => $today,
    'batas_kembali'   => date('Y-m-d', strtotime('+' . LAMA_PINJAM_DEFAULT . ' days')),
    'tanggal_kembali' => '',
    'catatan'         => '',
    'status'          => 'Dipinjam',
];
if ($data['buku_id'] === '0') $data['buku_id'] = '';

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT p.*, b.judul, b.isbn FROM peminjaman p JOIN buku b ON b.id = p.buku_id WHERE p.id = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    if (!$data) {
        flash('danger', 'Transaksi tidak ditemukan.');
        redirect('peminjaman/index.php');
    }
}
$sudahKembali = $isEdit && $data['status'] === 'Dikembalikan';

// Pilihan anggota: yang aktif (+ anggota transaksi ini saat edit)
$stmt = $pdo->prepare("SELECT id, kode_anggota, nama FROM anggota WHERE status = 'Aktif' OR id = ? ORDER BY nama");
$stmt->execute([(int) $data['anggota_id']]);
$anggotaList = $stmt->fetchAll();

// Pilihan buku (hanya untuk transaksi baru)
$bukuList = $isEdit ? [] : $pdo->query('SELECT id, judul, isbn, stok_tersedia FROM buku ORDER BY judul')->fetchAll();

/** Kode transaksi berikutnya, mis. PJM-0010 */
function kode_pinjam_baru(PDO $pdo): string
{
    $max = $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(kode, 5) AS UNSIGNED)), 0) FROM peminjaman")->fetchColumn();
    return 'PJM-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data['anggota_id']     = post('anggota_id');
    $data['tanggal_pinjam'] = post('tanggal_pinjam');
    $data['batas_kembali']  = post('batas_kembali');
    $data['catatan']        = post('catatan');
    if (!$isEdit) $data['buku_id'] = post('buku_id');
    if ($sudahKembali) $data['tanggal_kembali'] = post('tanggal_kembali');

    // --- Validasi sisi server ---
    $anggotaIds = array_map('intval', array_column($anggotaList, 'id'));
    if (!in_array((int) $data['anggota_id'], $anggotaIds, true)) {
        $errors['anggota_id'] = 'Pilih anggota yang aktif.';
    }
    if (!is_valid_date($data['tanggal_pinjam']) || $data['tanggal_pinjam'] > $today) {
        $errors['tanggal_pinjam'] = 'Tanggal pinjam tidak valid / tidak boleh di masa depan.';
    }
    if (!is_valid_date($data['batas_kembali'])) {
        $errors['batas_kembali'] = 'Batas kembali tidak valid.';
    } elseif (!isset($errors['tanggal_pinjam']) && $data['batas_kembali'] < $data['tanggal_pinjam']) {
        $errors['batas_kembali'] = 'Batas kembali tidak boleh sebelum tanggal pinjam.';
    }
    if ($sudahKembali && (!is_valid_date($data['tanggal_kembali'])
            || $data['tanggal_kembali'] < $data['tanggal_pinjam'] || $data['tanggal_kembali'] > $today)) {
        $errors['tanggal_kembali'] = 'Tanggal kembali harus antara tanggal pinjam dan hari ini.';
    }
    if (mb_strlen($data['catatan']) > 255) {
        $errors['catatan'] = 'Catatan maksimal 255 karakter.';
    }

    // Batas jumlah pinjaman aktif per anggota
    if (!isset($errors['anggota_id']) && !$sudahKembali) {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM peminjaman
                              WHERE anggota_id = ? AND status IN ('Dipinjam','Terlambat') AND id <> ?");
        $cek->execute([(int) $data['anggota_id'], $id]);
        if ($cek->fetchColumn() >= MAKS_PINJAM_AKTIF) {
            $errors['anggota_id'] = 'Anggota sudah meminjam ' . MAKS_PINJAM_AKTIF . ' buku. Kembalikan dulu sebelum meminjam lagi.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                // Status dihitung ulang dari tanggal
                if ($sudahKembali) {
                    $status = 'Dikembalikan';
                } else {
                    $status = $data['batas_kembali'] < $today ? 'Terlambat' : 'Dipinjam';
                }
                $pdo->prepare('UPDATE peminjaman SET anggota_id=?, tanggal_pinjam=?, batas_kembali=?,
                               tanggal_kembali=?, status=?, catatan=? WHERE id=?')
                    ->execute([(int) $data['anggota_id'], $data['tanggal_pinjam'], $data['batas_kembali'],
                               $sudahKembali ? $data['tanggal_kembali'] : null, $status,
                               $data['catatan'] ?: null, $id]);
                $pdo->commit();
                flash('success', 'Transaksi ' . $data['kode'] . ' berhasil diperbarui.');
                redirect('peminjaman/index.php');
            }

            // --- Transaksi baru: kunci baris buku agar stok tidak bentrok ---
            $stmt = $pdo->prepare('SELECT judul, stok_tersedia FROM buku WHERE id = ? FOR UPDATE');
            $stmt->execute([(int) $data['buku_id']]);
            $buku = $stmt->fetch();

            if (!$buku) {
                $errors['buku_id'] = 'Pilih buku yang valid.';
            } elseif ((int) $buku['stok_tersedia'] < 1) {
                $errors['buku_id'] = 'Stok buku "' . $buku['judul'] . '" sedang habis.';
            }

            if ($errors) {
                $pdo->rollBack();
            } else {
                $kode   = kode_pinjam_baru($pdo);
                $status = $data['batas_kembali'] < $today ? 'Terlambat' : 'Dipinjam';
                $pdo->prepare('INSERT INTO peminjaman (kode, anggota_id, buku_id, pengguna_id, tanggal_pinjam,
                               batas_kembali, status, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$kode, (int) $data['anggota_id'], (int) $data['buku_id'], current_user()['id'],
                               $data['tanggal_pinjam'], $data['batas_kembali'], $status, $data['catatan'] ?: null]);
                $pdo->prepare('UPDATE buku SET stok_tersedia = stok_tersedia - 1 WHERE id = ?')
                    ->execute([(int) $data['buku_id']]);
                $pdo->commit();
                flash('success', "Peminjaman $kode berhasil dicatat. Stok buku berkurang 1.");
                redirect('peminjaman/index.php');
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

$pageTitle  = $isEdit ? 'Edit Peminjaman ' . $data['kode'] : 'Peminjaman Baru';
$activeMenu = 'peminjaman';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:820px">
    <div class="card-body">
        <?php if ($isEdit): ?>
            <div class="d-flex flex-wrap gap-3 align-items-center mb-3 p-3 bg-light rounded">
                <div><small class="text-muted d-block">Kode</small><code><?= e($data['kode']) ?></code></div>
                <div><small class="text-muted d-block">Buku</small><strong><?= e($data['judul']) ?></strong> <small class="text-muted">(<?= e($data['isbn']) ?>)</small></div>
                <div><small class="text-muted d-block">Status</small><?= status_badge($data['status']) ?></div>
            </div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="anggota_id">Anggota <span class="text-danger">*</span></label>
                    <select id="anggota_id" name="anggota_id" required class="form-select <?= isset($errors['anggota_id']) ? 'is-invalid' : '' ?>">
                        <option value="">-- Pilih anggota --</option>
                        <?php foreach ($anggotaList as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" <?= (int) $data['anggota_id'] === (int) $a['id'] ? 'selected' : '' ?>>
                                <?= e($a['kode_anggota'] . ' · ' . $a['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['anggota_id'] ?? 'Pilih anggota.') ?></div>
                </div>

                <?php if (!$isEdit): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="buku_id">Buku <span class="text-danger">*</span></label>
                        <select id="buku_id" name="buku_id" required class="form-select <?= isset($errors['buku_id']) ? 'is-invalid' : '' ?>">
                            <option value="">-- Pilih buku --</option>
                            <?php foreach ($bukuList as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" data-stok="<?= (int) $b['stok_tersedia'] ?>"
                                    <?= (int) $data['buku_id'] === (int) $b['id'] ? 'selected' : '' ?>
                                    <?= $b['stok_tersedia'] < 1 ? 'disabled' : '' ?>>
                                    <?= e($b['judul']) ?> (stok <?= (int) $b['stok_tersedia'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback"><?= e($errors['buku_id'] ?? 'Pilih buku.') ?></div>
                        <div id="infoStok" class="form-text"></div>
                    </div>
                <?php endif; ?>

                <div class="col-6 col-md-4">
                    <label class="form-label" for="tanggal_pinjam">Tanggal Pinjam <span class="text-danger">*</span></label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" required max="<?= $today ?>"
                           class="form-control <?= isset($errors['tanggal_pinjam']) ? 'is-invalid' : '' ?>" value="<?= e($data['tanggal_pinjam']) ?>">
                    <div class="invalid-feedback"><?= e($errors['tanggal_pinjam'] ?? 'Tanggal pinjam wajib dan tidak di masa depan.') ?></div>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label" for="batas_kembali">Batas Kembali <span class="text-danger">*</span></label>
                    <input type="date" id="batas_kembali" name="batas_kembali" required data-lama="<?= LAMA_PINJAM_DEFAULT ?>"
                           class="form-control <?= isset($errors['batas_kembali']) ? 'is-invalid' : '' ?>" value="<?= e($data['batas_kembali']) ?>">
                    <div class="invalid-feedback"><?= e($errors['batas_kembali'] ?? 'Batas kembali wajib diisi.') ?></div>
                    <div class="form-text">Otomatis +<?= LAMA_PINJAM_DEFAULT ?> hari dari tanggal pinjam.</div>
                </div>
                <?php if ($sudahKembali): ?>
                    <div class="col-6 col-md-4">
                        <label class="form-label" for="tanggal_kembali">Tanggal Kembali <span class="text-danger">*</span></label>
                        <input type="date" id="tanggal_kembali" name="tanggal_kembali" required max="<?= $today ?>"
                               class="form-control <?= isset($errors['tanggal_kembali']) ? 'is-invalid' : '' ?>" value="<?= e($data['tanggal_kembali']) ?>">
                        <div class="invalid-feedback"><?= e($errors['tanggal_kembali'] ?? 'Tanggal kembali wajib diisi.') ?></div>
                    </div>
                <?php endif; ?>
                <div class="col-12">
                    <label class="form-label" for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="2" maxlength="255" placeholder="mis. kondisi buku, keperluan"
                              class="form-control <?= isset($errors['catatan']) ? 'is-invalid' : '' ?>"><?= e($data['catatan']) ?></textarea>
                    <div class="invalid-feedback"><?= e($errors['catatan'] ?? '') ?></div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary"><i class="bi bi-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Catat Peminjaman' ?></button>
                <a href="index.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
