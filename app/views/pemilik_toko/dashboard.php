<?php
$pageTitle = 'Dashboard usaha';
$role = 'pemilik_toko';
$current = 'dashboard';
require dirname(__DIR__) . '/layouts/header.php';
$pendingCount = 0;
foreach ($ownerBookings as $item) {
    if ($item['status'] === 'menunggu_konfirmasi') {
        $pendingCount++;
    }
}
?>
<main id="main" class="container dashboard-layout">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="dashboard-heading">
            <div>
                <h1><?= htmlspecialchars($ownerStore['nama_toko'] ?? 'Ringkasan usaha') ?></h1>
                <p>Tanggapi permintaan booking masuk dan pantau jadwal kerja tim hari ini.</p>
            </div>
            <a class="btn btn-outline-primary" href="tambah_layanan.php">Tambah layanan</a>
        </div>

        <?php if ($ownerStore && $ownerStore['status'] !== 'aktif'): ?>
            <p class="alert alert-info">Status usaha <?= htmlspecialchars(mb_strtolower($recordStatuses[$ownerStore['status']])) ?>. Layanan tampil di katalog setelah usaha aktif.</p>
        <?php endif; ?>
        <section class="priority-callout" data-stat-scope="owner">
            <div>
                <h2><span data-stat-booking="pending"><?= htmlspecialchars((string)$pendingCount) ?></span> booking perlu keputusanmu</h2>
                <p>Periksa tanggal, alamat pelanggan, dan catatan pekerjaan sebelum menyetujui jadwal.</p>
            </div>
            <a class="btn btn-accent" href="booking.php"><?= $pendingCount ? 'Tanggapi booking' : 'Lihat booking' ?></a>
        </section>

        <?php require dirname(__DIR__) . '/partials/booking-stats.php'; ?>

        <div class="section-header">
            <h2>Permintaan aktif usaha</h2>
            <a class="text-link" href="booking.php">Lihat semua booking</a>
        </div>
        <?php require __DIR__ . '/booking-table.php'; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
