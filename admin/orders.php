<?php
require __DIR__ . '/_init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');
    $allowed = ['pending','dibayar','diproses','dikirim','selesai','batal'];
    if (!in_array($newStatus, $allowed, true)) { set_flash('danger','Status tidak valid.'); redirect('admin/orders.php'); }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $find = $pdo->prepare('SELECT status FROM orders WHERE id = ? FOR UPDATE');
        $find->execute([$orderId]);
        $oldStatus = $find->fetchColumn();
        if ($oldStatus === false) throw new RuntimeException('Pesanan tidak ditemukan.');
        if ($oldStatus === 'batal' && $newStatus !== 'batal') throw new RuntimeException('Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali.');
        if ($oldStatus !== 'batal' && $newStatus === 'batal') {
            if (!in_array($oldStatus, ['pending', 'dibayar'], true)) {
                throw new RuntimeException('Pembatalan otomatis hanya tersedia sebelum pesanan diproses.');
            }
            $items = $pdo->prepare('SELECT comic_id, qty FROM order_items WHERE order_id = ?');
            $items->execute([$orderId]);
            $restore = $pdo->prepare('UPDATE comics SET stok = stok + ? WHERE id = ?');
            foreach ($items->fetchAll() as $it) $restore->execute([(int)$it['qty'], (int)$it['comic_id']]);
        }
        $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $update->execute([$newStatus, $orderId]);
        $pdo->commit();
        set_flash('success','Status pesanan berhasil diperbarui.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', $ex instanceof RuntimeException ? $ex->getMessage() : 'Gagal memperbarui status pesanan.');
    }
    redirect('admin/orders.php');
}
$orders = db()->query('SELECT o.*, u.nama_lengkap, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC')->fetchAll();
$pageTitle = 'Kelola Pesanan — LAPOO';
require __DIR__ . '/_header.php';
?>
<div class="mb-4"><h1 class="section-heading mb-0">Kelola Pesanan</h1><p class="text-body-secondary mb-0">Verifikasi pembayaran dan perbarui progres pesanan.</p></div>
<div class="content-panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Invoice / pelanggan</th><th>Total</th><th>Pembayaran</th><th>Bukti</th><th>Status</th><th>Ubah status</th></tr></thead><tbody>
<?php if (!$orders): ?><tr><td colspan="6" class="text-center py-4 text-body-secondary">Belum ada pesanan.</td></tr><?php else: foreach ($orders as $order): ?><tr><td class="ps-3"><div class="fw-bold"><?= e($order['kode_invoice']) ?></div><div class="small text-body-secondary"><?= e($order['nama_lengkap']) ?> · <?= e($order['email']) ?></div><div class="small text-body-secondary"><?= e(date('d-m-Y H:i', strtotime($order['created_at']))) ?></div></td><td class="text-nowrap fw-semibold"><?= rupiah($order['grand_total']) ?></td><td><?= e($order['metode_bayar']) ?></td><td><?php if ($order['bukti_bayar']): ?><a href="<?= e(url($order['bukti_bayar'])) ?>" target="_blank" rel="noopener">Lihat file</a><?php else: ?><span class="text-body-secondary">Belum ada</span><?php endif; ?></td><td><span class="badge text-bg-secondary"><?= e($order['status']) ?></span></td><td><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>"><select class="form-select form-select-sm" name="status" aria-label="Status pesanan" <?= $order['status']==='batal'?'disabled':'' ?>><?php foreach (['pending','dibayar','diproses','dikirim','selesai','batal'] as $status): ?><option value="<?= e($status) ?>" <?= $order['status']===$status?'selected':'' ?>><?= e($status) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-warning" type="submit" <?= $order['status']==='batal'?'disabled':'' ?>>Simpan</button></form></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
