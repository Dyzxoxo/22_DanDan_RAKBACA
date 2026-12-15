<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('anggota/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

$cek = db()->prepare("SELECT COUNT(*) FROM peminjaman WHERE anggota_id = ? AND status IN ('Dipinjam','Terlambat')");
$cek->execute([$id]);
if ($cek->fetchColumn() > 0) {
    flash('danger', 'Anggota tidak dapat dihapus karena masih meminjam buku.');
    redirect('anggota/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM anggota WHERE id = ?');
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'success' : 'warning',
          $stmt->rowCount() ? 'Anggota berhasil dihapus.' : 'Anggota tidak ditemukan.');
} catch (PDOException $e) {
    if (!is_constraint_error($e)) throw $e;
    flash('danger', 'Anggota memiliki riwayat peminjaman. Ubah statusnya menjadi Nonaktif sebagai gantinya.');
}
redirect('anggota/index.php');
