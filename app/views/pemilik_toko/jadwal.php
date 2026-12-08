<?php
$pageTitle = 'Jadwal usaha';
$role = 'pemilik_toko';
$current = 'jadwal';
require dirname(__DIR__) . '/layouts/header.php';
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$openDays = is_array($old['hari'] ?? null) && is_array($old['status'] ?? []) ? ($old['status'] ?? []) : null;
$openingTimes = is_array($old['jam_mulai'] ?? null) ? $old['jam_mulai'] : [];
$closingTimes = is_array($old['jam_selesai'] ?? null) ? $old['jam_selesai'] : [];
$closureForm = ($old['operation'] ?? '') === 'remove_closure' ? [] : $old;
?>
<main id="main" class="container dashboard-layout">
    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
    <div class="dashboard-main">
        <div class="dashboard-heading">
            <div>
                <h1>Jadwal operasional</h1>
                <p>Atur jam buka mingguan dan tanggal libur usaha untuk membatasi slot booking pelanggan.</p>
            </div>
            <a class="btn btn-outline-primary" href="#tanggal-libur">Atur tanggal libur</a>
        </div>

        <form class="panel mb-4" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <h2 class="field-group-title">Jam buka mingguan</h2>
            <p class="panel-description">Centang hari buka lalu atur jam operasional. Jam tutup wajib lebih akhir dari jam buka.</p>
            <div class="week-editor">
                <?php foreach ($days as $index => $day): ?>
                    <?php
                    $dayNumber = $index + 1;
                    $storedDay = $weeklySchedule[$dayNumber] ?? [];
                    $dayOpen = $openDays !== null ? ($openDays[$dayNumber] ?? null) === '1' : (int) ($storedDay['status'] ?? 0) === 1;
                    $dayStart = is_string($openingTimes[$dayNumber] ?? null) ? $openingTimes[$dayNumber] : ($storedDay['jam_mulai'] ?? '08:00');
                    $dayEnd = is_string($closingTimes[$dayNumber] ?? null) ? $closingTimes[$dayNumber] : ($storedDay['jam_selesai'] ?? '17:00');
                    ?>
                    <div class="week-row">
                        <input type="hidden" name="hari[<?= htmlspecialchars((string)$dayNumber) ?>]" value="<?= htmlspecialchars((string)$dayNumber) ?>">
                        <div class="week-day-toggle">
                            <label class="toggle-check">
                                <input type="checkbox" name="status[<?= $dayNumber ?>]" value="1" <?= $dayOpen ? 'checked' : '' ?>>
                                <strong><?= htmlspecialchars($day) ?></strong>
                            </label>
                        </div>
                        <div>
                            <label class="form-label" for="start-<?= htmlspecialchars((string)$index) ?>">Jam buka</label>
                            <input class="form-control" type="time" id="start-<?= $index ?>" name="jam_mulai[<?= $dayNumber ?>]" value="<?= htmlspecialchars($dayStart) ?>">
                            <p class="field-error" data-error-for="jam_mulai[<?= htmlspecialchars((string)$dayNumber) ?>]"></p>
                        </div>
                        <div>
                            <label class="form-label" for="end-<?= htmlspecialchars((string)$index) ?>">Jam tutup</label>
                            <input class="form-control" type="time" id="end-<?= $index ?>" name="jam_selesai[<?= $dayNumber ?>]" value="<?= htmlspecialchars($dayEnd) ?>">
                            <p class="field-error" data-error-for="jam_selesai[<?= htmlspecialchars((string)$dayNumber) ?>]"></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="form-actions">
                <button class="btn btn-accent" type="submit">Simpan jadwal mingguan</button>
            </div>
        </form>

        <form id="tanggal-libur" class="panel" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <h2 class="field-group-title">Tanggal libur khusus</h2>
            <p class="panel-description">Tambahkan tanggal tutup sementara di luar hari libur rutin mingguan.</p>
            <div class="form-grid">
                <div class="field">
                    <label class="form-label" for="tanggal">Tanggal tutup</label>
                    <input class="form-control" type="date" id="tanggal" name="tanggal" min="<?= lb_wib_date() ?>" value="<?= htmlspecialchars(lb_input($closureForm, 'tanggal')) ?>" required>
                    <p class="field-error" data-error-for="tanggal"><?= htmlspecialchars($errors['tanggal'] ?? '') ?></p>
                </div>
                <div class="field">
                    <label class="form-label" for="keterangan">Keterangan libur</label>
                    <input class="form-control" id="keterangan" name="keterangan" maxlength="255" placeholder="Contoh: libur hari raya" value="<?= htmlspecialchars(lb_input($closureForm, 'keterangan')) ?>" required>
                    <p class="field-error" data-error-for="keterangan"><?= htmlspecialchars($errors['keterangan'] ?? '') ?></p>
                </div>
            </div>
            <button class="btn btn-outline-primary" type="submit">Simpan tanggal libur</button>
        </form>
        <?php if ($storeClosures): ?>
            <section class="panel mt-4" aria-labelledby="saved-closures">
                <h2 id="saved-closures" class="field-group-title">Tanggal libur tersimpan</h2>
                <ul class="list-group list-group-flush">
                    <?php foreach ($storeClosures as $closure): ?>
                        <li class="list-group-item px-0 d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <time datetime="<?= htmlspecialchars($closure['tanggal']) ?>"><strong><?= htmlspecialchars(lb_date_label($closure['tanggal'])) ?></strong></time>
                                <p class="mb-0"><?= htmlspecialchars($closure['keterangan']) ?></p>
                            </div>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                                <input type="hidden" name="tanggal" value="<?= htmlspecialchars($closure['tanggal']) ?>">
                                <button class="btn btn-outline-primary btn-sm" type="submit" name="operation" value="remove_closure" aria-label="Hapus libur <?= htmlspecialchars(lb_date_label($closure['tanggal'])) ?>">Hapus libur</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
