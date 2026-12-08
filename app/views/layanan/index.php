<?php
$pageTitle = 'Cari jasa';
$active = 'layanan';
require dirname(__DIR__) . '/layouts/header.php';

$query = static fn(string $key): string => is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
$search = $query('q');
$categoryFilter = $query('kategori');
$areaFilter = $query('lokasi');
$sort = $query('urutan');
$sortOptions = ['terbaru' => 'Terbaru', 'harga_terendah' => 'Harga terendah', 'harga_tertinggi' => 'Harga tertinggi'];
if (!isset($sortOptions[$sort])) {
    $sort = 'terbaru';
}
if (!in_array($categoryFilter, array_column($categories, 'slug'), true)) {
    $categoryFilter = '';
}

$activeServices = array_filter($services, static fn(array $item): bool => $item['status'] === 'aktif' && $item['store_status'] === 'aktif');
$areas = array_values(array_unique(array_filter(array_column($activeServices, 'area_layanan'))));
natcasesort($areas);
if (!in_array($areaFilter, $areas, true)) {
    $areaFilter = '';
}

$matches = array_filter($activeServices, static function (array $item) use ($search, $categoryFilter, $areaFilter): bool {
    return ($categoryFilter === '' || $item['category_slug'] === $categoryFilter)
        && ($areaFilter === '' || $item['area_layanan'] === $areaFilter)
        && ($search === '' || mb_stripos($item['nama_jasa'], $search) !== false || mb_stripos($item['toko'], $search) !== false);
});
usort($matches, static function (array $left, array $right) use ($sort): int {
    $comparison = match ($sort) {
        'harga_terendah' => $left['harga'] <=> $right['harga'],
        'harga_tertinggi' => $right['harga'] <=> $left['harga'],
        default => ($right['created_at'] ?? '') <=> ($left['created_at'] ?? ''),
    };
    return $comparison ?: ($sort === 'terbaru' ? $right['id'] <=> $left['id'] : $left['id'] <=> $right['id']);
});

$total = count($matches);
$perPage = 2;
$pageCount = max(1, (int) ceil($total / $perPage));
$page = min($pageCount, max(1, (int) $query('page')));
$offset = ($page - 1) * $perPage;
$visibleServices = array_slice($matches, $offset, $perPage);
$filterParams = ['q' => $search, 'kategori' => $categoryFilter, 'lokasi' => $areaFilter, 'urutan' => $sort === 'terbaru' ? '' : $sort];
$catalogUrl = static function (array $changes = []) use ($filterParams): string {
    $params = array_filter(array_replace($filterParams, $changes), static fn($value): bool => $value !== '');
    return 'index.php' . ($params ? '?' . http_build_query($params) : '');
};
$currentFilters = $search !== '' || $categoryFilter !== '' || $areaFilter !== '' || $sort !== 'terbaru';
$resultLabel = $total === 0
    ? '0 jasa'
    : ($offset + 1) . '–' . ($offset + count($visibleServices)) . ' dari ' . $total . ' jasa';
?>
<main id="main" class="customer-catalog">
    <header class="customer-page-heading">
        <h1>Cari jasa di sekitarmu</h1>
        <p><svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg> Purwokerto, Banyumas</p>
    </header>

    <form id="catalog-filter" class="catalog-filter" method="get" action="index.php" data-catalog-filter>
        <div class="catalog-search">
            <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>
            <label class="visually-hidden" for="catalog-q">Cari layanan atau nama usaha</label>
            <input id="catalog-q" name="q" type="search" placeholder="Cari layanan atau nama usaha" value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-accent" type="submit">
                <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg>
                <span>Cari</span>
            </button>
        </div>

        <aside class="catalog-filters" aria-label="Filter jasa">
            <h2>Filter jasa</h2>
            <nav class="catalog-category-links" aria-label="Kategori jasa">
                <p>Kategori</p>
                <ul>
                    <li><a href="<?= htmlspecialchars($catalogUrl(['kategori' => ''])) ?>" <?= $categoryFilter === '' ? 'aria-current="true"' : '' ?>>Semua jasa</a></li>
                    <?php foreach ($categories as $category): ?>
                        <li>
                            <a href="<?= htmlspecialchars($catalogUrl(['kategori' => $category['slug']])) ?>" <?= $categoryFilter === $category['slug'] ? 'aria-current="true"' : '' ?>>
                                <?= htmlspecialchars($category['nama']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>
            <div class="catalog-filter-field catalog-category-select">
                <label for="catalog-category">Kategori</label>
                <select class="form-select" name="kategori" id="catalog-category">
                    <option value="">Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= htmlspecialchars($category['slug']) ?>" <?= $categoryFilter === $category['slug'] ? 'selected' : '' ?>><?= htmlspecialchars($category['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="catalog-filter-field">
                <label for="catalog-area">Lokasi</label>
                <select class="form-select" name="lokasi" id="catalog-area">
                    <option value="">Lokasi</option>
                    <?php foreach ($areas as $area): ?>
                        <option value="<?= htmlspecialchars($area) ?>" <?= $areaFilter === $area ? 'selected' : '' ?>><?= htmlspecialchars(preg_replace('/^Purwokerto\s+/u', '', $area)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="catalog-filter-field">
                <label for="catalog-sort">Urutkan</label>
                <select class="form-select" name="urutan" id="catalog-sort">
                    <?php foreach ($sortOptions as $value => $label): ?>
                        <option value="<?= htmlspecialchars($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= htmlspecialchars(match ($value) {
                            'harga_tertinggi' => 'Termahal', 'harga_terendah' => 'Termurah', default => $label,
                        }) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <noscript><button class="btn catalog-button" type="submit">Terapkan filter</button></noscript>
        </aside>

        <section class="catalog-results" aria-labelledby="catalog-results-title">
            <div class="catalog-results-head">
                <h2 id="catalog-results-title">Jasa tersedia</h2>
                <p><?= htmlspecialchars($resultLabel) ?></p>
            </div>
            <?php if ($visibleServices): ?>
                <div class="catalog-service-grid">
                    <?php $catalogCard = true; ?>
                    <?php foreach ($visibleServices as $service) require dirname(__DIR__) . '/partials/service-card.php'; ?>
                    <?php unset($catalogCard); ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>Jasa tidak ditemukan</h3>
                    <p><?= $currentFilters ? 'Coba kata kunci lain atau hapus filter.' : 'Belum ada jasa yang dapat dipesan.' ?></p>
                </div>
            <?php endif; ?>

            <?php if ($pageCount > 1): ?>
                <nav class="catalog-pagination" aria-label="Halaman katalog">
                    <?php if ($page > 1): ?>
                        <a class="btn catalog-button catalog-page-direction" href="<?= htmlspecialchars($catalogUrl(['page' => $page - 1])) ?>" rel="prev" aria-label="Sebelumnya"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg><span>Sebelumnya</span></a>
                    <?php else: ?>
                        <span class="catalog-page-direction" aria-disabled="true" aria-label="Sebelumnya"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg><span>Sebelumnya</span></span>
                    <?php endif; ?>

                    <?php $pageNumbers = array_unique([1, max(1, $page - 1), $page, min($pageCount, $page + 1), $pageCount]); ?>
                    <?php $previousNumber = 0; ?>
                    <?php foreach ($pageNumbers as $number): ?>
                        <?php if ($number > $previousNumber + 1): ?><span aria-hidden="true">…</span><?php endif; ?>
                        <a class="btn catalog-button catalog-page-number" href="<?= htmlspecialchars($catalogUrl(['page' => $number])) ?>" <?= $page === $number ? 'aria-current="page"' : '' ?> aria-label="Halaman <?= $number ?>"><?= $number ?></a>
                        <?php $previousNumber = $number; ?>
                    <?php endforeach; ?>

                    <?php if ($page < $pageCount): ?>
                        <a class="btn catalog-button catalog-page-direction" href="<?= htmlspecialchars($catalogUrl(['page' => $page + 1])) ?>" rel="next" aria-label="Berikutnya"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg><span>Berikutnya</span></a>
                    <?php else: ?>
                        <span class="catalog-page-direction" aria-disabled="true" aria-label="Berikutnya"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg><span>Berikutnya</span></span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
            <?php if ($currentFilters): ?>
                <a class="catalog-clear" href="index.php">Hapus filter</a>
            <?php endif; ?>
            <p class="catalog-payment"><svg class="icon" aria-hidden="true"><use href="#i-wallet"/></svg> Bayar tunai langsung ke penyedia setelah jasa selesai</p>
        </section>
    </form>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
