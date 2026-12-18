<?php
$pageTitle = $pageTitle ?? 'LAPOO — Toko Manga';
$me = current_user();
$cartCount = $me && $me['role'] === 'customer' ? cart_count((int)$me['id']) : 0;
$flash = get_flash();
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4b400">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top lapoo-navbar shadow-sm">
    <div class="container">
        <a class="navbar-brand lapoo-brand" href="<?= e(url('index.php')) ?>">LAPOO<span>.</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <form class="d-flex lapoo-search mx-lg-auto my-3 my-lg-0" action="<?= e(url('index.php')) ?>" method="get" role="search">
                <input class="form-control" type="search" name="q" placeholder="Cari judul manga atau penulis..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Cari manga">
                <button class="btn btn-warning fw-semibold" type="submit">Cari</button>
            </form>
            <div class="d-flex flex-wrap align-items-center gap-2 ms-lg-3 pb-3 pb-lg-0">
                <button type="button" class="btn btn-outline-secondary btn-sm theme-toggle" id="themeToggle" aria-label="Aktifkan mode gelap"><i class="bi bi-moon-fill theme-icon" aria-hidden="true"></i></button>
                <?php if ($me): ?>
                    <?php if ($me['role'] === 'admin'): ?>
                        <a class="btn btn-outline-dark btn-sm" href="<?= e(url('admin/index.php')) ?>">Dashboard</a>
                    <?php else: ?>
                        <a class="btn btn-outline-dark btn-sm cart-nav" href="<?= e(url('cart.php')) ?>"><i class="bi bi-cart-fill me-1" aria-hidden="true"></i>Keranjang <span class="badge text-bg-warning"><?= $cartCount ?></span></a>
                        <a class="btn btn-outline-dark btn-sm" href="<?= e(url('my_orders.php')) ?>">Pesanan</a>
                    <?php endif; ?>
                    <span class="small text-body-secondary">Hai, <?= e($me['nama_lengkap']) ?></span>
                    <form method="post" action="<?= e(url('logout.php')) ?>" class="d-inline"><?= csrf_field() ?><button class="btn btn-warning btn-sm fw-semibold" type="submit">Keluar</button></form>
                <?php else: ?>
                    <a class="btn btn-outline-dark btn-sm" href="<?= e(url('login.php')) ?>">Masuk</a>
                    <a class="btn btn-warning btn-sm fw-semibold" href="<?= e(url('register.php')) ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main>
<div class="container pt-3">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>
</div>
