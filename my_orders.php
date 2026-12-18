<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
if ($user['role'] !== 'customer') redirect('admin/index.php');
$stmt = db()->prepare('SELECT id, kode_invoice, grand_total, metode_bayar, status, created_at, bukti_bayar FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();
$pageTitle = 'Pesanan Saya — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-4"><div class="mb-4"><div class="text-uppercase small fw-bold text-warning">Riwayat transaksi</div><h1 class="section-heading">Pesanan Saya</h1></div>
    <?php if (!$orders): ?><div class="empty-state"><div class="display-4 mb-2"></div><h2 class="h5 fw-bold">Belum ada pesanan</h2><a href="<?= e(url('index.php')) ?>" class="btn btn-warning mt-2">Mulai belanja</a></div>
    <?php else: ?><div class="content-panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Invoice</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($orders as $order): ?><tr><td class="ps-3 fw-bold"><?= e($order['kode_invoice']) ?></td><td><?= e(date('d-m-Y H:i', strtotime($order['created_at']))) ?></td><td class="text-nowrap"><?= rupiah($order['grand_total']) ?></td><td><?= e($order['metode_bayar']) ?><?= $order['bukti_bayar'] ? '<span class="badge text-bg-success ms-1">Bukti diunggah</span>' : '' ?></td><td><span class="badge text-bg-secondary"><?= e($order['status']) ?></span></td><td><a class="btn btn-sm btn-outline-dark" href="<?= e(url('payment.php?id=' . (int)$order['id'])) ?>">Detail</a></td></tr><?php endforeach; ?>
    </tbody></table></div></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
