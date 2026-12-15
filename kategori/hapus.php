<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('kategori/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
try {
    $stmt = db()->prepare('DELETE FROM kategori WHERE id = ?');
    $stmt->execute([$id]);
    flash($stmt->rowCount() ? 'success' : 'warning',
          $stmt->rowCount() ? 'Kategori berhasil dihapus.' : 'Kategori tidak ditemukan.');
} catch (PDOException $e) {
    if (!is_constraint_error($e)) throw $e;
    flash('danger', 'Kategori tidak dapat dihapus karena masih dipakai oleh data buku.');
}
redirect('kategori/index.php');
