<?php
/**
 * Hapus transaksi. Bila transaksi masih aktif, stok buku dikembalikan.
 */
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('peminjaman/index.php');
verify_csrf();

$pdo = db();
$id  = (int) ($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT kode, buku_id, status FROM peminjaman WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $pinjam = $stmt->fetch();

    if (!$pinjam) {
        $pdo->rollBack();
        flash('warning', 'Transaksi tidak ditemukan.');
        redirect('peminjaman/index.php');
    }

    if ($pinjam['status'] !== 'Dikembalikan') {
        $pdo->prepare('UPDATE buku SET stok_tersedia = LEAST(stok_tersedia + 1, stok_total) WHERE id = ?')
            ->execute([$pinjam['buku_id']]);
    }
    $pdo->prepare('DELETE FROM peminjaman WHERE id = ?')->execute([$id]);
    $pdo->commit();
    flash('success', "Transaksi {$pinjam['kode']} berhasil dihapus.");
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
redirect('peminjaman/index.php');
