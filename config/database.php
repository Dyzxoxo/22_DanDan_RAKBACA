<?php
/**
 * Konfigurasi koneksi database (PDO).
 * Sesuaikan dengan pengaturan MySQL di XAMPP Anda.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'rakbaca');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP default: kosong

define('APP_NAME', 'RakBaca');
define('LAMA_PINJAM_DEFAULT', 7); // hari

date_default_timezone_set('Asia/Jakarta');

/**
 * Mengembalikan satu instance PDO untuk seluruh request.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statement asli
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<h3>Koneksi database gagal.</h3><p>Pastikan MySQL di XAMPP aktif dan database <b>'
                . DB_NAME . '</b> sudah diimpor.</p><small>' . htmlspecialchars($e->getMessage()) . '</small>');
        }
    }
    return $pdo;
}
