<?php
require __DIR__ . '/_init.php';
$stats = [
    'comics' => (int)db()->query("SELECT COUNT(*) FROM comics WHERE status <> 'arsip'")->fetchColumn(),
    'users' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'orders' => (int)db()->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'pending' => (int)db()->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
];
$recent = db()->query('SELECT o.id, o.kode_invoice, o.grand_total, o.status, o.created_at, u.nama_lengkap FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8')->fetchAll();
$pageTitle = 'Dashboard Admin — LAPOO';
require __DIR__ . '/_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><div><div class="text-uppercase small fw-bold text-warning">Panel pengelola</div><h1 class="section-heading mb-0">Dashboard</h1><p class="text-body-secondary mb-0">Ringkasan aktivitas toko LAPOO.</p></div><a href="<?= e(url('admin/comic_form.php')) ?>" class="btn btn-warning fw-bold">＋ Tambah manga</a></div>
<div class="row g-3 mb-4"><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="text-body-secondary small">Manga aktif/tersedia</div><div class="display-6 fw-bold"><?= $stats['comics'] ?></div></div></div><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="text-body-secondary small">Pelanggan</div><div class="display-6 fw-bold"><?= $stats['users'] ?></div></div></div><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="text-body-secondary small">Total pesanan</div><div class="display-6 fw-bold"><?= $stats['orders'] ?></div></div></div><div class="col-sm-6 col-xl-3"><div class="stat-card"><div class="text-body-secondary small">Menunggu tindakan</div><div class="display-6 fw-bold"><?= $stats['pending'] ?></div></div></div></div>
<div class="content-panel p-0 overflow-hidden"><div class="p-3 border-bottom"><h2 class="h5 fw-bold mb-0">Pesanan terbaru</h2></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Invoice</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody><?php if (!$recent): ?><tr><td class="ps-3 py-4 text-body-secondary" colspan="5">Belum ada pesanan.</td></tr><?php else: foreach ($recent as $order): ?><tr><td class="ps-3 fw-bold"><a href="<?= e(url('admin/orders.php')) ?>"><?= e($order['kode_invoice']) ?></a></td><td><?= e($order['nama_lengkap']) ?></td><td><?= e(date('d-m-Y', strtotime($order['created_at']))) ?></td><td><?= rupiah($order['grand_total']) ?></td><td><span class="badge text-bg-secondary"><?= e($order['status']) ?></span></td></tr><?php endforeach; endif; ?></tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
