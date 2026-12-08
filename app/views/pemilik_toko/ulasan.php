<?php
$pageTitle = 'Ulasan pelanggan';
$role = 'pemilik_toko';
$current = 'ulasan';
require dirname(__DIR__) . '/layouts/header.php';
?>
<main id="main" class="container dashboard-layout">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="dashboard-heading">
            <div>
                <h1>Ulasan pelanggan</h1>
                <p>Masukan dari pelanggan setelah status booking ditandai selesai.</p>
            </div>
        </div>
        <?php if (!$reviews): ?>
            <section class="empty-state">
                <h2>Belum ada ulasan masuk</h2>
                <p>Ulasan tampil setelah pelanggan menilai pekerjaan yang selesai.</p>
            </section>
        <?php else: ?>
        <section class="panel" aria-label="Ulasan pelanggan">
            <?php foreach ($reviews as $review): ?>
                <?php $rating = (int) $review['rating']; ?>
                <article class="review-card">
                    <header>
                        <span class="avatar" aria-hidden="true"><?= htmlspecialchars(lb_initials($review['author'])) ?></span>
                        <div>
                            <h2><?= htmlspecialchars($review['author']) ?></h2>
                            <p class="muted small-text"><?= htmlspecialchars($review['nama_jasa']) ?> · <?= htmlspecialchars($review['kode_booking']) ?></p>
                        </div>
                        <a class="btn btn-outline-primary btn-sm ms-auto" href="detail_booking.php?id=<?= (int) $review['booking_id'] ?>">Lihat booking</a>
                    </header>
                    <p class="stars">
                        <span class="visually-hidden"><?= $rating ?> dari 5 bintang</span>
                        <?php for ($star = 1; $star <= $rating; $star++): ?>
                            <svg class="icon" aria-hidden="true"><use href="#i-star"/></svg>
                        <?php endfor; ?>
                    </p>
                    <p><?= nl2br(htmlspecialchars($review['komentar'])) ?></p>
                    <?php if ($review['status'] === 'nonaktif'): ?><small>Disembunyikan oleh admin</small><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
        <?php endif; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
