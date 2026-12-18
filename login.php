<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(current_user()['role'] === 'admin' ? 'admin/index.php' : 'index.php'); }
$error = '';
$redirectTo = safe_customer_redirect((string)($_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id, nama_lengkap, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $account = $stmt->fetch();
    if ($account && password_verify($password, $account['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$account['id'], 'nama_lengkap' => $account['nama_lengkap'], 'email' => $account['email'], 'role' => $account['role']];
        set_flash('success', 'Selamat datang kembali, ' . $account['nama_lengkap'] . '!');
        redirect($account['role'] === 'admin' ? 'admin/index.php' : $redirectTo);
    }
    $error = 'Email atau password tidak sesuai.';
}
$pageTitle = 'Masuk — LAPOO';
require __DIR__ . '/includes/header.php';
?>
<section class="container my-5"><div class="form-panel"><div class="text-center mb-4"><div class="lapoo-brand">LAPOO<span>.</span></div><h1 class="h3 fw-bold mt-2">Masuk ke akunmu</h1><p class="text-body-secondary">Lanjutkan pengalaman belanja manga di LAPOO.</p></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
        <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control form-control-lg" type="email" id="email" name="email" autocomplete="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="mb-4"><label class="form-label" for="password">Password</label><input class="form-control form-control-lg" type="password" id="password" name="password" autocomplete="current-password" required></div>
        <button class="btn btn-warning btn-lg w-100 fw-bold" type="submit">Masuk</button>
    </form>
    <p class="text-center text-body-secondary mt-4 mb-0">Belum memiliki akun? <a href="<?= e(url('register.php')) ?>" class="fw-semibold">Daftar sekarang</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
