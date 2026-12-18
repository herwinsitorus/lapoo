<?php
require __DIR__ . '/_init.php';
$me = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $role = (string)($_POST['role'] ?? 'customer');
    if ($id === (int)$me['id']) {
        set_flash('danger','Role akun yang sedang digunakan tidak dapat diubah dari halaman ini.');
    } elseif (!in_array($role, ['admin','customer'], true)) {
        set_flash('danger','Role tidak valid.');
    } else {
        $stmt = db()->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
        set_flash('success','Role pengguna berhasil diperbarui.');
    }
    redirect('admin/users.php');
}
$users = db()->query('SELECT id, nama_lengkap, email, no_hp, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Kelola Pengguna — LAPOO';
require __DIR__ . '/_header.php';
?>
<div class="mb-4"><h1 class="section-heading mb-0">Kelola Pengguna</h1><p class="text-body-secondary mb-0">Lihat akun pelanggan dan atur level akses.</p></div>
<div class="alert alert-warning">Pendaftaran publik selalu membuat akun <strong>customer</strong>. Promosi akun menjadi admin hanya dapat dilakukan oleh admin yang sudah masuk.</div>
<div class="content-panel p-0 overflow-hidden"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-3">Nama / Email</th><th>Nomor HP</th><th>Terdaftar</th><th>Role</th><th>Atur role</th></tr></thead><tbody>
<?php foreach ($users as $u): ?><tr><td class="ps-3"><div class="fw-bold"><?= e($u['nama_lengkap']) ?></div><div class="small text-body-secondary"><?= e($u['email']) ?></div></td><td><?= e($u['no_hp'] ?: '—') ?></td><td><?= e(date('d-m-Y', strtotime($u['created_at']))) ?></td><td><span class="badge <?= $u['role']==='admin'?'text-bg-warning':'text-bg-secondary' ?>"><?= e($u['role']) ?></span></td><td><?php if ((int)$u['id'] === (int)$me['id']): ?><span class="small text-body-secondary">Akun aktif</span><?php else: ?><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><select class="form-select form-select-sm" name="role"><option value="customer" <?= $u['role']==='customer'?'selected':'' ?>>customer</option><option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>admin</option></select><button class="btn btn-sm btn-outline-dark">Simpan</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php require __DIR__ . '/_footer.php'; ?>
