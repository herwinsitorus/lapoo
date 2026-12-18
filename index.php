<?php
require_once __DIR__ . '/includes/bootstrap.php';
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$where = "WHERE status <> 'arsip'";
$params = [];
if ($q !== '') {
    $where .= ' AND (judul LIKE ? OR penulis LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$countStmt = db()->prepare("SELECT COUNT(*) FROM comics $where");
$countStmt->execute($params);
$totalItems = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$sql = "SELECT id, judul, penulis, harga, stok, cover_image, is_preorder, status FROM comics $where ORDER BY id DESC LIMIT $perPage OFFSET $offset";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$comics = $stmt->fetchAll();
$pageTitle = $q !== '' ? 'Hasil pencarian: ' . $q . ' — LAPOO' : 'LAPOO — Toko Manga';
require __DIR__ . '/includes/header.php';
?>
<section class="container mt-3 mb-5">
    <div class="hero-panel">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="hero-kicker mb-3">Manga store • Read your next story</div>
                <h1 class="display-3 hero-title mb-3">Cerita seru, koleksi baru. <span>Semua ada di LAPOO.</span></h1>
                <p class="lead text-body-secondary mb-4">Jelajahi koleksi manga pilihan dan temukan cerita yang ingin kamu bawa pulang.</p>
                <a href="#koleksi" class="btn btn-warning btn-lg fw-bold px-4">Jelajahi koleksi</a>
            </div>
            <div class="col-lg-4"><div class="hero-art" aria-hidden="true"></div></div>
        </div>
    </div>
</section>
<section class="container mb-5" id="koleksi">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
        <div>
            <div class="text-uppercase small fw-bold text-warning mb-1">Katalog LAPOO</div>
            <h2 class="section-heading mb-0"><?= $q !== '' ? 'Hasil pencarian' : 'Koleksi Manga' ?></h2>
            <?php if ($q !== ''): ?><p class="text-body-secondary mb-0">Kata kunci: <strong><?= e($q) ?></strong></p><?php endif; ?>
        </div>
        <span class="small text-body-secondary"><?= $totalItems ?> manga ditemukan</span>
    </div>
    <?php if (!$comics): ?>
        <div class="empty-state"><div class="display-5 mb-2">🔎</div><h3 class="h5 fw-bold">Manga belum ditemukan</h3><p class="text-body-secondary">Coba kata kunci lain atau periksa kembali katalog nanti.</p><a class="btn btn-warning" href="<?= e(url('index.php')) ?>">Lihat semua manga</a></div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-6 g-3">
            <?php foreach ($comics as $comic): ?>
                <div class="col">
                    <a class="text-decoration-none text-reset" href="<?= e(url('detail.php?id=' . (int)$comic['id'])) ?>">
                        <article class="card manga-card">
                            <div class="manga-cover-wrap">
                                <img class="manga-cover" src="<?= e(safe_image($comic['cover_image'])) ?>" alt="Cover <?= e($comic['judul']) ?>" loading="lazy">
                                <?php if ((int)$comic['is_preorder'] === 1): ?><span class="badge text-bg-warning position-absolute top-0 start-0 m-2">Pre-order</span><?php endif; ?>
                                <?php if ((int)$comic['stok'] < 1): ?><span class="badge text-bg-secondary position-absolute top-0 end-0 m-2">Habis</span><?php endif; ?>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <div class="manga-title"><?= e($comic['judul']) ?></div>
                                <div class="manga-author mb-2"><?= e($comic['penulis']) ?></div>
                                <div class="mt-auto manga-price"><?= rupiah($comic['harga']) ?></div>
                                <span class="small text-warning fw-semibold mt-2">Lihat detail →</span>
                            </div>
                        </article>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4" aria-label="Navigasi halaman katalog"><ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(url('index.php?' . http_build_query(array_filter(['q' => $q, 'page' => $i], fn($v) => $v !== '')))) ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
