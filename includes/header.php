<?php
/**
 * Layout atas: <head>, sidebar (desktop), offcanvas (mobile), topbar.
 * Variabel yang dipakai: $pageTitle, $activeMenu
 */
$pageTitle  = $pageTitle  ?? 'Dasbor';
$activeMenu = $activeMenu ?? '';
$user       = current_user();

$menus = [
    'dashboard'  => ['Dasbor',      'bi-speedometer2',      'dashboard.php'],
    'peminjaman' => ['Peminjaman',  'bi-arrow-left-right',  'peminjaman/index.php'],
    'buku'       => ['Buku',        'bi-book',              'buku/index.php'],
    'anggota'    => ['Anggota',     'bi-people',            'anggota/index.php'],
    'kategori'   => ['Kategori',    'bi-tags',              'kategori/index.php'],
    'penulis'    => ['Penulis',     'bi-pen',               'penulis/index.php'],
    'pengguna'   => ['Pengelola',   'bi-person-gear',       'pengguna/index.php'],
];

function render_menu(array $menus, string $active): void
{
    foreach ($menus as $key => [$label, $icon, $path]) {
        $cls = $key === $active ? ' active' : '';
        echo '<a class="nav-link' . $cls . '" href="' . e(base_url($path)) . '">'
           . '<i class="bi ' . $icon . '"></i><span>' . e($label) . '</span></a>';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link href="<?= e(base_url('assets/vendor/bootstrap/css/bootstrap.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>" rel="stylesheet">
    <link href="<?= e(base_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
    <!-- Sidebar desktop -->
    <aside class="sidebar d-none d-lg-flex flex-column">
        <a href="<?= e(base_url('dashboard.php')) ?>" class="brand">
            <i class="bi bi-book-half"></i> <?= APP_NAME ?>
        </a>
        <small class="brand-sub">Perpustakaan Taman Baca</small>
        <nav class="nav flex-column mt-3"><?php render_menu($menus, $activeMenu); ?></nav>
    </aside>

    <!-- Sidebar mobile (offcanvas) -->
    <div class="offcanvas offcanvas-start sidebar-mobile" tabindex="-1" id="sidebarMobile">
        <div class="offcanvas-header">
            <span class="brand"><i class="bi bi-book-half"></i> <?= APP_NAME ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body">
            <nav class="nav flex-column"><?php render_menu($menus, $activeMenu); ?></nav>
        </div>
    </div>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-outline-secondary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile" aria-label="Menu">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <div class="dropdown ms-auto">
                <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i>
                    <span class="d-none d-sm-inline"><?= e($user['nama'] ?? '') ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><span class="dropdown-item-text small text-muted">@<?= e($user['username'] ?? '') ?></span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= e(base_url('logout.php')) ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i> Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="content">
            <?php foreach (get_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($f['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endforeach; ?>
