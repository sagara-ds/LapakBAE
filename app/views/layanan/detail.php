<?php
require_once dirname(__DIR__) . '/partials/view-context.php';
$serviceId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$service = null;
foreach ($services as $item) {
    if ((int) $item['id'] === $serviceId && $item['status'] === 'aktif' && $item['store_status'] === 'aktif') {
        $service = $item;
        break;
    }
}
if (!$service) {
    http_response_code(404);
}
$pageTitle = $service ? $service['nama_jasa'] : 'Layanan tidak ditemukan';
$active = 'layanan';
require dirname(__DIR__) . '/layouts/header.php';
?>
<main id="main" class="customer-detail">
    <?php if (!$service): ?>
        <section class="empty-state">
            <h1>Layanan tidak ditemukan</h1>
            <p>Pilih jasa lain dari katalog.</p>
            <a class="btn btn-accent" href="index.php">Kembali ke katalog jasa</a>
        </section>
    <?php else: ?>
        <?php
        $slotServiceId = (int) $service['id'];
        $slotToday = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $requestedDate = $_GET['tanggal_booking'] ?? '';
        $parsedDate = is_string($requestedDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $requestedDate)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $requestedDate, $slotToday->getTimezone())
            : false;
        $slotDate = $parsedDate && $parsedDate >= $slotToday && $parsedDate->format('Y-m-d') === $requestedDate
            ? $requestedDate
            : $slotToday->format('Y-m-d');
        $slotData = lb_slots($db, $slotServiceId, $slotDate);
        $slotSelection = is_string($_GET['jam_mulai'] ?? null) ? $_GET['jam_mulai'] : '';
        $hasAvailableSlots = in_array(true, array_column($slotData['slots'] ?? [], 'available'), true);
        $formattedPrice = 'Rp' . number_format($service['harga'], 0, ',', '.');
        $unit = $service['satuan_harga'];
        $serviceImage = lb_media($service['gambar'] ?? null);
        $canBook = $role === 'pembeli';
        $duration = (int) $service['durasi_menit'];
        $reviewCount = (int) ($service['ulasan'] ?? 0);
        $reviews = array_filter($publicReviews ?? [], static fn(array $review): bool => (int) $review['service_id'] === $slotServiceId);
        $catalogUrl = $base . '/layanan/index.php';
        $entryUrl = $base . ($canBook ? '/pembeli/booking.php' : '/auth/login.php');
        $scheduleUrl = static fn(string $date): string => 'detail.php?' . http_build_query(['id' => $slotServiceId, 'tanggal_booking' => $date]);
        ?>
        <div class="customer-detail-heading">
            <a href="<?= htmlspecialchars($catalogUrl) ?>" aria-label="Kembali ke katalog jasa"><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg></a>
            <h1>Pilih jadwal</h1>
        </div>

        <div class="customer-detail-layout">
            <section class="customer-service-summary" aria-labelledby="service-name">
                <?php if ($serviceImage): ?>
                    <img class="customer-service-photo" src="<?= htmlspecialchars($serviceImage) ?>" alt="" width="900" height="600" fetchpriority="high">
                <?php else: ?>
                    <span class="customer-service-photo service-photo-empty"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"/></svg></span>
                <?php endif; ?>
                <div class="customer-service-information">
                    <h2 id="service-name"><?= htmlspecialchars($service['nama_jasa']) ?></h2>
                    <p><?= htmlspecialchars($service['toko']) ?> · <?= htmlspecialchars($service['area_layanan']) ?></p>
                    <p class="customer-service-price"><?= htmlspecialchars($formattedPrice) ?> / <?= htmlspecialchars($unit) ?></p>
                    <?php if ($reviewCount > 0 && !empty($service['rating'])): ?>
                        <p class="customer-service-rating"><svg class="icon" aria-hidden="true"><use href="#i-star"/></svg> <?= htmlspecialchars((string) $service['rating']) ?> (<?= $reviewCount ?> ulasan)</p>
                    <?php endif; ?>
                </div>
            </section>

            <form class="customer-schedule" action="<?= htmlspecialchars($entryUrl) ?>" method="get" data-booking-entry data-slot-form data-service-id="<?= $slotServiceId ?>" data-duration="<?= $duration ?>">
                <?php if (!$canBook): ?>
                    <input type="hidden" name="redirect" value="booking">
                <?php endif; ?>
                <input type="hidden" name="service_id" value="<?= $slotServiceId ?>">
                <?php require dirname(__DIR__) . '/partials/slots.php'; ?>

                <?php
                $selectedStart = in_array($slotSelection, array_column(array_filter($slotData['slots'] ?? [], static fn(array $slot): bool => $slot['available']), 'time'), true)
                    ? DateTimeImmutable::createFromFormat('!H:i', $slotSelection, $slotToday->getTimezone())
                    : false;
                ?>
                <p class="customer-duration">
                    <svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>
                    <span>
                        <strong>Durasi sekitar <?= $duration % 60 === 0 ? ($duration / 60) . ' jam' : $duration . ' menit' ?></strong>
                        <span data-finish-estimate <?= $selectedStart ? '' : 'hidden' ?>>Perkiraan selesai pukul <span data-summary-end><?= $selectedStart ? $selectedStart->modify('+' . $duration . ' minutes')->format('H.i') : '' ?></span> WIB.</span>
                    </span>
                </p>
                <div class="customer-schedule-action">
                    <p><span>Per <?= htmlspecialchars($unit) ?></span><strong><?= htmlspecialchars($formattedPrice) ?></strong></p>
                    <button class="btn btn-accent" type="submit" data-booking-entry-button <?= $hasAvailableSlots ? '' : 'disabled' ?>>
                        <?= $canBook ? 'Lanjutkan pemesanan' : 'Masuk untuk lanjut' ?>
                        <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg>
                    </button>
                </div>
            </form>

            <div class="customer-detail-info">
                <section class="content-block">
                    <h2>Rincian layanan</h2>
                    <p><?= nl2br(htmlspecialchars($service['deskripsi'])) ?></p>
                    <p>Bayar tunai langsung ke penyedia setelah jasa selesai.</p>
                    <a class="btn catalog-button" href="<?= htmlspecialchars($base) ?>/toko/detail.php?id=<?= (int) $service['store_id'] ?>">Lihat profil <?= htmlspecialchars($service['toko']) ?></a>
                </section>
                <section class="content-block">
                    <h2>Ulasan pelanggan</h2>
                    <?php foreach ($reviews as $review): ?>
                        <?php
                        $reviewDate = substr($review['created_at'], 0, 10);
                        $reviewRating = (int) $review['rating'];
                        ?>
                        <article class="review-card">
                            <header>
                                <div>
                                    <h3><?= htmlspecialchars($review['author']) ?></h3>
                                    <time datetime="<?= htmlspecialchars($reviewDate) ?>"><?= htmlspecialchars(lb_date_label($reviewDate)) ?></time>
                                </div>
                            </header>
                            <div class="stars" aria-label="<?= $reviewRating ?> dari 5 bintang">
                                <?php for ($i = 0; $i < $reviewRating; $i++): ?>
                                    <svg class="icon" aria-hidden="true"><use href="#i-star"/></svg>
                                <?php endfor; ?>
                            </div>
                            <p><?= nl2br(htmlspecialchars($review['komentar'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                    <?php if (!$reviews): ?>
                        <p>Belum ada ulasan untuk jasa ini.</p>
                    <?php endif; ?>
                </section>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
