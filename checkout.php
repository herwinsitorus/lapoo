<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
if ($user['role'] !== 'customer') { redirect('admin/index.php'); }

$cartStmt = db()->prepare('SELECT c.id, c.judul, c.harga, c.stok, ca.qty FROM carts ca JOIN comics c ON c.id = ca.comic_id WHERE ca.user_id = ?');
$cartStmt->execute([$user['id']]);
$items = $cartStmt->fetchAll();
if (!$items) { set_flash('warning', 'Keranjang masih kosong.'); redirect('cart.php'); }
$subtotal = 0;
foreach ($items as $item) { $subtotal += (float)$item['harga'] * (int)$item['qty']; }
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim((string)($_POST['nama_penerima'] ?? ''));
    $hp = trim((string)($_POST['no_hp_penerima'] ?? ''));
    $alamat = trim((string)($_POST['alamat_kirim'] ?? ''));
    $metode = (string)($_POST['metode_bayar'] ?? '');
    if ($nama === '' || $hp === '' || $alamat === '' || !in_array($metode, ['Transfer Bank', 'COD'], true)) {
        $error = 'Lengkapi seluruh data penerima dan pilih metode pembayaran.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $lockCart = $pdo->prepare('SELECT c.id, c.judul, c.harga, c.stok, c.status, ca.qty FROM carts ca JOIN comics c ON c.id = ca.comic_id WHERE ca.user_id = ? FOR UPDATE');
            $lockCart->execute([$user['id']]);
            $lockedItems = $lockCart->fetchAll();
            if (!$lockedItems) { throw new RuntimeException('Keranjang kosong.'); }
            $currentSubtotal = 0;
            foreach ($lockedItems as $it) {
                if ($it['status'] !== 'aktif' || (int)$it['stok'] < (int)$it['qty']) {
                    throw new RuntimeException('Stok ' . $it['judul'] . ' tidak mencukupi. Perbarui keranjang terlebih dahulu.');
                }
                $currentSubtotal += (float)$it['harga'] * (int)$it['qty'];
            }
            $invoice = 'LAPOO-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insertOrder = $pdo->prepare('INSERT INTO orders (kode_invoice, user_id, nama_penerima, no_hp_penerima, alamat_kirim, total_harga, ongkir, grand_total, metode_bayar, status) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, "pending")');
            $insertOrder->execute([$invoice, $user['id'], $nama, $hp, $alamat, $currentSubtotal, $currentSubtotal, $metode]);
            $orderId = (int)$pdo->lastInsertId();
            $insertItem = $pdo->prepare('INSERT INTO order_items (order_id, comic_id, harga_satuan, qty, subtotal) VALUES (?, ?, ?, ?, ?)');
            $reduceStock = $pdo->prepare('UPDATE comics SET stok = stok - ? WHERE id = ? AND stok >= ?');
            foreach ($lockedItems as $it) {
                $line = (float)$it['harga'] * (int)$it['qty'];
                $insertItem->execute([$orderId, $it['id'], $it['harga'], $it['qty'], $line]);
                $reduceStock->execute([$it['qty'], $it['id'], $it['qty']]);
                if ($reduceStock->rowCount() !== 1) { throw new RuntimeException('Stok berubah saat checkout. Silakan ulangi.'); }
            }
            $clear = $pdo->prepare('DELETE FROM carts WHERE user_id = ?');
            $clear->execute([$user['id']]);
            $pdo->commit();
            redirect('payment.php?id=' . $orderId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Checkout gagal diproses. Periksa koneksi database dan coba lagi.';
        }
    }
}
$pageTitle = 'Checkout — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-4">
    <div class="mb-4"><div class="text-uppercase small fw-bold text-warning">Satu langkah lagi</div><h1 class="section-heading">Checkout</h1></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="row g-4 align-items-start"><?= csrf_field() ?>
        <div class="col-lg-7"><div class="content-panel"><h2 class="h5 fw-bold mb-3">Informasi penerima</h2>
            <div class="mb-3"><label class="form-label" for="nama_penerima">Nama penerima</label><input class="form-control" id="nama_penerima" name="nama_penerima" required maxlength="100" value="<?= e($_POST['nama_penerima'] ?? $user['nama_lengkap']) ?>"></div>
            <div class="mb-3"><label class="form-label" for="no_hp_penerima">Nomor HP</label><input class="form-control" id="no_hp_penerima" name="no_hp_penerima" required maxlength="20" value="<?= e($_POST['no_hp_penerima'] ?? '') ?>" placeholder="08xxxxxxxxxx"></div>
            <div class="mb-4"><label class="form-label" for="alamat_kirim">Alamat lengkap</label><textarea class="form-control" id="alamat_kirim" name="alamat_kirim" rows="4" required><?= e($_POST['alamat_kirim'] ?? '') ?></textarea></div>
            <h2 class="h5 fw-bold mb-3">Metode pembayaran</h2>
            <div class="form-check border rounded-3 p-3 ps-5 mb-2"><input class="form-check-input" type="radio" name="metode_bayar" id="transfer" value="Transfer Bank" <?= ($_POST['metode_bayar'] ?? 'Transfer Bank') === 'Transfer Bank' ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="transfer">Transfer Bank <span class="d-block small text-body-secondary fw-normal">Upload bukti transfer setelah pesanan dibuat.</span></label></div>
            <div class="form-check border rounded-3 p-3 ps-5"><input class="form-check-input" type="radio" name="metode_bayar" id="cod" value="COD" <?= ($_POST['metode_bayar'] ?? '') === 'COD' ? 'checked' : '' ?>><label class="form-check-label fw-semibold" for="cod">Bayar di tempat (COD) <span class="d-block small text-body-secondary fw-normal">Pembayaran dilakukan saat pesanan diterima.</span></label></div>
        </div></div>
        <div class="col-lg-5"><div class="summary-card"><h2 class="h5 fw-bold mb-3">Ringkasan pesanan</h2>
            <?php foreach ($items as $item): ?><div class="d-flex justify-content-between gap-2 mb-2"><span><?= e($item['judul']) ?> <span class="text-body-secondary">× <?= (int)$item['qty'] ?></span></span><strong class="text-nowrap"><?= rupiah((float)$item['harga'] * (int)$item['qty']) ?></strong></div><?php endforeach; ?>
            <hr><div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong><?= rupiah($subtotal) ?></strong></div><div class="d-flex justify-content-between mb-3"><span>Ongkir</span><strong>Rp0</strong></div><div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span><?= rupiah($subtotal) ?></span></div>
            <button type="submit" class="btn btn-warning btn-lg fw-bold w-100 mt-4">Buat pesanan & lanjut pembayaran</button><a href="<?= e(url('cart.php')) ?>" class="btn btn-link w-100 mt-2">Kembali ke keranjang</a>
        </div></div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
