<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
if ($user['role'] !== 'customer') { redirect('admin/index.php'); }
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId) { http_response_code(404); exit('Pesanan tidak ditemukan.'); }
$orderStmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$orderStmt->execute([$orderId, $user['id']]);
$order = $orderStmt->fetch();
if (!$order) { http_response_code(404); exit('Pesanan tidak ditemukan.'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($order['metode_bayar'] !== 'Transfer Bank') {
        $error = 'Pesanan ini menggunakan metode COD sehingga tidak memerlukan bukti transfer.';
    } elseif (!isset($_FILES['bukti_bayar']) || $_FILES['bukti_bayar']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Pilih file bukti pembayaran terlebih dahulu.';
    } else {
        $file = $_FILES['bukti_bayar'];
        if ($file['size'] > 3 * 1024 * 1024) {
            $error = 'Ukuran file maksimal 3 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
            if (!isset($allowed[$mime])) {
                $error = 'Format file harus JPG, PNG, atau PDF.';
            } else {
                $filename = 'payment_' . $orderId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $destination = ROOT_PATH . '/assets/uploads/payments/' . $filename;
                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    $error = 'File gagal diunggah. Periksa izin folder uploads.';
                } else {
                    $relative = 'assets/uploads/payments/' . $filename;
                    $update = db()->prepare('UPDATE orders SET bukti_bayar = ? WHERE id = ? AND user_id = ?');
                    $update->execute([$relative, $orderId, $user['id']]);
                    if (!empty($order['bukti_bayar'])) {
                        $old = ROOT_PATH . '/' . $order['bukti_bayar'];
                        if (is_file($old)) @unlink($old);
                    }
                    set_flash('success', 'Bukti pembayaran berhasil diunggah. Admin akan memverifikasi pembayaran.');
                    redirect('payment.php?id=' . $orderId);
                }
            }
        }
    }
}
$itemStmt = db()->prepare('SELECT oi.*, c.judul FROM order_items oi JOIN comics c ON c.id = oi.comic_id WHERE oi.order_id = ?');
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();
$pageTitle = 'Pembayaran ' . $order['kode_invoice'] . ' — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-4">
    <div class="mb-4"><div class="text-uppercase small fw-bold text-warning">Pesanan berhasil dibuat</div><h1 class="section-heading">Pembayaran</h1><p class="text-body-secondary mb-0">Invoice: <strong><?= e($order['kode_invoice']) ?></strong></p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-4 align-items-start">
        <div class="col-lg-7"><div class="content-panel"><div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h2 class="h5 fw-bold mb-0">Instruksi pembayaran</h2><span class="badge text-bg-warning">Status: <?= e($order['status']) ?></span></div>
            <?php if ($order['metode_bayar'] === 'Transfer Bank'): ?>
                <p>Silakan transfer sesuai jumlah tagihan ke rekening toko berikut. Pastikan informasi rekening sudah dikonfigurasi oleh pengelola toko.</p>
                <div class="rounded-3 p-3 mb-3" style="background:var(--bs-tertiary-bg)"><div class="small text-body-secondary">Bank</div><div class="fw-bold mb-2"><?= e(PAYMENT_BANK_NAME) ?></div><div class="small text-body-secondary">Nomor rekening</div><div class="fw-bold fs-5 mb-2"><?= e(PAYMENT_BANK_ACCOUNT) ?></div><div class="small text-body-secondary">Atas nama</div><div class="fw-bold"><?= e(PAYMENT_BANK_HOLDER) ?></div></div>
                <div class="d-flex justify-content-between fs-5 fw-bold mb-3"><span>Total transfer</span><span><?= rupiah($order['grand_total']) ?></span></div>
                <?php if ($order['bukti_bayar']): ?><div class="alert alert-success">Bukti pembayaran sudah diunggah. Menunggu verifikasi admin.</div><p class="small">File saat ini: <a href="<?= e(url($order['bukti_bayar'])) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a></p><?php endif; ?>
                <?php if ($order['status'] === 'pending'): ?><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><label for="bukti_bayar" class="form-label fw-semibold">Unggah bukti transfer (JPG, PNG, PDF; maks. 3 MB)</label><input class="form-control mb-3" type="file" name="bukti_bayar" id="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf" required><button class="btn btn-warning fw-bold" type="submit">Kirim bukti pembayaran</button></form><?php endif; ?>
            <?php else: ?><div class="alert alert-info">Kamu memilih <strong>Bayar di Tempat (COD)</strong>. Siapkan pembayaran saat pesanan diterima. Tidak perlu mengunggah bukti transfer.</div><?php endif; ?>
        </div></div>
        <div class="col-lg-5"><div class="summary-card"><h2 class="h5 fw-bold mb-3">Detail pesanan</h2><?php foreach ($orderItems as $item): ?><div class="d-flex justify-content-between gap-2 mb-2"><span><?= e($item['judul']) ?> × <?= (int)$item['qty'] ?></span><strong class="text-nowrap"><?= rupiah($item['subtotal']) ?></strong></div><?php endforeach; ?><hr><div class="d-flex justify-content-between mb-2"><span>Subtotal</span><strong><?= rupiah($order['total_harga']) ?></strong></div><div class="d-flex justify-content-between mb-2"><span>Ongkir</span><strong><?= rupiah($order['ongkir']) ?></strong></div><div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span><?= rupiah($order['grand_total']) ?></span></div><hr><div class="small text-body-secondary">Penerima: <?= e($order['nama_penerima']) ?><br>Alamat: <?= nl2br(e($order['alamat_kirim'])) ?><br>Metode: <?= e($order['metode_bayar']) ?></div><a href="<?= e(url('my_orders.php')) ?>" class="btn btn-outline-dark w-100 mt-3">Lihat semua pesanan</a></div></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
