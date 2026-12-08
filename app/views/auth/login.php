<?php
$pageTitle = 'Masuk ke akun';
require dirname(__DIR__) . '/layouts/header.php';
$resumeBooking = lb_booking_return($_GET);
$registerQuery = array_intersect_key($_GET, array_flip(['redirect', 'service_id', 'tanggal_booking', 'jam_mulai', 'next']));
$chosenService = $resumeBooking
    ? current(array_filter($services, static fn(array $item): bool => (string) $item['id'] === lb_input($_GET, 'service_id')))
    : null;
?>
<main id="main" class="container auth-section">
    <div class="auth-card-shell">
        <section class="panel auth-form">
            <h1><?= $chosenService ? 'Masuk untuk memesan' : 'Masuk ke LapakBae' ?></h1>
            <p class="panel-description"><?= $chosenService ? 'Pilihan jadwalmu akan dibawa ke formulir pesanan.' : 'Lihat pesananmu atau kelola usaha dengan akun LapakBae.' ?></p>
            <?php if ($chosenService): ?>
                <p class="alert auth-schedule"><strong><?= htmlspecialchars($chosenService['nama_jasa']) ?></strong><br><?= htmlspecialchars(lb_input($_GET, 'tanggal_booking') . ' · ' . lb_input($_GET, 'jam_mulai') . ' WIB') ?></p>
            <?php endif; ?>
            <form data-busy-label="Memeriksa akun…" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
                <div class="field">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" placeholder="nama@email.com" autocomplete="email" value="<?= htmlspecialchars(lb_input($old, 'email')) ?>" required>
                    <p class="field-error" data-error-for="email"></p>
                </div>
                <div class="field">
                    <label class="form-label" for="password">Kata sandi</label>
                    <div class="password-wrap">
                        <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required minlength="8">
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-pressed="false">Lihat</button>
                    </div>
                    <p class="field-error" data-error-for="password"></p>
                </div>
                <button class="btn btn-accent w-100" type="submit"><?= $chosenService ? 'Masuk dan lanjutkan' : 'Masuk' ?></button>
            </form>
            <p class="auth-bottom">Belum punya akun? <a href="<?= htmlspecialchars($base . '/auth/register.php?' . http_build_query($registerQuery)) ?>">Daftar akun</a></p>
        </section>
    </div>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
