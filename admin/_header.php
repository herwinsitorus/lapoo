<?php
$pageTitle = $pageTitle ?? 'Dashboard Admin — LAPOO';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<nav class="navbar lapoo-navbar shadow-sm">
    <div class="container">
        <a class="navbar-brand lapoo-brand" href="<?= e(url('admin/index.php')) ?>">LAPOO<span>.</span> <small class="fs-6 fw-normal text-body-secondary">Admin</small></a>
        <div class="d-flex gap-2 align-items-center">
            <button class="btn btn-outline-secondary btn-sm theme-toggle" id="themeToggle" type="button">
                <span class="theme-icon"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-moon-fill" viewBox="0 0 16 16">
  <path d="M6 .278a.77.77 0 0 1 .08.858 7.2 7.2 0 0 0-.878 3.46c0 4.021 3.278 7.277 7.318 7.277q.792-.001 1.533-.16a.79.79 0 0 1 .81.316.73.73 0 0 1-.031.893A8.35 8.35 0 0 1 8.344 16C3.734 16 0 12.286 0 7.71 0 4.266 2.114 1.312 5.124.06A.75.75 0 0 1 6 .278"/>
</svg></span>
            </button>
            <a class="btn btn-outline-dark btn-sm" href="<?= e(url('index.php')) ?>">Lihat toko</a>
            <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <button class="btn btn-warning btn-sm fw-semibold" type="submit">Keluar</button>
            </form>
        </div>
    </div>
</nav>
<div class="container my-4">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <aside class="col-lg-3">
            <div class="content-panel p-3">
                <div class="fw-bold mb-2">MENU ADMIN</div>
                <a class="admin-sidebar-link" href="<?= e(url('admin/index.php')) ?>">▦ Dashboard</a>
                <a class="admin-sidebar-link" href="<?= e(url('admin/comics.php')) ?>">▤ Kelola manga</a>
                <a class="admin-sidebar-link" href="<?= e(url('admin/orders.php')) ?>">▣ Kelola pesanan</a>
                <a class="admin-sidebar-link" href="<?= e(url('admin/users.php')) ?>">♙ Kelola pengguna</a>
            </div>
        </aside>
        <section class="col-lg-9">