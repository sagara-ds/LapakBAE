<?php
if ($service['status'] !== 'aktif' || $service['store_status'] !== 'aktif') return;
$serviceUrl = $base . '/layanan/detail.php?id=' . (int) $service['id'];
$serviceImage = lb_media($service['gambar'] ?? null);
$reviewCount = (int) ($service['ulasan'] ?? 0);
?>
<article class="service-card" data-service-card data-item data-name="<?= htmlspecialchars($service['nama_jasa']) ?>" data-category="<?= htmlspecialchars($service['category_slug']) ?>" data-location="<?= htmlspecialchars($service['area_layanan']) ?>" data-price="<?= htmlspecialchars((string)$service['harga']) ?>" data-id="<?= htmlspecialchars((string)$service['id']) ?>">
    <a class="service-image-wrap" href="<?= htmlspecialchars($serviceUrl) ?>" tabindex="-1" aria-hidden="true">
        <?php if ($serviceImage): ?>
            <img class="service-image" src="<?= htmlspecialchars($serviceImage) ?>" alt="" width="600" height="400" loading="lazy">
        <?php else: ?>
            <span class="service-image service-photo-empty"><svg class="icon" aria-hidden="true"><use href="#i-briefcase"/></svg></span>
        <?php endif; ?>
    </a>
    <div class="service-body">
        <div class="service-top-meta">
            <span class="service-provider">
                <span class="tiny-avatar" aria-hidden="true"><?= htmlspecialchars($service['inisial']) ?></span>
                <span><?= htmlspecialchars($service['toko']) ?></span>
            </span>
            <span class="category-chip"><?= htmlspecialchars(ucfirst($service['category_slug'])) ?></span>
        </div>
        <?php if (empty($catalogCard)): ?>
            <h3><a class="service-title-link" href="<?= htmlspecialchars($serviceUrl) ?>"><?= htmlspecialchars($service['nama_jasa']) ?></a></h3>
        <?php else: ?>
            <h3><?= htmlspecialchars($service['nama_jasa']) ?></h3>
        <?php endif; ?>
        <div class="service-meta">
            <span>
                <svg class="icon" aria-hidden="true"><use href="#i-pin"/></svg>
                <?= htmlspecialchars($service['area_layanan']) ?>
            </span>
            <span class="service-duration">
                <svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>
                <?= htmlspecialchars((string)$service['durasi_menit']) ?> mnt
            </span>
            <?php if ($reviewCount > 0 && !empty($service['rating'])): ?>
                <span class="rating">
                    <svg class="icon" aria-hidden="true"><use href="#i-star"/></svg>
                    <?= htmlspecialchars((string)$service['rating']) ?> (<?= $reviewCount ?>)
                </span>
            <?php endif; ?>
        </div>
        <div class="service-price">
            <div class="price-stack">
                <strong>Rp<?= htmlspecialchars(number_format($service['harga'], 0, ',', '.')) ?></strong>
                <span>/ <?= htmlspecialchars($service['satuan_harga']) ?></span>
            </div>
            <?php if (empty($catalogCard)): ?>
                <a class="btn btn-accent btn-xs service-cta" href="<?= htmlspecialchars($serviceUrl) ?>">Pesan Jasa</a>
            <?php else: ?>
                <a class="btn catalog-button service-cta" href="<?= htmlspecialchars($serviceUrl) ?>" aria-label="Lihat jadwal <?= htmlspecialchars($service['nama_jasa']) ?>">
                    <span>Lihat jadwal</span><svg class="icon" aria-hidden="true"><use href="#i-chevron"/></svg>
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
