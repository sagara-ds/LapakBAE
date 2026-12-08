<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function lb_bookable_service(PDO $db, int $serviceId): array
{
    $service = lb_row($db, <<<'SQL'
        SELECT s.id, s.store_id, s.nama_jasa, s.harga, s.durasi_menit, t.nama_toko
        FROM services s
        JOIN stores t ON t.id = s.store_id
        JOIN categories c ON c.id = s.category_id
        JOIN users owner ON owner.id = t.user_id
        WHERE s.id = ? AND s.status = 'aktif' AND t.status = 'aktif' AND c.status = 'aktif' AND owner.status = 'aktif'
        SQL, [$serviceId]);
    if ($service === null) {
        throw new DomainException('Layanan ini tidak tersedia untuk booking.');
    }
    return $service;
}

function lb_booking_minutes(string $time): ?int
{
    if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/D', $time, $matches)) {
        return null;
    }
    return (int) $matches[1] * 60 + (int) $matches[2];
}

function lb_booking_time(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

function lb_booking_slots(PDO $db, array $service, string $date): array
{
    $timezone = new DateTimeZone('Asia/Jakarta');
    $day = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone)
        : false;
    if ($day === false || $day->format('Y-m-d') !== $date) {
        throw new DomainException('Pilih tanggal booking yang valid.');
    }

    $now = new DateTimeImmutable('now', $timezone);
    $today = $now->format('Y-m-d');
    if ($date < $today) {
        return ['date' => $date, 'slots' => [], 'message' => 'Tanggal ini sudah lewat. Pilih tanggal lain.'];
    }

    $storeId = (int) $service['store_id'];
    $closure = lb_row($db, 'SELECT 1 FROM store_closures WHERE store_id = ? AND tanggal = ?', [$storeId, $date]);
    $schedule = lb_row($db, 'SELECT jam_mulai, jam_selesai FROM schedules WHERE store_id = ? AND hari = ? AND status = 1', [$storeId, (int) $day->format('N')]);
    if ($closure !== null || $schedule === null) {
        return ['date' => $date, 'slots' => [], 'message' => 'Toko tutup pada tanggal ini.'];
    }

    $opening = lb_booking_minutes($schedule['jam_mulai']);
    $closing = lb_booking_minutes($schedule['jam_selesai']);
    $duration = (int) $service['durasi_menit'];
    if ($opening === null || $closing === null || $duration <= 0) {
        return ['date' => $date, 'slots' => [], 'message' => 'Jadwal layanan belum tersedia.'];
    }

    $reservations = lb_rows($db, <<<'SQL'
        SELECT jam_mulai, jam_selesai FROM bookings
        WHERE store_id = ? AND tanggal_booking = ?
          AND status IN ('menunggu_konfirmasi', 'dikonfirmasi', 'sedang_dikerjakan')
        SQL, [$storeId, $date]);
    $slots = [];
    $anyAvailable = false;
    $elapsedThrough = $date === $today ? $now->format('H:i') : '';
    for ($start = $opening; $start + $duration <= $closing; $start += 60) {
        $startTime = lb_booking_time($start);
        $endTime = lb_booking_time($start + $duration);
        $available = $startTime > $elapsedThrough;
        foreach ($reservations as $reservation) {
            if ($startTime < $reservation['jam_selesai'] && $endTime > $reservation['jam_mulai']) {
                $available = false;
                break;
            }
        }
        $slots[] = ['time' => $startTime, 'available' => $available];
        $anyAvailable = $anyAvailable || $available;
    }

    return ['date' => $date, 'slots' => $slots, 'message' => $anyAvailable ? null : 'Tidak ada jam tersedia. Pilih tanggal lain.'];
}

function lb_slots(PDO $db, int $serviceId, string $date): array
{
    return lb_booking_slots($db, lb_bookable_service($db, $serviceId), $date);
}

function lb_booking_write(PDO $db, callable $write): mixed
{
    // Take the SQLite write lock before reading slots or booking state.
    $db->exec('BEGIN IMMEDIATE');
    try {
        $result = $write();
        $db->exec('COMMIT');
        return $result;
    } catch (Throwable $error) {
        try {
            $db->exec('ROLLBACK');
        } catch (PDOException) {
            // SQLite can roll back the transaction itself on a database error.
        }
        throw $error;
    }
}

function lb_booking_text(mixed $value, int $max, string $label, bool $required = true): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new DomainException($label . ' tidak valid.');
    }
    $value = trim($value);
    if ($required && $value === '') {
        throw new DomainException($label . ' wajib diisi.');
    }
    if (mb_strlen($value, 'UTF-8') > $max || str_contains($value, "\0")) {
        throw new DomainException($label . ' tidak valid.');
    }
    return $value;
}

function lb_booking_integer(mixed $value, int $max, string $error): int
{
    $number = is_int($value) || is_string($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => $max]])
        : false;
    if ($number === false) {
        throw new DomainException($error);
    }
    return $number;
}

function lb_record_booking_event(PDO $db, int $bookingId, string $status): void
{
    lb_stmt($db, 'INSERT INTO booking_events (booking_id, status) VALUES (?, ?)', [$bookingId, $status]);
}

function lb_create_booking(PDO $db, array $actor, array $input): int
{
    if (($actor['role'] ?? null) !== 'pembeli' || !is_int($actor['id'] ?? null) || $actor['id'] < 1) {
        throw new DomainException('Masuk sebagai pembeli untuk membuat booking.');
    }
    $serviceId = lb_booking_integer($input['service_id'] ?? null, PHP_INT_MAX, 'Pilih layanan yang ingin dipesan.');
    $date = lb_booking_text($input['tanggal_booking'] ?? '', 10, 'Tanggal booking');
    $start = lb_booking_text($input['jam_mulai'] ?? '', 5, 'Jam mulai');
    $name = lb_booking_text($input['nama_pemesan'] ?? '', 150, 'Nama pemesan');
    $phone = lb_booking_text($input['no_telepon'] ?? '', 35, 'Nomor telepon');
    $phone = preg_replace('/[\s().-]+/', '', $phone);
    if (!preg_match('/^\+?[0-9]{8,15}$/D', $phone)) {
        throw new DomainException('Masukkan nomor telepon yang valid.');
    }
    $address = lb_booking_text($input['alamat_layanan'] ?? '', 1000, 'Alamat layanan');
    $notes = lb_booking_text($input['catatan'] ?? '', 2000, 'Catatan', false);
    $requestKey = $input['request_key'] ?? '';
    if (!is_string($requestKey) || ($requestKey !== '' && !preg_match('/^[0-9a-f]{32,64}$/iD', $requestKey))) {
        throw new DomainException('Permintaan booking tidak valid. Muat ulang formulir.');
    }
    $requestKey = $requestKey === '' ? null : strtolower($requestKey);

    return lb_booking_write($db, function () use ($db, $actor, $serviceId, $date, $start, $name, $phone, $address, $notes, $requestKey): int {
        if ($requestKey !== null) {
            $previous = lb_row($db, 'SELECT id FROM bookings WHERE user_id = ? AND request_key = ?', [$actor['id'], $requestKey]);
            if ($previous !== null) {
                return (int) $previous['id'];
            }
        }

        $service = lb_bookable_service($db, $serviceId);
        $quote = lb_booking_slots($db, $service, $date);
        $available = array_column($quote['slots'], 'available', 'time');
        if (!($available[$start] ?? false)) {
            throw new DomainException($quote['message'] ?? 'Jam ini tidak tersedia. Pilih jam lain.');
        }

        $end = lb_booking_time(lb_booking_minutes($start) + (int) $service['durasi_menit']);
        $codeDate = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('dmy');
        $code = 'LB-' . $codeDate . '-' . strtoupper(bin2hex(random_bytes(6)));
        $status = 'menunggu_konfirmasi';
        lb_stmt($db, <<<'SQL'
            INSERT INTO bookings
                (kode_booking, user_id, store_id, service_id, nama_jasa, nama_toko, tanggal_booking, jam_mulai,
                 jam_selesai, nama_pemesan, no_telepon, alamat_layanan, catatan, harga_booking, status, request_key)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            SQL, [
            $code, $actor['id'], $service['store_id'], $serviceId, $service['nama_jasa'], $service['nama_toko'],
            $date, $start, $end, $name, $phone, $address, $notes, $service['harga'], $status, $requestKey,
        ]);
        $bookingId = (int) $db->lastInsertId();
        lb_record_booking_event($db, $bookingId, $status);
        return $bookingId;
    });
}

function lb_booking_for_actor(PDO $db, array $actor, int $id): array
{
    $booking = lb_row($db, <<<'SQL'
        SELECT b.status, b.user_id, t.user_id AS owner_id
        FROM bookings b JOIN stores t ON t.id = b.store_id
        WHERE b.id = ?
        SQL, [$id]);
    $responsibleId = match ($actor['role'] ?? null) {
        'pembeli' => $booking['user_id'] ?? null,
        'pemilik_toko' => $booking['owner_id'] ?? null,
        default => null,
    };
    if ($responsibleId === null || (int) $responsibleId !== ($actor['id'] ?? null)) {
        throw new DomainException('Booking tidak ditemukan.');
    }
    return $booking;
}

function lb_transition_booking(PDO $db, array $actor, int $id, string $next): void
{
    lb_booking_write($db, function () use ($db, $actor, $id, $next): void {
        $booking = lb_booking_for_actor($db, $actor, $id);
        $current = $booking['status'];
        $transitions = $actor['role'] === 'pemilik_toko'
            ? [
                'menunggu_konfirmasi' => ['dikonfirmasi', 'ditolak'],
                'dikonfirmasi' => ['sedang_dikerjakan'],
                'sedang_dikerjakan' => ['selesai'],
            ]
            : [
                'menunggu_konfirmasi' => ['dibatalkan'],
                'dikonfirmasi' => ['dibatalkan'],
            ];
        if (!in_array($next, $transitions[$current] ?? [], true)) {
            throw new DomainException('Tindakan ini tidak tersedia untuk status booking saat ini.');
        }

        lb_stmt($db, 'UPDATE bookings SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?', [$next, $id]);
        lb_record_booking_event($db, $id, $next);
    });
}

function lb_create_review(PDO $db, array $actor, array $input): void
{
    if (($actor['role'] ?? null) !== 'pembeli') {
        throw new DomainException('Hanya pemesan yang dapat memberikan ulasan.');
    }
    $id = lb_booking_integer($input['booking_id'] ?? null, PHP_INT_MAX, 'Booking tidak ditemukan.');
    $rating = lb_booking_integer($input['rating'] ?? null, 5, 'Pilih nilai ulasan dari 1 sampai 5.');
    $comment = lb_booking_text($input['komentar'] ?? '', 2000, 'Ulasan');

    lb_booking_write($db, function () use ($db, $actor, $id, $rating, $comment): void {
        $booking = lb_booking_for_actor($db, $actor, $id);
        if ($booking['status'] !== 'selesai') {
            throw new DomainException('Ulasan dapat dikirim setelah booking selesai.');
        }
        if (lb_row($db, 'SELECT 1 FROM reviews WHERE booking_id = ?', [$id]) !== null) {
            throw new DomainException('Booking ini sudah memiliki ulasan.');
        }

        lb_stmt($db, 'INSERT INTO reviews (booking_id, rating, komentar) VALUES (?, ?, ?)', [$id, $rating, $comment]);
    });
}
