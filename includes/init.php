<?php
/**
 * Bootstrap aplikasi: sesi, koneksi DB, dan fungsi bantu.
 * Di-include di baris pertama setiap halaman.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/* ---------- URL dasar (otomatis, mis. /rakbaca) ---------- */
function base_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root    = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        if ($docroot !== '' && stripos($root, $docroot) === 0) {
            $base = rtrim(substr($root, strlen($docroot)), '/');
        } else {
            $base = '/rakbaca';
        }
    }
    return $base . '/' . ltrim($path, '/');
}

/* ---------- Keamanan output ---------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

/* ---------- Flash message ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Autentikasi ---------- */
function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}

/* ---------- Input ---------- */
function post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function is_valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function tgl(?string $date): string
{
    if (!$date) return '-';
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    $nbsp = "\u{00A0}"; // spasi tak terputus agar tanggal tidak terpotong baris
    return date('j', $t) . $nbsp . $bulan[(int) date('n', $t)] . $nbsp . date('Y', $t);
}

/* ---------- Logika peminjaman ---------- */

/** Ubah status 'Dipinjam' menjadi 'Terlambat' bila sudah lewat batas kembali. */
function sync_status_terlambat(): void
{
    db()->prepare("UPDATE peminjaman SET status = 'Terlambat'
                   WHERE status = 'Dipinjam' AND batas_kembali < CURDATE()")->execute();
}

/** Badge Bootstrap sesuai status peminjaman. */
function status_badge(string $status): string
{
    $map = ['Dipinjam' => 'primary', 'Terlambat' => 'danger', 'Dikembalikan' => 'success'];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $color . '">' . e($status) . '</span>';
}

/** Apakah exception PDO berasal dari pelanggaran constraint (FK / UNIQUE). */
function is_constraint_error(PDOException $e): bool
{
    return $e->getCode() === '23000';
}
