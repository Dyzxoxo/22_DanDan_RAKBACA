<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('penulis/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
try {
    $stmt = db()->prepare('DELETE FROM penulis WHERE id = ?');
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'success' : 'warning',
          $stmt->rowCount() ? 'Penulis berhasil dihapus.' : 'Penulis tidak ditemukan.');
} catch (PDOException $e) {
    if (!is_constraint_error($e)) throw $e;
    flash('danger', 'Penulis tidak dapat dihapus karena masih memiliki buku di koleksi.');
}
redirect('penulis/index.php');
