<?php
$pageTitle = 'Profil usaha';
$role = 'pemilik_toko';
$current = 'profil_toko';
require dirname(__DIR__) . '/layouts/header.php';
$profilePhoto = lb_media($ownerStore['foto_toko'] ?? null);
$profileFields = array_replace($ownerStore ?? [], array_filter($old, 'is_string'));
?>
<main id="main" class="container dashboard-layout">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="dashboard-heading">
            <div>
                <h1>Profil usaha</h1>
                <p>Informasi usaha ini ditampilkan di halaman publik agar pelanggan mengenal tim dan kontakmu.</p>
            </div>
        </div>
        <?php if (!$ownerStore): ?>
            <p class="empty-state">Profil usaha belum tersedia untuk akun ini.</p>
        <?php else: ?>
        <form class="panel" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <div class="field">
                <label class="form-label" for="nama_toko">Nama usaha</label>
                <input class="form-control" id="nama_toko" name="nama_toko" maxlength="110" value="<?= htmlspecialchars($profileFields['nama_toko']) ?>" required>
                <div class="field-error" data-error-for="nama_toko"></div>
            </div>
            <div class="field">
                <label class="form-label" for="deskripsi">Deskripsi usaha</label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" maxlength="2000" required><?= htmlspecialchars($profileFields['deskripsi']) ?></textarea>
                <div class="field-error" data-error-for="deskripsi"></div>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label class="form-label" for="alamat">Alamat usaha</label>
                    <input class="form-control" id="alamat" name="alamat" maxlength="255" value="<?= htmlspecialchars($profileFields['alamat']) ?>" required>
                    <div class="field-error" data-error-for="alamat"></div>
                </div>
                <div class="field">
                    <label class="form-label" for="no_telepon">Nomor telepon aktif</label>
                    <input class="form-control" type="tel" id="no_telepon" name="no_telepon" maxlength="24" value="<?= htmlspecialchars($profileFields['no_telepon']) ?>" required>
                    <div class="field-error" data-error-for="no_telepon"></div>
                </div>
            </div>
            <div class="field">
                <label class="form-label" for="area_layanan">Area layanan</label>
                <input class="form-control" id="area_layanan" name="area_layanan" maxlength="110" value="<?= htmlspecialchars($profileFields['area_layanan']) ?>" required>
            </div>
            <div class="field">
                <label class="form-label" for="foto_toko">Foto usaha</label>
                <div class="upload-preview<?= $profilePhoto ? ' has-image' : '' ?>" data-image-preview>
                    <?php if ($profilePhoto): ?>
                        <img src="<?= htmlspecialchars($profilePhoto) ?>" width="600" height="400" alt="Foto usaha <?= htmlspecialchars($ownerStore['nama_toko']) ?>">
                    <?php else: ?>
                        <span>Belum ada foto usaha</span>
                    <?php endif; ?>
                </div>
                <input class="form-control" type="file" id="foto_toko" name="foto_toko" accept="image/jpeg,image/png,image/webp" data-upload-preview aria-describedby="foto-toko-help">
                <p class="file-help" id="foto-toko-help">Pilih foto baru (JPG, PNG, atau WebP maksimal 5 MB) yang menampilkan tim atau hasil kerja asli.</p>
                <div class="field-error" data-error-for="foto_toko"></div>
            </div>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Simpan profil usaha</button>
                <a class="btn btn-outline-primary" href="dashboard.php">Kembali</a>
            </div>
        </form>
        <?php endif; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
