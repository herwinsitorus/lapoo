<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$user = current_user();
if ($user['role'] !== 'customer') { redirect('admin/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $comicId = (int)($_POST['comic_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $stmt = db()->prepare("SELECT id, stok, status FROM comics WHERE id = ? AND status = 'aktif'");
        $stmt->execute([$comicId]);
        $comic = $stmt->fetch();
        if (!$comic || (int)$comic['stok'] < 1) {
            set_flash('danger', 'Manga tidak tersedia atau stok telah habis.');
        } else {
            $existingStmt = db()->prepare('SELECT qty FROM carts WHERE user_id = ? AND comic_id = ?');
            $existingStmt->execute([$user['id'], $comicId]);
            $existing = $existingStmt->fetchColumn();
            $newQty = min((int)$comic['stok'], $qty + (int)($existing ?: 0));
            if ($existing !== false) {
                $update = db()->prepare('UPDATE carts SET qty = ? WHERE user_id = ? AND comic_id = ?');
                $update->execute([$newQty, $user['id'], $comicId]);
            } else {
                $insert = db()->prepare('INSERT INTO carts (user_id, comic_id, qty) VALUES (?, ?, ?)');
                $insert->execute([$user['id'], $comicId, $newQty]);
            }
            set_flash('success', 'Manga berhasil ditambahkan ke keranjang.');
        }
    } elseif ($action === 'update') {
        $qtyList = $_POST['qty'] ?? [];
        if (is_array($qtyList)) {
            $comicStmt = db()->prepare('SELECT stok, is_preorder FROM comics WHERE id = ?');
            $update = db()->prepare('UPDATE carts SET qty = ? WHERE user_id = ? AND comic_id = ?');
            $delete = db()->prepare('DELETE FROM carts WHERE user_id = ? AND comic_id = ?');
            foreach ($qtyList as $comicId => $qtyValue) {
                $comicId = (int)$comicId; $qty = (int)$qtyValue;
                $comicStmt->execute([$comicId]); $stock = $comicStmt->fetchColumn();
                if ($stock === false || $qty <= 0 || ((int)$stock['stok'] < 1 && (int)$stock['is_preorder'] !== 1)) { $delete->execute([$user['id'], $comicId]); }
                else { $update->execute([(int)$stock['is_preorder'] === 1 ? $qty : min($qty, (int)$stock['stok']), $user['id'], $comicId]); }
            }
            set_flash('success', 'Keranjang berhasil diperbarui.');
        }
    } elseif ($action === 'remove') {
        $stmt = db()->prepare('DELETE FROM carts WHERE user_id = ? AND comic_id = ?');
        $stmt->execute([$user['id'], (int)($_POST['comic_id'] ?? 0)]);
        set_flash('success', 'Item dihapus dari keranjang.');
    }
    redirect('cart.php');
}

$stmt = db()->prepare('SELECT c.id, c.judul, c.penulis, c.harga, c.stok, c.cover_image, ca.qty FROM carts ca JOIN comics c ON c.id = ca.comic_id WHERE ca.user_id = ? ORDER BY ca.id DESC');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();
$subtotal = 0;
foreach ($items as $item) { $subtotal += (float)$item['harga'] * (int)$item['qty']; }
$pageTitle = 'Keranjang Belanja — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-4">
    <div class="mb-4"><div class="text-uppercase small fw-bold text-warning">Belanjaan kamu</div><h1 class="section-heading">Keranjang Belanja</h1></div>
    <?php if (!$items): ?>
        <div class="empty-state"><div class="display-4 mb-3"><i class="bi bi-cart-fill"></i></div><h2 class="h4 fw-bold">Keranjangmu masih kosong</h2><p class="text-body-secondary">Yuk, temukan manga yang ingin kamu baca.</p><a href="<?= e(url('index.php')) ?>" class="btn btn-warning fw-semibold">Mulai belanja</a></div>
    <?php else: ?>
        <div class="row g-4 align-items-start">
            <div class="col-lg-8"><form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update">
                <div class="content-panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Produk</th><th>Harga</th><th style="width:120px">Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody>
                <?php foreach ($items as $item): $line = (float)$item['harga'] * (int)$item['qty']; ?>
                    <tr><td class="ps-3"><div class="d-flex align-items-center gap-3"><img class="cart-thumb" src="<?= e(safe_image($item['cover_image'])) ?>" alt=""><div><a class="fw-bold text-decoration-none text-reset" href="<?= e(url('detail.php?id=' . (int)$item['id'])) ?>"><?= e($item['judul']) ?></a><div class="small text-body-secondary"><?= e($item['penulis']) ?></div><div class="small text-body-secondary">Stok tersedia: <?= (int)$item['stok'] ?></div></div></div></td>
                    <td class="text-nowrap"><?= rupiah($item['harga']) ?></td><td><input class="form-control form-control-sm" type="number" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>" min="1" max="<?= max(1, (int)$item['stok']) ?>" aria-label="Jumlah <?= e($item['judul']) ?>"></td><td class="fw-bold text-nowrap"><?= rupiah($line) ?></td><td><button class="btn btn-sm btn-outline-danger" type="submit" form="remove-<?= (int)$item['id'] ?>" aria-label="Hapus">×</button></td></tr>
                <?php endforeach; ?>
                </tbody></table></div></div>
                <button class="btn btn-outline-secondary mt-3" type="submit">Perbarui keranjang</button>
            </form>
            <?php foreach ($items as $item): ?><form id="remove-<?= (int)$item['id'] ?>" method="post" action="<?= e(url('cart.php')) ?>" class="d-none"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="comic_id" value="<?= (int)$item['id'] ?>"></form><?php endforeach; ?>
            </div>
            <div class="col-lg-4"><div class="summary-card"><h2 class="h5 fw-bold mb-3">Ringkasan belanja</h2><div class="d-flex justify-content-between mb-2"><span class="text-body-secondary">Subtotal</span><strong><?= rupiah($subtotal) ?></strong></div><div class="d-flex justify-content-between mb-3"><span class="text-body-secondary">Ongkos kirim</span><span>Dihitung/diatur saat ini: Rp0</span></div><hr><div class="d-flex justify-content-between mb-3"><span class="fw-bold">Total sementara</span><strong class="fs-5"><?= rupiah($subtotal) ?></strong></div><a href="<?= e(url('checkout.php')) ?>" class="btn btn-warning btn-lg fw-bold w-100">Lanjut ke pembayaran</a><a href="<?= e(url('index.php')) ?>" class="btn btn-link w-100 mt-2 text-decoration-none">Lanjut belanja</a><p class="small text-body-secondary mb-0 mt-2">Biaya pengiriman pada versi awal ini bernilai Rp0. Admin dapat menetapkan ongkir sesuai kebijakan toko pada pengembangan berikutnya.</p></div></div>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
