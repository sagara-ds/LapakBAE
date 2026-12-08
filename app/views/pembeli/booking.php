<?php
require_once dirname(__DIR__) . '/partials/view-context.php';
$pageTitle = 'Rincian pesanan';
$serviceId = lb_input($_GET, 'service_id') ?: lb_input($old, 'service_id');
$service = current(array_filter($services, static fn(array $item): bool => (string) $item['id'] === $serviceId));
$slotDate = lb_input($old, 'tanggal_booking') ?: lb_input($_GET, 'tanggal_booking') ?: lb_wib_date();
$slotSelection = lb_input($old, 'jam_mulai') ?: lb_input($_GET, 'jam_mulai');
$requestKey = lb_input($old, 'request_key');
if (!preg_match('/^[a-f0-9]{32,64}$/D', $requestKey)) {
    $requestKey = bin2hex(random_bytes(16));
}
if ($service) {
    $slotServiceId = $service['id'];
    try {
        $slotData = lb_slots($db, $slotServiceId, $slotDate);
    } catch (DomainException $error) {
        $slotDate = lb_wib_date();
        $slotData = lb_slots($db, $slotServiceId, $slotDate);
    }
    $slotsByTime = array_column($slotData['slots'], 'available', 'time');
    $hasSelection = ($slotsByTime[$slotSelection] ?? false) === true;
    $formattedPrice = 'Rp' . number_format($service['harga'], 0, ',', '.');
    $changeScheduleUrl = $base . '/layanan/detail.php?' . http_build_query([
        'id' => $serviceId, 'tanggal_booking' => $slotDate, 'jam_mulai' => $slotSelection,
    ]);
    if ($hasSelection) {
        $start = new DateTimeImmutable($slotDate . ' ' . $slotSelection, new DateTimeZone('Asia/Jakarta'));
        $end = $start->modify('+' . $service['durasi_menit'] . ' minutes');
    }
} else {
    http_response_code(404);
}
require dirname(__DIR__) . '/layouts/header.php';
?>
<main id="main" class="container checkout-screen">
    <?php if (!$service): ?>
        <div class="empty-state">
            <h1>Layanan tidak tersedia</h1>
            <p>Cari jasa lain untuk memilih jadwal.</p>
            <a class="btn btn-accent" href="<?= htmlspecialchars($base) ?>/layanan/index.php">Cari jasa</a>
        </div>
    <?php else: ?>
        <a href="<?= htmlspecialchars($changeScheduleUrl) ?>" class="checkout-back"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg> Rincian pesanan</a>
        <h1>Siapa yang bisa dihubungi?</h1>
        <div class="checkout-grid">
            <aside class="checkout-summary panel" aria-label="Ringkasan jadwal">
                <svg class="icon" aria-hidden="true"><use href="#i-calendar"/></svg>
                <div>
                    <strong><?= htmlspecialchars($service['nama_jasa']) ?></strong>
                    <p><?= htmlspecialchars($service['toko']) ?><?= $hasSelection ? ' · ' . htmlspecialchars(lb_date_label($slotDate)) : '' ?></p>
                    <?php if ($hasSelection): ?><p><?= htmlspecialchars($start->format('H.i') . '–' . $end->format('H.i')) ?> WIB</p><?php endif; ?>
                </div>
                <a class="text-link" href="<?= htmlspecialchars($changeScheduleUrl) ?>"><?= $hasSelection ? 'Ubah jadwal' : 'Lihat jadwal' ?></a>
            </aside>
            <form class="checkout-form" method="post" data-booking-form data-slot-form data-service-id="<?= $slotServiceId ?>" data-duration="<?= (int) $service['durasi_menit'] ?>" data-service-name="<?= htmlspecialchars($service['nama_jasa']) ?>" data-store-name="<?= htmlspecialchars($service['toko']) ?>" data-price-label="<?= htmlspecialchars($formattedPrice) ?>" data-busy-label="Mengirim pesanan…">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <input type="hidden" name="service_id" value="<?= $slotServiceId ?>">
                <input type="hidden" name="request_key" value="<?= htmlspecialchars($requestKey) ?>">
                <?php if ($hasSelection): ?>
                    <input type="hidden" name="tanggal_booking" value="<?= htmlspecialchars($slotDate) ?>">
                    <input type="hidden" name="jam_mulai" value="<?= htmlspecialchars($slotSelection) ?>">
                <?php else: ?>
                    <?php $slotSelection = ''; ?>
                    <fieldset class="panel fieldset-card mb-4">
                        <legend>Jadwal layanan</legend>
                        <?php require dirname(__DIR__) . '/partials/slots.php'; ?>
                        <noscript><p class="form-hint"><a href="<?= htmlspecialchars($changeScheduleUrl) ?>">Lihat jam untuk tanggal lain di halaman layanan</a></p></noscript>
                    </fieldset>
                <?php endif; ?>
                <?php foreach ([
                    ['nama_pemesan', 'Nama pemesan', 'text', 'nama', 'name', 100],
                    ['no_telepon', 'Nomor telepon', 'tel', 'no_telepon', 'tel', 24],
                    ['alamat_layanan', 'Alamat layanan', 'text', 'alamat', 'street-address', 255],
                ] as [$key, $label, $type, $profileKey, $autocomplete, $limit]): ?>
                    <div class="field">
                        <label class="form-label" for="<?= $key ?>"><?= $label ?></label>
                        <input class="form-control" id="<?= $key ?>" name="<?= $key ?>" type="<?= $type ?>" maxlength="<?= $limit ?>" autocomplete="<?= $autocomplete ?>" value="<?= htmlspecialchars(lb_input($old, $key) ?: $viewer[$profileKey]) ?>" required>
                    </div>
                <?php endforeach; ?>
                <div class="field">
                    <label class="form-label" for="catatan">Catatan untuk penyedia <span class="muted">(opsional)</span></label>
                    <textarea class="form-control" id="catatan" name="catatan" rows="3" maxlength="2000" placeholder="Misalnya fokus dapur dan kamar mandi"><?= htmlspecialchars(lb_input($old, 'catatan')) ?></textarea>
                </div>
                <p class="payment-note"><svg class="icon" aria-hidden="true"><use href="#i-wallet"/></svg> Bayar tunai langsung ke penyedia setelah jasa selesai</p>
                <div class="checkout-submit-bar">
                    <div><span class="small-text muted">Total jasa</span><strong><?= htmlspecialchars($formattedPrice) ?></strong></div>
                    <button class="btn btn-accent" type="submit" data-booking-entry-button><span data-booking-button-label>Kirim pesanan</span><svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
