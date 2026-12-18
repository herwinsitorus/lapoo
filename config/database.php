<?php
/** Konfigurasi koneksi database LAPOO. Sesuaikan jika konfigurasi MySQL berbeda. */
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_NAME = 'lapoo';
const DB_USER = 'root';
const DB_PASS = '';

// Informasi rekening sengaja berupa placeholder. Isi dengan rekening toko yang benar.
const PAYMENT_BANK_NAME = 'ISI NAMA BANK';
const PAYMENT_BANK_ACCOUNT = 'ISI NOMOR REKENING';
const PAYMENT_BANK_HOLDER = 'ISI NAMA PEMILIK REKENING';

// Menentukan URL dasar otomatis, termasuk saat halaman dibuka dari folder /admin.
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$scriptDir = rtrim($scriptDir, '/');
$scriptDir = preg_replace('~/(admin)$~', '', $scriptDir) ?? $scriptDir;
if ($scriptDir === '/' || $scriptDir === '.') {
    $scriptDir = '';
}
define('BASE_URL', $scriptDir);

define('ROOT_PATH', dirname(__DIR__));

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
