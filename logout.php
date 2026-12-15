<?php
require_once __DIR__ . '/includes/init.php';

// Logout hanya lewat POST + token CSRF agar tidak bisa dipicu dari link luar
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}
verify_csrf();

// Kosongkan seluruh data sesi lalu ganti ID sesi (sesi lama dihancurkan)
$_SESSION = [];
session_regenerate_id(true);

flash('success', 'Anda berhasil logout.');
redirect('login.php');
