<?php
require_once __DIR__ . '/includes/bootstrap.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Manga tidak ditemukan.'); }
$stmt = db()->prepare("SELECT * FROM comics WHERE id = ? AND status <> 'arsip' LIMIT 1");
$stmt->execute([$id]);
$comic = $stmt->fetch();
if (!$comic) { http_response_code(404); exit('Manga tidak ditemukan atau telah diarsipkan.'); }
$pageTitle = $comic['judul'] . ' — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-4">
    <nav aria-label="breadcrumb" class="mb-3"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page"><?= e($comic['judul']) ?></li></ol></nav>
    <div class="content-panel">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-md-5 col-lg-4"><img class="detail-cover" src="<?= e(safe_image($comic['cover_image'])) ?>" alt="Cover <?= e($comic['judul']) ?>"></div>
            <div class="col-md-7 col-lg-8">
                <?php if ((int)$comic['is_preorder'] === 1): ?><span class="badge text-bg-warning mb-2">Pre-order</span><?php endif; ?>
                <h1 class="display-5 fw-bold mb-2"><?= e($comic['judul']) ?></h1>
                <p class="text-body-secondary mb-3">Oleh <?= e($comic['penulis']) ?></p>
                <div class="display-6 fw-bold mb-3"><?= rupiah($comic['harga']) ?></div>
                <p class="mb-4"><?= nl2br(e($comic['sinopsis'] ?: 'Belum ada sinopsis untuk manga ini.')) ?></p>
                <div class="d-flex flex-wrap gap-3 mb-4 small">
                    <span class="badge rounded-pill text-bg-light border text-dark">Stok: <?= (int)$comic['stok'] ?></span>
                    <span class="badge rounded-pill text-bg-light border text-dark">Status: <?= e(ucfirst($comic['status'])) ?></span>
                </div>
                <?php if ((int)$comic['stok'] > 0 && $comic['status'] === 'aktif'): ?>
                    <?php if (current_user() && current_user()['role'] === 'customer'): ?>
                        <form action="<?= e(url('cart.php')) ?>" method="post" class="d-flex flex-wrap gap-2 align-items-end">
                            <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="comic_id" value="<?= (int)$comic['id'] ?>">
                            <div><label for="qty" class="form-label fw-semibold">Jumlah</label><input type="number" class="form-control" id="qty" name="qty" value="1" min="1" max="<?= (int)$comic['stok'] ?>" style="width:110px" required></div>
                            <button class="btn btn-warning btn-lg fw-bold" type="submit">＋ Tambah ke keranjang</button>
                        </form>
                    <?php elseif (!current_user()): ?>
                        <a class="btn btn-warning btn-lg fw-bold" href="<?= e(url('login.php?redirect=' . rawurlencode('detail.php?id=' . (int)$comic['id']))) ?>">Masuk untuk membeli</a>
                    <?php else: ?>
                        <p class="text-body-secondary">Akun admin tidak dapat melakukan pembelian.</p>
                    <?php endif; ?>
                <?php else: ?><button class="btn btn-secondary btn-lg" disabled>Stok tidak tersedia</button><?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
