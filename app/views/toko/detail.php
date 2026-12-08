<?php
require_once dirname(__DIR__) . '/partials/view-context.php';
$store = null;
$storeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
foreach ($stores as $item) {
    if ((int) $item['id'] === $storeId) {
        $store = $item;
        break;
    }
}
$hours = [];
if (!$store) {
    http_response_code(404);
} else {
    $dayNames = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $openDays = lb_rows($db, 'SELECT hari, jam_mulai, jam_selesai FROM schedules WHERE store_id = ? AND status = 1 ORDER BY hari', [$storeId]);
    foreach ($openDays as $openDay) {
        $timeRange = str_replace(':', '.', $openDay['jam_mulai']) . '–' . str_replace(':', '.', $openDay['jam_selesai']) . ' WIB';
        $hours[$timeRange][] = $dayNames[(int) $openDay['hari']];
    }
}
$pageTitle = $store ? $store['nama_toko'] : 'Usaha tidak ditemukan';
$active = 'toko';
require dirname(__DIR__) . '/layouts/header.php';
?>
<main id="main" class="container">
    <div class="page-head">
        <nav class="breadcrumb-nav" aria-label="Jejak halaman">
            <a href="<?= htmlspecialchars($base) ?>/home/index.php">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="index.php">Temukan usaha</a>
            <span aria-hidden="true">/</span>
            <span><?= htmlspecialchars($store['nama_toko'] ?? 'Profil usaha') ?></span>
        </nav>
    </div>
    <?php if (!$store): ?>
        <div class="empty-state">
            <h1>Usaha tidak ditemukan</h1>
            <p>Usaha ini belum aktif atau tidak tersedia. Lihat daftar penyedia lain.</p>
            <a class="btn btn-accent" href="index.php">Lihat usaha lain</a>
        </div>
    <?php else: ?>
        <?php
        $storeServices = array_filter($services, static fn(array $service): bool => (int) $service['store_id'] === $storeId);
        $storePhoto = lb_media($store['foto_toko']);
        ?>
        <section class="store-profile">
            <div class="store-profile-main">
                <?php if ($storePhoto): ?>
                    <img class="avatar avatar-lg object-fit-cover" src="<?= htmlspecialchars($storePhoto) ?>" alt="" width="72" height="72">
                <?php else: ?>
                    <span class="avatar avatar-lg" aria-hidden="true"><?= htmlspecialchars($store['inisial']) ?></span>
                <?php endif; ?>
                <div>
                    <span class="category-chip"><?= htmlspecialchars($store['kategori']) ?></span>
                    <h1><?= htmlspecialchars($store['nama_toko']) ?></h1>
                    <p><?= htmlspecialchars($store['deskripsi']) ?></p>
                    <dl class="store-profile-facts">
                        <div><dt>Pemilik</dt><dd><?= htmlspecialchars($store['pemilik']) ?></dd></div>
                        <div><dt>Alamat</dt><dd><?= htmlspecialchars($store['alamat']) ?></dd></div>
                        <div><dt>Telepon</dt><dd><a href="tel:<?= htmlspecialchars($store['no_telepon']) ?>"><?= htmlspecialchars($store['no_telepon']) ?></a></dd></div>
                        <div>
                            <dt>Jam operasional</dt>
                            <dd>
                                <?php if ($hours): ?>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($hours as $timeRange => $openDayNames): ?>
                                            <li><?= htmlspecialchars(implode(', ', $openDayNames) . ' · ' . $timeRange) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    Belum ada jam buka
                                <?php endif; ?>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
            <?php if ($storeServices): ?><div class="store-profile-cta">
                <a class="btn btn-accent" href="#layanan-usaha">Pilih layanan</a>
            </div><?php endif; ?>
        </section>
        <section id="layanan-usaha" class="catalog-section">
            <div class="section-header">
                <h2>Layanan dari <?= htmlspecialchars($store['nama_toko']) ?></h2>
            </div>
            <?php if ($storeServices): ?>
                <div class="service-grid">
                    <?php foreach ($storeServices as $service) require dirname(__DIR__) . '/partials/service-card.php'; ?>
                </div>
            <?php else: ?>
                <p class="empty-state">Belum ada layanan aktif dari usaha ini.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
