<?php
$pageTitle = 'Marketplace jasa UMKM sekitar';
$active = 'home';
require dirname(__DIR__) . '/layouts/header.php';

$catalogUrl = $base . '/layanan/index.php';
$joinUrl = $base . '/auth/register.php?role=pemilik_toko';
$isProvider = ($role ?? 'guest') === 'pemilik_toko';
if ($isProvider) {
    $joinUrl = $base . '/pemilik_toko/dashboard.php';
}

$landingCategories = [
    ['slug' => 'perbaikan', 'label' => 'Perbaikan rumah', 'work' => 'Pasang rak dinding', 'result' => 'Rak terpasang lurus'],
    ['slug' => 'kebersihan', 'label' => 'Kebersihan', 'work' => 'Bersihkan kaca', 'result' => 'Jendela bersih tanpa noda'],
    ['slug' => 'otomotif', 'label' => 'Otomotif', 'work' => 'Cek roda motor', 'result' => 'Roda siap dipakai lagi'],
    ['slug' => 'desain', 'label' => 'Desain kreatif', 'work' => 'Desain menu warung', 'result' => 'Menu siap dicetak'],
    ['slug' => 'pendidikan', 'label' => 'Les & kursus', 'work' => 'Dampingi latihan matematika', 'result' => 'Soal selesai dibahas'],
    ['slug' => 'taman', 'label' => 'Taman & kebun', 'work' => 'Pangkas tanaman', 'result' => 'Tanaman tertata rapi'],
    ['slug' => 'suruh', 'label' => 'Titip & antar', 'work' => 'Antar paket', 'result' => 'Paket sampai ke penerima'],
];
$categorySlugs = array_fill_keys(array_column($categories, 'slug'), true);
$categoryCounts = [];
foreach ($services as $service) {
    $slug = $service['category_slug'];
    $categoryCounts[$slug] = ($categoryCounts[$slug] ?? 0) + 1;
    if (!isset($categorySlugs['taman'])
        && (mb_stripos($service['nama_jasa'], 'taman') !== false || mb_stripos($service['toko'], 'taman') !== false)) {
        $categoryCounts['taman'] = ($categoryCounts['taman'] ?? 0) + 1;
    }
}
$categoryLinks = [];
foreach ($landingCategories as $category) {
    $slug = $category['slug'];
    $query = isset($categorySlugs[$slug])
        ? ['kategori' => $slug]
        : ['q' => $slug === 'taman' ? 'taman' : $category['label']];
    $categoryLinks[$slug] = $catalogUrl . '?' . http_build_query($query);
}
$illustrations = $asset . '/images/landing';
$landingReviews = $publicReviews ?? [];
$showReviewExamples = !$landingReviews;
if ($showReviewExamples) {
    $landingReviews = [
        ['author' => 'Nabila P.', 'nama_jasa' => 'Servis AC', 'rating' => 5, 'komentar' => 'Teknisinya datang sesuai jadwal. Penyebab AC bocor juga dijelaskan.'],
        ['author' => 'Raka D.', 'nama_jasa' => 'Bersih rumah', 'rating' => 5, 'komentar' => 'Tarifnya sudah kelihatan sebelum pesan. Rumah juga bersih sampai sudut.'],
        ['author' => 'Dini W.', 'nama_jasa' => 'Desain menu', 'rating' => 5, 'komentar' => 'Desain menunya pas buat warung saya. Revisi kecil selesai hari itu juga.'],
        ['author' => 'Bagas A.', 'nama_jasa' => 'Les matematika', 'rating' => 5, 'komentar' => 'Anak saya akhirnya berani bertanya saat les. Jadwalnya juga gampang disepakati.'],
    ];
}
?>

<dialog class="home-splash" id="home-splash" aria-labelledby="home-splash-label" data-home-splash>
    <span class="visually-hidden" id="home-splash-label">Pembuka LapakBae</span>
    <form method="dialog">
        <button type="submit" class="home-splash-skip" value="skip" autofocus>
            Lewati
            <svg class="home-arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
        </button>
    </form>
    <div class="home-splash-stage" aria-hidden="true">
        <span class="home-mark home-mark-splash"><i></i><i></i><i></i></span>
        <div class="home-splash-word">
            <span>lapakbae.</span><span>lapakbae.</span>
        </div>
        <p class="home-splash-tagline"><span>Jasa dekat.</span> <span>Usaha tumbuh.</span></p>
        <div class="home-splash-progress"><i></i><i></i><i></i></div>
    </div>
</dialog>
<script src="<?= htmlspecialchars($asset) ?>/js/home-splash.js"></script>

<header class="home-header" data-home-header>
    <div class="home-hero-nav home-wrap">
        <nav class="home-section-nav" aria-label="Bagian beranda" data-home-nav>
            <a href="#beranda-utama" aria-current="location">Beranda</a>
            <a href="#cara-kerja">Manfaat</a>
            <a href="#jasa">Jasa</a>
            <a href="#testimoni">Testimoni</a>
        </nav>
        <?php if (in_array($role ?? 'guest', ['pembeli', 'pemilik_toko', 'admin'], true)): ?>
            <a class="home-account" href="<?= htmlspecialchars($base . '/' . $role . '/dashboard.php') ?>">
                <svg aria-hidden="true"><use href="#i-user"/></svg>
                <span class="home-account-label">Akun saya</span>
            </a>
        <?php else: ?>
            <a class="home-account" href="<?= htmlspecialchars($base . '/auth/login.php') ?>">
                <svg aria-hidden="true"><use href="#i-user"/></svg>
                <span class="home-account-label">Masuk</span>
            </a>
        <?php endif; ?>
    </div>
</header>

<main id="main" class="home-landing" data-home-landing>
    <section id="beranda-utama" class="home-hero home-wrap" aria-labelledby="home-title" tabindex="-1">

        <div class="home-hero-copy">
            <p class="home-lockup" data-hero-lockup>
                <span class="home-mark" aria-hidden="true"><i></i><i></i><i></i></span>
                <span>lapakbae.</span>
            </p>
            <h1 id="home-title" class="home-motto">
                <span><span data-hero-line>Jasa dekat.</span></span>
                <span><span data-hero-line>Usaha tumbuh.</span></span>
            </h1>
            <div class="home-hero-action" data-hero-action>
                <p>Temukan jasa di sekitarmu dan bantu usaha lokal bertumbuh.</p>
                <a class="home-cta" href="#jasa">
                    Cari jasa
                    <svg class="home-arrow home-arrow-down" aria-hidden="true"><use href="#i-arrow"/></svg>
                </a>
            </div>
        </div>

        <div class="home-hero-services">
            <a class="home-hero-service" href="<?= htmlspecialchars($categoryLinks['kebersihan']) ?>">
                <img src="<?= htmlspecialchars($illustrations) ?>/kebersihan.webp" alt="" width="400" height="400">
                <span>Bersih rumah</span>
            </a>
            <a class="home-hero-service" href="<?= htmlspecialchars($categoryLinks['desain']) ?>">
                <img src="<?= htmlspecialchars($illustrations) ?>/desain.webp" alt="" width="400" height="400">
                <span>Desain menu</span>
            </a>
        </div>

        <a class="home-hero-cue" href="#cara-kerja">
            Kenali manfaatnya
            <svg class="home-arrow home-arrow-down" aria-hidden="true"><use href="#i-arrow"/></svg>
        </a>
    </section>

    <section id="cara-kerja" class="home-benefits home-wrap" aria-labelledby="home-benefit-title" tabindex="-1">
        <div class="home-benefit-heading">
            <div>
                <p class="home-section-label">Manfaat untuk UMKM jasa</p>
                <h2 id="home-benefit-title">Keahlianmu,<br> makin dikenal</h2>
            </div>
            <p class="home-benefit-intro">Pamerkan keahlian, atur pesanan, dan bangun kepercayaan pelanggan dalam satu tempat.</p>
        </div>
        <div class="home-benefit-grid" data-home-benefits>
            <article class="home-benefit-card">
                <div class="home-benefit-icon" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none">
                        <path d="M4 7h28v22H4zM4 13h28M9 10h2m3 0h2m-7 8h11M9 22h7"/>
                        <circle cx="29" cy="28" r="4"/>
                    </svg>
                </div>
                <h3>Lebih mudah ditemukan</h3>
                <p>Tampilkan layanan, tarif, dan hasil kerja agar pelanggan sekitar tahu keahlianmu.</p>
            </article>
            <article class="home-benefit-card">
                <div class="home-benefit-icon" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none">
                        <path d="M4 8h28v23H4zM4 14h28M10 4v7m16-7v7"/>
                        <circle cx="12" cy="21" r="1.5"/><circle cx="18" cy="21" r="1.5"/><circle cx="24" cy="21" r="1.5"/>
                    </svg>
                </div>
                <h3>Pesanan lebih rapi</h3>
                <p>Atur slot waktu dan cek pesanan masuk dari satu tempat.</p>
            </article>
            <article class="home-benefit-card">
                <div class="home-benefit-icon" aria-hidden="true">
                    <svg viewBox="0 0 36 36" fill="none">
                        <path d="M5 6h26v20H15l-6 6v-6H5zm5 7h16m-16 5h12"/>
                        <circle cx="29" cy="25" r="4"/>
                    </svg>
                </div>
                <h3>Bangun kepercayaan</h3>
                <p>Ulasan dan portofolio membantu pelanggan memilih jasamu.</p>
            </article>
        </div>
    </section>

    <section id="jasa" class="home-categories" aria-labelledby="home-categories-title" tabindex="-1" data-home-categories>
        <div class="home-wrap">
            <div class="home-category-intro">
                <p class="home-section-label">Kategori jasa</p>
                <h2 id="home-categories-title">Jasa apa yang bisa kamu buka?</h2>
            </div>
            <div class="home-category-layout">
                <?php foreach (['work' => 'activity', 'result' => 'result'] as $caption => $side): ?>
                    <div class="home-category-art home-category-art--<?= $side ?>" aria-hidden="true">
                        <?php foreach ($landingCategories as $index => $category): ?>
                            <figure class="<?= $index === 0 ? 'is-active' : '' ?>" data-category-art="<?= htmlspecialchars($category['slug']) ?>">
                                <img src="<?= htmlspecialchars($illustrations . '/' . $category['slug'] . ($caption === 'result' ? '-hasil' : '')) ?>.webp" alt="" width="400" height="400" loading="lazy" decoding="async">
                                <figcaption><?= htmlspecialchars($category[$caption]) ?></figcaption>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <ul class="home-category-list">
                    <?php foreach ($landingCategories as $index => $category): ?>
                        <?php
                        $slug = $category['slug'];
                        $count = $categoryCounts[$slug] ?? 0;
                        ?>
                        <li class="<?= $index === 0 ? 'is-active' : '' ?>" data-home-category="<?= htmlspecialchars($slug) ?>">
                            <a href="<?= htmlspecialchars($categoryLinks[$slug]) ?>">
                                <img class="home-category-thumb" src="<?= htmlspecialchars($illustrations . '/' . $slug) ?>.webp" alt="" width="400" height="400" loading="lazy" decoding="async">
                                <span>
                                    <span class="home-category-name"><?= htmlspecialchars($category['label']) ?></span>
                                    <span class="home-category-example"><?= htmlspecialchars($category['work'] . ' · ' . $category['result']) ?></span>
                                    <?php if ($count > 0): ?>
                                        <span class="visually-hidden">, <?= $count ?> jasa tersedia</span>
                                    <?php endif; ?>
                                </span>
                                <span class="home-category-link-arrow" aria-hidden="true">↗</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <a class="home-category-catalog" href="<?= htmlspecialchars($catalogUrl) ?>">Lihat semua jasa</a>
        </div>
    </section>

    <section id="testimoni" class="home-reviews home-wrap" aria-labelledby="home-reviews-title" tabindex="-1" data-home-reviews>
        <p class="home-section-label">Testimoni</p>
        <h2 id="home-reviews-title">Cerita pelanggan</h2>
        <?php if ($showReviewExamples): ?>
            <p class="home-review-context">Contoh ulasan</p>
        <?php endif; ?>
        <ul class="home-review-list" id="home-review-list" aria-label="<?= $showReviewExamples ? 'Contoh ulasan' : 'Ulasan pelanggan' ?>" tabindex="0" data-review-track data-lenis-prevent>
            <?php foreach ($landingReviews as $review): ?>
                <?php
                $rating = max(1, min(5, (int) $review['rating']));
                $author = trim($review['author']);
                ?>
                <li class="home-review-card">
                    <span class="home-review-rating">
                        <span class="visually-hidden"><?= $rating ?> dari 5 bintang</span>
                        <span aria-hidden="true"><?= str_repeat('★', $rating) ?><?= str_repeat('☆', 5 - $rating) ?></span>
                    </span>
                    <?php if (trim($review['komentar'] ?? '') !== ''): ?>
                        <blockquote><p>“<?= htmlspecialchars($review['komentar']) ?>”</p></blockquote>
                    <?php endif; ?>
                    <div class="home-review-author">
                        <span class="home-review-avatar" aria-hidden="true"><?= htmlspecialchars(lb_initials($author)) ?></span>
                        <div>
                            <strong><?= htmlspecialchars($author) ?></strong>
                            <p><?= htmlspecialchars($review['nama_jasa']) ?></p>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="home-review-navigation" data-review-navigation hidden>
            <p>Geser untuk membaca ulasan lainnya</p>
            <div>
                <button type="button" aria-label="Ulasan sebelumnya" aria-controls="home-review-list" data-review-prev>
                    <svg class="home-arrow home-arrow-back" aria-hidden="true"><use href="#i-arrow"/></svg>
                </button>
                <button type="button" aria-label="Ulasan berikutnya" aria-controls="home-review-list" data-review-next>
                    <svg class="home-arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
                </button>
            </div>
        </div>
    </section>

    <section class="home-partnership" aria-labelledby="home-partnership-title">
        <div class="home-wrap home-partnership-content">
            <h2 id="home-partnership-title" data-home-partnership>Besarkan usaha<br> bersama</h2>
            <a class="home-cta" href="<?= htmlspecialchars($joinUrl) ?>" <?= $isProvider ? '' : 'data-home-join' ?>>
                <?= $isProvider ? 'Kelola usaha' : 'Gabung usaha' ?>
                <svg class="home-arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
            </a>
        </div>
    </section>
</main>

<?php if (!$isProvider): ?>
    <dialog class="home-join-dialog" id="home-join-dialog" aria-labelledby="home-join-title" aria-describedby="home-join-description" data-lenis-prevent>
        <span class="home-mark" aria-hidden="true"><i></i><i></i><i></i></span>
        <h2 id="home-join-title">Gabung LapakBAE</h2>
        <p id="home-join-description">Siapkan nama usaha, kategori jasa, dan wilayah layanan.</p>
        <div class="home-join-actions">
            <form method="dialog">
                <button type="submit" class="home-cta home-cta-muted" autofocus>
                    <svg class="home-arrow home-arrow-back" aria-hidden="true"><use href="#i-arrow"/></svg>
                    Kembali
                </button>
            </form>
            <a class="home-cta" href="<?= htmlspecialchars($joinUrl) ?>">
                Daftar usaha
                <svg class="home-arrow" aria-hidden="true"><use href="#i-arrow"/></svg>
            </a>
        </div>
    </dialog>
<?php endif; ?>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
