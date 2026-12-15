<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('pengguna/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id === current_user()['id']) {
    flash('danger', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
    redirect('pengguna/index.php');
}

// Riwayat peminjaman yang dicatat akun ini tetap ada (pengguna_id menjadi NULL)
$stmt = db()->prepare('DELETE FROM pengguna WHERE id = ?');
$stmt->execute([$id]);
flash($stmt->rowCount() ? 'success' : 'warning',
      $stmt->rowCount() ? 'Akun pengelola berhasil dihapus.' : 'Akun tidak ditemukan.');
redirect('pengguna/index.php');
