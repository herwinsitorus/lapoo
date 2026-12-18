<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(current_user()['role'] === 'admin' ? 'admin/index.php' : 'index.php'); }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim((string)($_POST['nama_lengkap'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $hp = trim((string)($_POST['no_hp'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirmation'] ?? '');
    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Isi nama dan email yang valid. Password minimal 8 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Email sudah terdaftar. Silakan masuk menggunakan akun tersebut.';
        } else {
            $insert = db()->prepare("INSERT INTO users (nama_lengkap, email, password, no_hp, role) VALUES (?, ?, ?, ?, 'customer')");
            $insert->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT), $hp !== '' ? $hp : null]);
            set_flash('success', 'Pendaftaran berhasil. Silakan masuk menggunakan akun baru.');
            redirect('login.php');
        }
    }
}
$pageTitle = 'Daftar — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-5"><div class="form-panel"><div class="text-center mb-4"><div class="lapoo-brand">LAPOO<span>.</span></div><h1 class="h3 fw-bold mt-2">Buat akun baru</h1><p class="text-body-secondary">Daftar untuk menyimpan keranjang dan pesananmu.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="nama_lengkap">Nama lengkap</label><input class="form-control" id="nama_lengkap" name="nama_lengkap" required maxlength="100" value="<?= e($_POST['nama_lengkap'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="no_hp">Nomor HP (opsional)</label><input class="form-control" id="no_hp" name="no_hp" maxlength="20" value="<?= e($_POST['no_hp'] ?? '') ?>"></div>
        <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" required><div class="form-text">Minimal 8 karakter.</div></div>
        <div class="mb-4"><label class="form-label" for="password_confirmation">Ulangi password</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required></div>
        <button class="btn btn-warning btn-lg w-100 fw-bold" type="submit">Daftar</button>
    </form>
    <p class="text-center text-body-secondary mt-4 mb-0">Sudah punya akun? <a href="<?= e(url('login.php')) ?>" class="fw-semibold">Masuk</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
