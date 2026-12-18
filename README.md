# LAPOO — E-commerce Manga (PHP + MySQL)

Starter project LAPOO yang menggunakan PHP 8.2+, MySQL/MariaDB, PDO, dan Bootstrap. Antarmuka mengikuti karakter desain `index.html` awal: brand kuning LAPOO, navbar pencarian, kartu manga, dan layout Bootstrap responsif.

## Fitur yang sudah disiapkan

- Katalog manga dinamis dari tabel `comics`, detail produk, pencarian berdasarkan judul/penulis, status stok dan pre-order.
- Login, registrasi customer, logout, session login, password hashing, dan pemisahan role `admin`/`customer`.
- Keranjang yang tersimpan di database per pengguna, tambah/ubah/hapus item.
- Checkout yang membuat invoice serta menyimpan detail pesanan ke `orders` dan `order_items`.
- Pilihan Transfer Bank atau COD. Transfer Bank mendukung unggah bukti JPG/PNG/PDF.
- Riwayat pesanan customer.
- Dashboard admin, CRUD manga, pengelolaan status pesanan, dan pengaturan role pengguna.
- Mode gelap/terang berbasis JavaScript; pilihan tema disimpan di `localStorage`.
- CSRF token, prepared statements PDO, validasi input, escape output HTML, serta validasi tipe dan ukuran upload.

## Instalasi di XAMPP

1. Salin folder `lapoo_ecommerce` ke `C:\xampp\htdocs\` dan (opsional) ubah nama folder menjadi `lapoo`. Versi ini sudah memakai `index.php`; pindahkan/hapus `index.html` lama dari folder project agar tidak membingungkan pemilihan halaman awal Apache.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin, buat database bernama **lapoo** dengan collation `utf8mb4_general_ci`.
4. Import file `database/lapoo.sql`. File ini adalah dump SQL yang diberikan bersama tugas.
5. Buka `config/database.php`. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` bila konfigurasi lokal berbeda. Default yang disediakan adalah konfigurasi umum XAMPP (`root` tanpa password).
6. Isi `PAYMENT_BANK_NAME`, `PAYMENT_BANK_ACCOUNT`, dan `PAYMENT_BANK_HOLDER` dengan data rekening toko yang benar. Jangan memakai placeholder di toko produksi.
7. Pastikan folder `assets/uploads/covers` dan `assets/uploads/payments` dapat ditulis oleh PHP/Apache.
8. Buka `http://localhost/lapoo_ecommerce/` (atau nama folder yang kamu gunakan).

## Membuat akun admin pertama

Registrasi publik sengaja hanya membuat role `customer`, agar pengunjung tidak dapat mendaftarkan diri sebagai admin. Buat akun melalui halaman Daftar, lalu jalankan SQL berikut di phpMyAdmin dan ganti email sesuai akun yang baru didaftarkan:

```sql
UPDATE users SET role = 'admin' WHERE email = 'email-admin@contoh.com';
```

Keluar lalu masuk kembali. Akun dengan role `admin` akan diarahkan ke `admin/index.php`.

## Struktur file penting

```text
lapoo_ecommerce/
├── admin/                 # dashboard dan pengelolaan data admin
├── assets/css/style.css   # styling toko dan dark mode
├── assets/js/app.js       # toggle tema
├── assets/uploads/        # file cover dan bukti pembayaran
├── config/database.php    # konfigurasi PDO dan rekening transfer
├── database/lapoo.sql     # dump SQL awal
├── includes/              # bootstrap, header, footer, helper
├── index.php              # katalog dan search
├── detail.php             # detail manga
├── cart.php               # keranjang
├── checkout.php           # checkout / pembuatan invoice
├── payment.php            # instruksi pembayaran dan upload bukti
├── login.php, register.php, resiter.php
└── my_orders.php          # riwayat pesanan
```

## Catatan logika stok dan pembayaran

Saat checkout berhasil, stok langsung dikurangi agar beberapa pelanggan tidak dapat membeli unit yang sama melebihi stok. Jika admin membatalkan pesanan yang masih `pending` atau `dibayar`, stok dikembalikan otomatis satu kali. Pembatalan otomatis tidak tersedia setelah pesanan masuk tahap diproses/dikirim/selesai. Pesanan batal tidak dapat diaktifkan kembali dari halaman admin. Status `dibayar` harus diberikan admin setelah memverifikasi bukti transfer secara manual.

Ongkos kirim pada versi awal ini masih Rp0 dan belum terhubung ke jasa ekspedisi. Metode Transfer Bank juga masih berupa pembayaran manual, bukan payment gateway otomatis.

## Perbaikan database yang disarankan untuk pengembangan berikutnya

Skema awal sudah cukup untuk alur toko sederhana. Agar katalog manga lebih kaya, pertimbangkan menambahkan tabel `genres` dan pivot `comic_genres`, serta kolom `penerbit`, `isbn`, `volume`, `tanggal_rilis`, dan `format` pada `comics`. Fitur ulasan, wishlist, kupon, ongkos kirim, dan log pembayaran sebaiknya dibuat sebagai modul/tabel tersendiri ketika memang akan digunakan.

## Catatan penggunaan produksi

Starter ini ditujukan sebagai fondasi pengembangan lokal/akademik. Sebelum dipublikasikan, gunakan HTTPS, kredensial database khusus (bukan root), konfigurasi rekening yang valid, aturan retensi file bukti transfer, backup database, pembatasan percobaan login, dan integrasi payment gateway/ekspedisi yang resmi bila diperlukan.
