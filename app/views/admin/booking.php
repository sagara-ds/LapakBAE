<?php
require_once dirname(__DIR__) . '/partials/view-context.php';
$pageTitle = 'Pemesanan jasa';
$current = 'booking';
$statusFilter = lb_input($_GET, 'status');
if (!isset($statuses[$statusFilter])) {
    $statusFilter = '';
}
$bookingRows = $statusFilter === '' ? $allBookings : array_filter($allBookings, static fn(array $booking): bool => $booking['status'] === $statusFilter);
$counts = array_count_values(array_column($allBookings, 'status'));
$cards = [
    ['Semua pesanan', count($allBookings), 'calendar', 'all'],
    ['Menunggu penyedia', $counts['menunggu_konfirmasi'] ?? 0, 'clock', 'pending'],
    ['Sedang dikerjakan', $counts['sedang_dikerjakan'] ?? 0, 'tool', 'working'],
    ['Selesai', $counts['selesai'] ?? 0, 'flag', 'finished'],
];
$bookingDates = array_column($allBookings, 'tanggal_booking');
$period = '';
if ($bookingDates) {
    $first = lb_date_label(min($bookingDates));
    $last = lb_date_label(max($bookingDates));
    $period = $first === $last ? $first : $first . ' – ' . $last;
}
require dirname(__DIR__) . '/layouts/header.php';
?>
<main id="main" class="container dashboard-layout admin-booking-layout">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="dashboard-heading admin-booking-heading">
            <div>
                <h1>Pemesanan jasa</h1>
                <p>Pantau permintaan, jadwal pengerjaan, dan pesanan yang sudah selesai.</p>
            </div>
            <?php if ($period !== ''): ?><p class="admin-booking-period"><?= htmlspecialchars($period) ?></p><?php endif; ?>
        </div>

        <section class="stat-grid admin-booking-stats" aria-label="Ringkasan pesanan">
            <?php foreach ($cards as [$label, $count, $icon, $tone]): ?>
                <div class="stat-card admin-booking-stat" data-tone="<?= $tone ?>">
                    <span><?= htmlspecialchars($label) ?></span>
                    <strong><?= $count ?></strong>
                    <svg class="icon" aria-hidden="true"><use href="#i-<?= $icon ?>"/></svg>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="table-panel admin-booking-table" aria-labelledby="admin-booking-list">
            <div class="table-heading">
                <h2 id="admin-booking-list">Daftar pesanan</h2>
                <form class="admin-booking-tools" method="get">
                    <label for="booking-search" class="visually-hidden">Cari pesanan</label>
                    <input id="booking-search" class="form-control" type="search" name="q" data-table-search placeholder="Cari kode, layanan, atau pemesan" value="<?= htmlspecialchars(lb_input($_GET, 'q')) ?>">
                    <label for="booking-status-filter" class="visually-hidden">Filter status pesanan</label>
                    <select id="booking-status-filter" class="form-select" name="status" data-booking-status-filter>
                        <option value="">Semua status</option>
                        <?php foreach ($statuses as $status => $label): ?>
                            <option value="<?= htmlspecialchars($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-primary" type="submit">Terapkan</button>
                </form>
            </div>
            <div class="table-responsive" role="region" aria-label="Tabel pemesanan jasa" tabindex="0" data-lenis-prevent>
                <table class="table responsive-rows">
                    <thead>
                        <tr><th scope="col">Kode &amp; pemesan</th><th scope="col">Layanan &amp; penyedia</th><th scope="col">Jadwal</th><th scope="col">Status</th><th scope="col">Tindakan</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookingRows as $booking): ?>
                            <tr data-booking-id="<?= (int) $booking['id'] ?>" data-status="<?= htmlspecialchars($booking['status']) ?>">
                                <td data-label="Kode &amp; pemesan"><strong><?= htmlspecialchars($booking['kode_booking']) ?></strong><small><?= htmlspecialchars($booking['nama_pemesan']) ?></small></td>
                                <td data-label="Layanan &amp; penyedia"><strong><?= htmlspecialchars($booking['nama_jasa']) ?></strong><small><?= htmlspecialchars($booking['toko']) ?></small></td>
                                <td data-label="Jadwal"><time datetime="<?= htmlspecialchars($booking['tanggal_booking'] . 'T' . $booking['jam_mulai'] . '+07:00') ?>"><?= htmlspecialchars($booking['tanggal_label'] . ' · ' . str_replace(':', '.', $booking['jam_mulai'])) ?> WIB</time></td>
                                <td data-label="Status"><?php require dirname(__DIR__) . '/partials/status-badge.php'; ?></td>
                                <td data-label="Tindakan"><a class="btn btn-outline-primary" href="detail_booking.php?id=<?= (int) $booking['id'] ?>" aria-label="Detail <?= htmlspecialchars($booking['kode_booking']) ?>">Detail</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="data-list-empty" data-table-empty role="status" <?= $bookingRows ? 'hidden' : '' ?>><?= $allBookings ? 'Tidak ada pesanan yang sesuai dengan filter.' : 'Belum ada pesanan.' ?></p>
            <div class="table-footer">
                <span data-table-count><?= count($bookingRows) ?> pesanan</span>
                <nav data-table-pagination aria-label="Halaman pesanan"></nav>
            </div>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
