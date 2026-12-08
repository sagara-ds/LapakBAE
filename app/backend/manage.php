<?php
declare(strict_types=1);

function lb_owner_store(PDO $db, array $actor): array
{
    if ($actor['role'] !== 'pemilik_toko' || !($store = lb_row($db, 'SELECT * FROM stores WHERE user_id = ?', [$actor['id']]))) {
        throw new DomainException('Profil usaha belum tersedia untuk akun ini.');
    }
    return $store;
}

function lb_upload(string $field): ?string
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || !is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('Pilih gambar dengan ukuran maksimal 5 MB.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $kind = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $size = @getimagesize($file['tmp_name']);
    if (!isset($types[$kind]) || !$size || $size['mime'] !== $kind || $size[0] > 6000 || $size[1] > 6000) {
        throw new DomainException('Gunakan gambar JPG, PNG, atau WebP dengan sisi maksimal 6.000 piksel.');
    }
    $dir = dirname(__DIR__, 2) . '/storage/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('Penyimpanan foto tidak tersedia.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$kind];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Gambar tidak dapat disimpan.');
    }
    return $name;
}

function lb_save_profile(PDO $db, array $actor, array $input): void
{
    [$name, $email, $phone, $address] = lb_account_fields($input);
    lb_stmt($db, 'UPDATE users SET nama = ?, email = ?, no_telepon = ?, alamat = ? WHERE id = ?', [
        $name, $email, $phone, $address, $actor['id'],
    ]);
}

function lb_save_store(PDO $db, array $actor, int $id, array $input): void
{
    $store = $actor['role'] === 'admin'
        ? lb_row($db, 'SELECT * FROM stores WHERE id = ?', [$id])
        : lb_owner_store($db, $actor);
    if (!$store) {
        throw new DomainException('Usaha tidak ditemukan.');
    }
    $name = lb_text($input, 'nama_toko', 'Nama usaha', 110);
    $address = lb_text($input, 'alamat', 'Alamat usaha', 255);
    $phone = lb_phone($input);
    $description = lb_text($input, 'deskripsi', 'Deskripsi usaha', 2000);
    $area = array_key_exists('area_layanan', $input) ? lb_text($input, 'area_layanan', 'Area layanan', 110) : $store['area_layanan'];
    $photo = lb_upload('foto_toko') ?? $store['foto_toko'];
    lb_stmt($db, 'UPDATE stores SET nama_toko = ?, alamat = ?, no_telepon = ?, deskripsi = ?, area_layanan = ?, foto_toko = ? WHERE id = ?', [
        $name, $address, $phone, $description, $area, $photo, $store['id'],
    ]);
}

function lb_save_service(PDO $db, array $actor, ?int $id, array $input): void
{
    $existing = $id ? lb_row($db, 'SELECT * FROM services WHERE id = ?', [$id]) : null;
    if ($id && !$existing) {
        throw new DomainException('Jasa tidak ditemukan.');
    }
    $storeId = $actor['role'] === 'admin'
        ? lb_integer($input, 'store_id')
        : (int) lb_owner_store($db, $actor)['id'];
    if ($existing && (int) $existing['store_id'] !== $storeId) {
        throw new DomainException('Penyedia jasa yang sudah tercatat tidak dapat diganti.');
    }
    if (!lb_row($db, 'SELECT id FROM stores WHERE id = ?', [$storeId])) {
        throw new DomainException('Pilih penyedia jasa yang tersedia.');
    }
    $category = lb_integer($input, 'category_id');
    $categorySql = 'SELECT id FROM categories WHERE id = ?' . ($actor['role'] === 'admin' ? '' : " AND status = 'aktif'");
    if (!lb_row($db, $categorySql, [$category])) {
        throw new DomainException('Pilih kategori yang tersedia.');
    }
    $duration = lb_integer($input, 'durasi_menit', 15, 540);
    if ($duration % 15 !== 0) {
        throw new DomainException('Gunakan durasi dalam kelipatan 15 menit.');
    }
    $values = [
        $category,
        lb_text($input, 'nama_jasa', 'Nama jasa', 150),
        lb_text($input, 'deskripsi', 'Deskripsi jasa', 2000),
        lb_integer($input, 'harga', 0, 1000000000),
        lb_text($input, 'satuan_harga', 'Satuan harga', 40),
        $duration,
        lb_text($input, 'area_layanan', 'Area layanan', 110),
        lb_upload('gambar') ?? ($existing['gambar'] ?? null),
    ];
    if ($id) {
        lb_stmt($db, 'UPDATE services SET category_id = ?, nama_jasa = ?, deskripsi = ?, harga = ?, satuan_harga = ?, durasi_menit = ?, area_layanan = ?, gambar = ? WHERE id = ?', [...$values, $id]);
    } else {
        lb_stmt($db, 'INSERT INTO services (category_id, nama_jasa, deskripsi, harga, satuan_harga, durasi_menit, area_layanan, gambar, store_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$values, $storeId]);
    }
    lb_stmt($db, 'UPDATE stores SET category_id = COALESCE(category_id, ?) WHERE id = ?', [$category, $storeId]);
}

function lb_save_schedule(PDO $db, array $actor, array $input): void
{
    $storeId = lb_owner_store($db, $actor)['id'];
    $rows = [];
    for ($day = 1; $day <= 7; ++$day) {
        $open = ($input['status'][$day] ?? null) === '1';
        $start = $open ? ($input['jam_mulai'][$day] ?? '') : '08:00';
        $end = $open ? ($input['jam_selesai'][$day] ?? '') : '17:00';
        if (!is_string($start) || !is_string($end) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $start)
            || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $end) || $end <= $start) {
            throw new DomainException('Jam buka dan tutup harus valid. Jam tutup harus lebih akhir.');
        }
        $rows[] = [$storeId, $day, (int) $open, $start, $end];
    }
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO schedules (store_id, hari, status, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)
            ON CONFLICT(store_id, hari) DO UPDATE SET status = excluded.status, jam_mulai = excluded.jam_mulai, jam_selesai = excluded.jam_selesai');
        foreach ($rows as $row) {
            $stmt->execute($row);
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function lb_save_closure(PDO $db, array $actor, array $input, bool $remove): void
{
    $storeId = lb_owner_store($db, $actor)['id'];
    $date = lb_input($input, 'tanggal');
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Jakarta'));
    if (!$value || $value->format('Y-m-d') !== $date || (!$remove && $date < lb_wib_date())) {
        throw new DomainException('Pilih tanggal libur yang valid.');
    }
    if ($remove) {
        lb_stmt($db, 'DELETE FROM store_closures WHERE store_id = ? AND tanggal = ?', [$storeId, $date]);
        return;
    }
    $reason = lb_text($input, 'keterangan', 'Keterangan libur', 255);
    $write = lb_stmt($db, "INSERT INTO store_closures (store_id, tanggal, keterangan)
        SELECT ?, ?, ? WHERE NOT EXISTS (
            SELECT 1 FROM bookings WHERE store_id = ? AND tanggal_booking = ? AND status IN ('menunggu_konfirmasi','dikonfirmasi','sedang_dikerjakan')
        )
        ON CONFLICT(store_id, tanggal) DO UPDATE SET keterangan = excluded.keterangan", [$storeId, $date, $reason, $storeId, $date]);
    if (!$write->rowCount()) {
        throw new DomainException('Tanggal ini masih memiliki pesanan aktif.');
    }
}

function lb_admin_save(PDO $db, array $actor, string $type, ?int $id, array $input): void
{
    if ($type === 'layanan') {
        lb_save_service($db, $actor, $id, $input);
        return;
    }
    if ($type === 'toko' && $id) {
        lb_save_store($db, $actor, $id, $input);
        return;
    }
    if ($type === 'kategori') {
        $slug = lb_input($input, 'slug');
        if (strlen($slug) > 64 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw new DomainException('Slug kategori harus berisi huruf kecil, angka, atau tanda hubung.');
        }
        $fields = [$slug, lb_text($input, 'nama_kategori', 'Nama kategori', 80), lb_text($input, 'deskripsi', 'Keterangan singkat', 255, false)];
        if ($id) {
            lb_stmt($db, 'UPDATE categories SET slug = ?, nama = ?, teks = ? WHERE id = ?', [...$fields, $id]);
        } else {
            lb_stmt($db, 'INSERT INTO categories (slug, nama, teks) VALUES (?, ?, ?)', $fields);
        }
        return;
    }
    if ($type !== 'pengguna') {
        throw new DomainException('Usaha baru dibuat saat pemilik membuka akun.');
    }
    $fields = lb_account_fields($input);
    $role = lb_input($input, 'role');
    if (!in_array($role, ['pembeli', 'pemilik_toko', 'admin'], true)) {
        throw new DomainException('Peran akun tidak valid.');
    }
    $password = $input['password'] ?? '';
    if ($id) {
        $old = lb_row($db, 'SELECT role, password_hash FROM users WHERE id = ?', [$id]);
        if (!$old || $old['role'] !== $role) {
            throw new DomainException('Peran akun yang sudah dibuat tidak dapat diganti.');
        }
        $hash = $password === '' ? $old['password_hash'] : lb_password($password);
        lb_stmt($db, 'UPDATE users SET nama = ?, email = ?, no_telepon = ?, alamat = ?, password_hash = ? WHERE id = ?', [...$fields, $hash, $id]);
        return;
    }
    $hash = lb_password($password);
    $db->beginTransaction();
    try {
        lb_stmt($db, 'INSERT INTO users (nama, email, no_telepon, alamat, role, password_hash) VALUES (?, ?, ?, ?, ?, ?)', [...$fields, $role, $hash]);
        if ($role === 'pemilik_toko') {
            lb_stmt($db, 'INSERT INTO stores (user_id, nama_toko, alamat, no_telepon) VALUES (?, ?, ?, ?)', [
                $db->lastInsertId(), 'Usaha ' . $fields[0], $fields[3], $fields[2],
            ]);
            lb_install_default_schedule($db, (int) $db->lastInsertId());
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function lb_change_record(PDO $db, array $actor, string $type, int $id, string $next): void
{
    $table = ['pengguna' => 'users', 'toko' => 'stores', 'layanan' => 'services', 'kategori' => 'categories', 'ulasan' => 'reviews'][$type] ?? null;
    if (!$table || ($actor['role'] !== 'admin' && !($actor['role'] === 'pemilik_toko' && $type === 'layanan'))
        || ($type === 'pengguna' && $id === (int) $actor['id'])) {
        throw new DomainException('Akun ini tidak berwenang melakukan perubahan tersebut.');
    }
    $condition = 'id = ?';
    $params = [$id];
    if ($actor['role'] === 'pemilik_toko') {
        $condition .= ' AND store_id = ?';
        $params[] = lb_owner_store($db, $actor)['id'];
    }
    $row = lb_row($db, 'SELECT status FROM ' . $table . ' WHERE ' . $condition, $params);
    $allowed = $type === 'toko'
        ? ['menunggu' => ['aktif', 'ditolak'], 'aktif' => ['nonaktif'], 'nonaktif' => ['aktif'], 'ditolak' => ['menunggu']]
        : ['aktif' => ['nonaktif'], 'nonaktif' => ['aktif']];
    if (!$row || !in_array($next, $allowed[$row['status']] ?? [], true)
        || !lb_stmt($db, 'UPDATE ' . $table . ' SET status = ? WHERE ' . $condition . ' AND status = ?', [
            $next, ...$params, $row['status'],
        ])->rowCount()) {
        throw new DomainException('Status tidak dapat diubah. Muat ulang halaman untuk melihat status terbaru.');
    }
}
