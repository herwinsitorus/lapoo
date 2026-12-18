<?php
require __DIR__ . '/_init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $used = db()->prepare('SELECT COUNT(*) FROM order_items WHERE comic_id = ?');
    $used->execute([$id]);
    if ((int)$used->fetchColumn() > 0) {
        $stmt = db()->prepare("UPDATE comics SET status = 'arsip' WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('success', 'Manga memiliki riwayat transaksi sehingga diarsipkan, bukan dihapus permanen.');
    } else {
        $stmt = db()->prepare('DELETE FROM comics WHERE id = ?');
        $stmt->execute([$id]);
        set_flash('success', 'Manga berhasil dihapus.');
    }
    redirect('admin/comics.php');
}
$q = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT * FROM comics'; $params = [];
if ($q !== '') { $sql .= ' WHERE judul LIKE ? OR penulis LIKE ?'; $params = ['%' . $q . '%', '%' . $q . '%']; }
$sql .= ' ORDER BY id DESC';
$stmt = db()->prepare($sql); $stmt->execute($params); $comics = $stmt->fetchAll();
$pageTitle = 'Kelola Manga — LAPOO';
require __DIR__ . '/_header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><div><h1 class="section-heading mb-0">Kelola Manga</h1><p class="text-body-secondary mb-0">Tambah, ubah, dan hapus/arsip produk.</p></div><a href="<?= e(url('admin/comic_form.php')) ?>" class="btn btn-warning fw-bold">＋ Tambah manga</a></div>
<form class="d-flex gap-2 mb-3" method="get"><input class="form-control" type="search" name="q" placeholder="Cari judul atau penulis" value="<?= e($q) ?>"><button class="btn btn-outline-dark">Cari</button></form>
<div class="content-panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Manga</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if (!$comics): ?><tr><td colspan="5" class="text-center text-body-secondary py-4">Data manga belum tersedia.</td></tr><?php else: foreach ($comics as $comic): ?><tr><td class="ps-3"><div class="d-flex align-items-center gap-2"><img class="cart-thumb" style="width:45px;height:58px" src="<?= e(safe_image($comic['cover_image'])) ?>" alt=""><div><div class="fw-bold"><?= e($comic['judul']) ?></div><div class="small text-body-secondary"><?= e($comic['penulis']) ?></div></div></div></td><td><?= rupiah($comic['harga']) ?></td><td><?= (int)$comic['stok'] ?></td><td><span class="badge text-bg-secondary"><?= e($comic['status']) ?></span></td><td><div class="d-flex gap-2"><a class="btn btn-sm btn-outline-dark" href="<?= e(url('admin/comic_form.php?id=' . (int)$comic['id'])) ?>">Edit</a><form method="post" onsubmit="return confirm('Hapus atau arsipkan manga ini?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$comic['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form></div></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
