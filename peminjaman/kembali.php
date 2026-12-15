<?php
/**
 * Proses pengembalian buku: set tanggal kembali = hari ini,
 * status = Dikembalikan, dan stok buku bertambah 1 (dalam satu transaksi DB).
 */
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('peminjaman/index.php');
verify_csrf();

$pdo = db();
$id  = (int) ($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, kode, buku_id, batas_kembali FROM peminjaman
                           WHERE id = ? AND status IN ('Dipinjam','Terlambat') FOR UPDATE");
    $stmt->execute([$id]);
    $pinjam = $stmt->fetch();

    if (!$pinjam) {
        $pdo->rollBack();
        flash('warning', 'Transaksi tidak ditemukan atau sudah dikembalikan.');
        redirect('peminjaman/index.php');
    }

    $pdo->prepare("UPDATE peminjaman SET tanggal_kembali = CURDATE(), status = 'Dikembalikan' WHERE id = ?")
        ->execute([$id]);
    $pdo->prepare('UPDATE buku SET stok_tersedia = LEAST(stok_tersedia + 1, stok_total) WHERE id = ?')
        ->execute([$pinjam['buku_id']]);
    $pdo->commit();

    $telat = (int) floor((strtotime(date('Y-m-d')) - strtotime($pinjam['batas_kembali'])) / 86400);
    $pesan = "Buku pada transaksi {$pinjam['kode']} berhasil dikembalikan.";
    if ($telat > 0) $pesan .= " Terlambat $telat hari.";
    flash($telat > 0 ? 'warning' : 'success', $pesan);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
redirect('peminjaman/index.php');
