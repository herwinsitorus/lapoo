<?php
require __DIR__ . '/_init.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$comic = ['judul'=>'','penulis'=>'','sinopsis'=>'','harga'=>'','stok'=>0,'cover_image'=>'','is_preorder'=>0,'status'=>'aktif'];
if ($id) { $stmt = db()->prepare('SELECT * FROM comics WHERE id = ?'); $stmt->execute([$id]); $found = $stmt->fetch(); if (!$found) { set_flash('danger','Data manga tidak ditemukan.'); redirect('admin/comics.php'); } $comic = $found; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $judul = trim((string)($_POST['judul'] ?? ''));
    $penulis = trim((string)($_POST['penulis'] ?? ''));
    $sinopsis = trim((string)($_POST['sinopsis'] ?? ''));
    $harga = (float)($_POST['harga'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    $isPreorder = isset($_POST['is_preorder']) ? 1 : 0;
    $status = (string)($_POST['status'] ?? 'aktif');
    $cover = trim((string)($_POST['cover_image'] ?? $comic['cover_image']));
    if ($judul === '' || $penulis === '' || $harga <= 0 || $stok < 0 || !in_array($status, ['aktif','habis','arsip'], true)) {
        $error = 'Judul, penulis, harga positif, stok tidak negatif, dan status harus diisi dengan benar.';
    } elseif (isset($_FILES['cover_file']) && $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['cover_file'];
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) {
            $error = 'Cover gagal diunggah atau melebihi batas 4 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if (!isset($allowed[$mime])) { $error = 'Cover harus JPG, PNG, atau WEBP.'; }
            else {
                $filename = 'cover_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . '/assets/uploads/covers/' . $filename)) { $error = 'Tidak dapat menyimpan cover. Periksa izin folder uploads.'; }
                else { $cover = 'assets/uploads/covers/' . $filename; }
            }
        }
    }
    if ($error === '') {
        if ($id) {
            $stmt = db()->prepare('UPDATE comics SET judul=?, penulis=?, sinopsis=?, harga=?, stok=?, cover_image=?, is_preorder=?, status=? WHERE id=?');
            $stmt->execute([$judul,$penulis,$sinopsis,$harga,$stok,$cover !== '' ? $cover : null,$isPreorder,$status,$id]);
            set_flash('success','Data manga berhasil diperbarui.');
        } else {
            $stmt = db()->prepare('INSERT INTO comics (judul, penulis, sinopsis, harga, stok, cover_image, is_preorder, status) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->execute([$judul,$penulis,$sinopsis,$harga,$stok,$cover !== '' ? $cover : null,$isPreorder,$status]);
            set_flash('success','Manga baru berhasil ditambahkan.');
        }
        redirect('admin/comics.php');
    }
    $comic = array_merge($comic, ['judul'=>$judul,'penulis'=>$penulis,'sinopsis'=>$sinopsis,'harga'=>$harga,'stok'=>$stok,'cover_image'=>$cover,'is_preorder'=>$isPreorder,'status'=>$status]);
}
$pageTitle = ($id ? 'Edit Manga' : 'Tambah Manga') . ' — LAPOO';
require __DIR__ . '/_header.php';
?>
<div class="mb-4"><h1 class="section-heading mb-0"><?= $id ? 'Edit Manga' : 'Tambah Manga' ?></h1><p class="text-body-secondary mb-0">Lengkapi informasi produk di bawah ini.</p></div>
<div class="content-panel"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <div class="row g-3"><div class="col-md-6"><label class="form-label">Judul manga</label><input class="form-control" name="judul" maxlength="150" required value="<?= e($comic['judul']) ?>"></div><div class="col-md-6"><label class="form-label">Penulis</label><input class="form-control" name="penulis" maxlength="100" required value="<?= e($comic['penulis']) ?>"></div>
    <div class="col-12"><label class="form-label">Sinopsis</label><textarea class="form-control" name="sinopsis" rows="4"><?= e($comic['sinopsis']) ?></textarea></div><div class="col-md-4"><label class="form-label">Harga (Rp)</label><input class="form-control" type="number" name="harga" min="1" step="0.01" required value="<?= e($comic['harga']) ?>"></div><div class="col-md-4"><label class="form-label">Stok</label><input class="form-control" type="number" name="stok" min="0" required value="<?= (int)$comic['stok'] ?>"></div><div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><option value="aktif" <?= $comic['status']==='aktif'?'selected':'' ?>>Aktif</option><option value="habis" <?= $comic['status']==='habis'?'selected':'' ?>>Habis</option><option value="arsip" <?= $comic['status']==='arsip'?'selected':'' ?>>Arsip</option></select></div>
    <div class="col-md-6"><label class="form-label">Path atau URL cover (opsional)</label><input class="form-control" name="cover_image" value="<?= e($comic['cover_image']) ?>" placeholder="assets/uploads/covers/cover.jpg"><div class="form-text">Boleh dikosongkan untuk memakai gambar placeholder.</div></div><div class="col-md-6"><label class="form-label">Upload cover baru (JPG/PNG/WEBP, maks. 4 MB)</label><input class="form-control" type="file" name="cover_file" accept="image/jpeg,image/png,image/webp"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_preorder" name="is_preorder" value="1" <?= (int)$comic['is_preorder']===1?'checked':'' ?>><label class="form-check-label" for="is_preorder">Tandai sebagai pre-order</label></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-warning fw-bold" type="submit">Simpan manga</button><a class="btn btn-outline-secondary" href="<?= e(url('admin/comics.php')) ?>">Batal</a></div></div>
</form></div>
<?php require __DIR__ . '/_footer.php'; ?>
