<?php
declare(strict_types=1);

function lb_input(array $source, string $name): string
{
    return is_string($source[$name] ?? null) ? trim($source[$name]) : '';
}

function lb_text(array $data, string $key, string $label, int $max = 150, bool $required = true): string
{
    $value = lb_input($data, $key);
    if (($required && $value === '') || mb_strlen($value) > $max || str_contains($value, "\0")) {
        throw new DomainException($label . ' harus diisi dengan benar (maksimal ' . $max . ' karakter).');
    }
    return $value;
}

function lb_integer(array $data, string $key, int $min = 1, int $max = PHP_INT_MAX): int
{
    $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($value === false) {
        throw new DomainException('Periksa kembali pilihan dan nilai angka.');
    }
    return $value;
}

function lb_return_path(string $target): ?string
{
    if (!preg_match('~^/app/views/(?:home|auth|layanan|toko|pembeli|pemilik_toko|admin)/[a-z_]+\.php(?:\?[^\r\n]*)?$~D', $target)) {
        return null;
    }
    return $target;
}

function lb_redirect(string $target): never
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['location' => $target], JSON_THROW_ON_ERROR);
        exit;
    }
    header('Location: ' . $target, true, 303);
    exit;
}

function lb_flash(string $message, string $type = 'success', array $old = []): void
{
    unset($old['password'], $old['csrf_token']);
    $_SESSION['flash'] = ['message' => $message, 'type' => $type, 'old' => $old];
}

function lb_session_start(): void
{
    session_name('lapakbae_session');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function lb_check_csrf(array $data): void
{
    if (!hash_equals($_SESSION['csrf'], lb_input($data, 'csrf_token'))) {
        throw new DomainException('Sesi formulir berubah. Muat ulang halaman lalu coba lagi.');
    }
}

function lb_login_session(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $id, 'csrf' => bin2hex(random_bytes(32))];
}

function lb_email(string $value): string
{
    if (strlen($value) > 254 || !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        throw new DomainException('Masukkan alamat email yang valid.');
    }
    return strtolower($value);
}

function lb_password(mixed $password): string
{
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new DomainException('Gunakan kata sandi antara 8 dan 72 karakter ASCII, atau maksimal 72 byte.');
    }
    return password_hash($password, PASSWORD_DEFAULT);
}

function lb_phone(array $data, string $name = 'no_telepon'): string
{
    $value = lb_text($data, $name, 'Nomor telepon', 24);
    if (!preg_match('/^\+?[0-9][0-9 ()-]{6,23}$/D', $value) || strlen(preg_replace('/\D/', '', $value)) < 8) {
        throw new DomainException('Masukkan nomor telepon yang bisa dihubungi.');
    }
    return $value;
}

function lb_account_fields(array $input): array
{
    return [
        lb_text($input, 'nama', 'Nama', 100),
        lb_email(lb_input($input, 'email')),
        lb_phone($input),
        lb_text($input, 'alamat', 'Alamat', 255),
    ];
}

function lb_find_actor(PDO $db): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $actor = lb_row($db, "SELECT id, nama, email, role, no_telepon, alamat FROM users WHERE id = ? AND status = 'aktif'", [
        $_SESSION['user_id'],
    ]);
    if (!$actor) {
        unset($_SESSION['user_id']);
    }
    return $actor;
}

function lb_login(PDO $db, array $input): array
{
    $email = lb_email(lb_input($input, 'email'));
    $password = $input['password'] ?? '';
    $fingerprint = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $email);
    $now = time();
    $attempts = lb_row($db, 'SELECT attempts FROM login_attempts WHERE fingerprint = ? AND expires_at > ?', [$fingerprint, $now]);
    if ($attempts && $attempts['attempts'] >= 8) {
        throw new DomainException('Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.');
    }
    $account = lb_row($db, 'SELECT id, role, status, password_hash FROM users WHERE email = ?', [$email]);
    $hash = $account['password_hash'] ?? '$2y$10$QojWUbiY.HYlV/L2r2.ez.k4flhFAAY2IPi2P3zNQF5etIajWYkui';
    $valid = is_string($password) && strlen($password) <= 72 && password_verify($password, $hash);
    if (!$valid || !$account || $account['status'] !== 'aktif') {
        lb_stmt($db, 'DELETE FROM login_attempts WHERE expires_at <= ?', [$now]);
        lb_stmt($db, 'INSERT INTO login_attempts (fingerprint, attempts, expires_at) VALUES (?, 1, ?) ON CONFLICT(fingerprint) DO UPDATE SET attempts = attempts + 1', [
            $fingerprint, $now + 900,
        ]);
        throw new DomainException('Email atau kata sandi tidak cocok.');
    }
    lb_stmt($db, 'DELETE FROM login_attempts WHERE fingerprint = ?', [$fingerprint]);
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        lb_stmt($db, 'UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $account['id']]);
    }
    lb_login_session((int) $account['id']);
    return $account;
}

function lb_register(PDO $db, array $input): array
{
    [$name, $email, $phone, $address] = lb_account_fields($input);
    $role = lb_input($input, 'role');
    if (!in_array($role, ['pembeli', 'pemilik_toko'], true)) {
        throw new DomainException('Pilih jenis akun pembeli atau pemilik usaha.');
    }
    $hash = lb_password($input['password'] ?? null);
    $db->beginTransaction();
    try {
        lb_stmt($db, 'INSERT INTO users (nama, email, no_telepon, alamat, role, password_hash) VALUES (?, ?, ?, ?, ?, ?)', [
            $name, $email, $phone, $address, $role, $hash,
        ]);
        $id = (int) $db->lastInsertId();
        if ($role === 'pemilik_toko') {
            $store = lb_text($input, 'nama_toko', 'Nama usaha', 110, false) ?: 'Usaha ' . $name;
            lb_stmt($db, 'INSERT INTO stores (user_id, nama_toko, alamat, no_telepon) VALUES (?, ?, ?, ?)', [
                $id, $store, $address, $phone,
            ]);
            lb_install_default_schedule($db, (int) $db->lastInsertId());
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        if ($error instanceof PDOException && str_contains($error->getMessage(), 'users.email')) {
            throw new DomainException('Alamat email sudah terdaftar.');
        }
        throw $error;
    }
    lb_login_session($id);
    return ['id' => $id, 'role' => $role];
}

function lb_booking_return(array $input): ?string
{
    $serviceId = filter_var($input['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (lb_input($input, 'redirect') !== 'booking' || !$serviceId) {
        return null;
    }
    $query = ['service_id' => $serviceId];
    foreach (['tanggal_booking' => '/^\d{4}-\d{2}-\d{2}$/D', 'jam_mulai' => '/^\d{2}:\d{2}$/D'] as $key => $pattern) {
        $value = lb_input($input, $key);
        if (preg_match($pattern, $value)) {
            $query[$key] = $value;
        }
    }
    return '/app/views/pembeli/booking.php?' . http_build_query($query);
}
