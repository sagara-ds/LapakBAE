<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/backend/database.php';
require dirname(__DIR__) . '/app/backend/http.php';

$command = $argv[1] ?? '';
if (!in_array($command, ['init', 'admin', 'seed-local'], true)) {
    fwrite(STDERR, "Gunakan: php bin/lapakbae.php init | admin ALAMAT_EMAIL | seed-local\n");
    exit(1);
}
try {
    $db = lb_db();
    if ($command === 'init') {
        echo "Database siap.\n";
        exit;
    }

    if ($command === 'admin') {
        $email = lb_email($argv[2] ?? '');
        $hash = lb_password(getenv('LAPAKBAE_ADMIN_PASSWORD'));
        lb_stmt($db, "INSERT INTO users (nama, email, password_hash, role) VALUES ('Admin LapakBae', ?, ?, 'admin')", [$email, $hash]);
        echo "Akun admin dibuat.\n";
        exit;
    }

    $hash = lb_password(getenv('LAPAKBAE_SEED_PASSWORD'));
    $db->beginTransaction();
    $createUser = $db->prepare('INSERT OR IGNORE INTO users (nama, email, password_hash, role, no_telepon, alamat) VALUES (?, ?, ?, ?, ?, ?)');
    $createUser->execute(['Admin LapakBae', 'admin@lapakbae.test', $hash, 'admin', '', '']);
    $createUser->execute(['Pelanggan Lokal', 'pembeli@lapakbae.test', $hash, 'pembeli', '081234567890', 'Purwokerto Utara']);
    $providers = [
        ['resik', 'Resik Apik', 1, 'Purwokerto Utara', 'cleaning.jpg', 'Bersih rumah menyeluruh', 'Membersihkan lantai, kamar mandi, dan dapur.', 150000, 'kunjungan', 120],
        ['ruang', 'Ruang Rupa', 4, 'Purwokerto', 'design.jpg', 'Desain logo usaha', 'Dua konsep logo dan dua kali revisi.', 250000, 'pekerjaan', 180],
        ['kawan', 'Kawan Belajar', 5, 'Purwokerto Selatan', 'education.jpg', 'Les privat di rumah', 'Pendampingan pelajaran sekolah sesuai kebutuhan.', 60000, 'jam', 60],
        ['kebon', 'Kebon Apik', 1, 'Purwokerto Utara', 'garden.jpg', 'Rapikan halaman dan taman', 'Merapikan tanaman serta membersihkan halaman.', 120000, 'kunjungan', 90],
        ['adem', 'Bengkel Adem', 2, 'Purwokerto Timur', null, 'Servis AC rumah', 'Pembersihan filter dan pengecekan suhu AC.', 75000, 'unit', 60],
        ['titip', 'Titip Bae', 3, 'Purwokerto Utara', 'errands.jpg', 'Titip belanja kebutuhan harian', 'Bantuan belanja di pasar atau toko terdekat.', 20000, 'perjalanan', 60],
        ['apik', 'Apik Motor', 6, 'Purwokerto Barat', null, 'Cuci motor di rumah', 'Jasa cuci motor dengan peralatan dari penyedia.', 30000, 'motor', 45],
    ];
    foreach ($providers as [$slug, $name, $category, $area, $photo, $service, $description, $price, $unit, $duration]) {
        $email = $slug . '@lapakbae.test';
        $createUser->execute([$name, $email, $hash, 'pemilik_toko', '081234567891', $area]);
        if ($createUser->rowCount() < 1) {
            continue;
        }
        $userId = $db->lastInsertId();
        lb_stmt($db, "INSERT INTO stores (user_id, nama_toko, category_id, area_layanan, alamat, no_telepon, deskripsi, foto_toko, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'aktif')", [$userId, $name, $category, $area, $area, '081234567891', $description, $photo]);
        $storeId = (int) $db->lastInsertId();
        lb_install_default_schedule($db, $storeId);
        lb_stmt($db, 'INSERT INTO services (store_id, category_id, nama_jasa, deskripsi, harga, satuan_harga, durasi_menit, area_layanan, gambar)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$storeId, $category, $service, $description, $price, $unit, $duration, $area, $photo]);
    }
    $db->commit();
    echo "Katalog dan akun lokal siap.\n";
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, $error instanceof DomainException ? $error->getMessage() . "\n" : "Penyiapan database belum selesai. Periksa konfigurasi atau akun yang sudah ada.\n");
    exit(1);
}
