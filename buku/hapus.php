<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('buku/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);

// Tolak bila buku masih dipinjam
$cek = db()->prepare("SELECT COUNT(*) FROM peminjaman WHERE buku_id = ? AND status IN ('Dipinjam','Terlambat')");
$cek->execute([$id]);
if ($cek->fetchColumn() > 0) {
    flash('danger', 'Buku tidak dapat dihapus karena masih ada eksemplar yang dipinjam.');
    redirect('buku/index.php');
}

try {
    $stmt = db()->prepare('DELETE FROM buku WHERE id = ?');
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'success' : 'warning',
          $stmt->rowCount() ? 'Buku berhasil dihapus.' : 'Buku tidak ditemukan.');
} catch (PDOException $e) {
    if (!is_constraint_error($e)) throw $e;
    flash('danger', 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman. Hapus riwayatnya terlebih dahulu.');
}
redirect('buku/index.php');
