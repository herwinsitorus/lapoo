<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . ($path === '' ? '' : '/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    if (preg_match('~^https?://~i', $path)) {
        $path = 'index.php';
    }
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid atau kedaluwarsa. Silakan kembali dan coba lagi.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): void
{
    if (!current_user()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        $page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $allowed = ['cart.php', 'checkout.php', 'my_orders.php', 'payment.php'];
        $target = in_array($page, $allowed, true) ? $page : 'index.php';
        if ($page === 'payment.php' && isset($_GET['id'])) {
            $target .= '?id=' . (int)$_GET['id'];
        }
        redirect('login.php?redirect=' . rawurlencode($target));
    }
}

function require_admin(): void
{
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') {
        set_flash('danger', 'Halaman tersebut hanya dapat diakses oleh admin.');
        redirect('index.php');
    }
}

function rupiah(mixed $amount): string
{
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function safe_image(string|null $path): string
{
    $path = trim((string)$path);
    if ($path === '') {
        return url('assets/img/cover-placeholder.svg');
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    return url($path);
}

function safe_customer_redirect(string $target): string
{
    // Hanya izinkan halaman internal yang memang digunakan sebagai tujuan setelah login.
    $path = parse_url($target, PHP_URL_PATH) ?: '';
    $allowed = ['index.php', 'cart.php', 'checkout.php', 'my_orders.php', 'detail.php', 'payment.php'];
    if (in_array(basename($path), $allowed, true) && !str_contains($target, '..')) {
        return $target;
    }
    return 'index.php';
}

function cart_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(qty), 0) FROM carts WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
