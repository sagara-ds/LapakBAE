<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/backend/bookings.php';

const BUYER = ['id' => 1, 'role' => 'pembeli'];
const OTHER_BUYER = ['id' => 2, 'role' => 'pembeli'];
const OWNER = ['id' => 3, 'role' => 'pemilik_toko'];
const OTHER_OWNER = ['id' => 4, 'role' => 'pemilik_toko'];
const ADMIN = ['id' => 5, 'role' => 'admin'];

function booking_test_fixture(): array
{
    putenv('LAPAKBAE_DATABASE=:memory:');
    $db = lb_db();
    $db->exec(<<<'SQL'
        INSERT INTO users (id, nama, email, password_hash, role) VALUES
          (1, 'Pembeli', 'pembeli@example.test', 'unused', 'pembeli'),
          (2, 'Pembeli lain', 'lain@example.test', 'unused', 'pembeli'),
          (3, 'Penyedia', 'pemilik@example.test', 'unused', 'pemilik_toko'),
          (4, 'Penyedia lain', 'toko2@example.test', 'unused', 'pemilik_toko'),
          (5, 'Admin', 'admin@example.test', 'unused', 'admin');
        INSERT INTO stores (id, user_id, nama_toko, status) VALUES
          (1, 3, 'Toko Bae', 'aktif'), (2, 4, 'Toko Lain', 'aktif');
        INSERT INTO services
          (id, store_id, category_id, nama_jasa, deskripsi, harga, satuan_harga, durasi_menit, area_layanan)
        VALUES (1, 1, 1, 'Bersih Rumah', 'Detail', 125000, 'kunjungan', 90, 'Purwokerto'),
               (2, 1, 1, 'Bersih Sofa', 'Detail', 80000, 'kunjungan', 60, 'Purwokerto'),
               (3, 2, 1, 'Cuci Karpet', 'Detail', 90000, 'kunjungan', 60, 'Purwokerto');
        INSERT INTO schedules (store_id, hari, status, jam_mulai, jam_selesai) VALUES
          (1, 1, 1, '08:30', '12:00'), (1, 2, 0, '08:30', '12:00'), (2, 1, 1, '08:30', '12:00');
        SQL);

    $monday = new DateTimeImmutable('next monday', new DateTimeZone('Asia/Jakarta'));
    return [$db, $monday];
}

function check_booking_test(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expect_booking_error(callable $action, string $message): void
{
    try {
        $action();
    } catch (DomainException $error) {
        return;
    }
    throw new RuntimeException($message);
}

function test_slots(): void
{
    [$db, $monday] = booking_test_fixture();
    $date = $monday->format('Y-m-d');
    $quote = lb_slots($db, 1, $date);
    check_booking_test($quote === [
        'date' => $date,
        'slots' => [
            ['time' => '08:30', 'available' => true],
            ['time' => '09:30', 'available' => true],
            ['time' => '10:30', 'available' => true],
        ],
        'message' => null,
    ], 'Slots must start at opening time and leave room for the entire service.');

    $closedDay = lb_slots($db, 1, $monday->modify('+1 day')->format('Y-m-d'));
    check_booking_test($closedDay['slots'] === [] && $closedDay['message'] !== null, 'Weekly closing days have no slots.');
    $missingSchedule = lb_slots($db, 1, $monday->modify('+2 days')->format('Y-m-d'));
    check_booking_test($missingSchedule['slots'] === [], 'Days without a schedule have no slots.');

    lb_stmt($db, "INSERT INTO store_closures VALUES (1, ?, 'Libur')", [$date]);
    $closedDate = lb_slots($db, 1, $date);
    check_booking_test($closedDate['slots'] === [] && $closedDate['message'] !== null, 'A date-specific closure overrides regular hours.');
    check_booking_test(lb_slots($db, 3, $date)['slots'][0]['available'], 'A closure must only affect the relevant store.');

    $yesterday = new DateTimeImmutable('yesterday', new DateTimeZone('Asia/Jakarta'));
    check_booking_test(lb_slots($db, 3, $yesterday->format('Y-m-d'))['slots'] === [], 'Past dates must offer no slots in WIB.');
    $today = $yesterday->modify('+1 day');
    lb_stmt($db, "INSERT OR REPLACE INTO schedules VALUES (2, ?, 1, '00:00', '23:59')", [(int) $today->format('N')]);
    $midnightSlot = lb_slots($db, 3, $today->format('Y-m-d'))['slots'][0] ?? null;
    check_booking_test($midnightSlot === ['time' => '00:00', 'available' => false], 'An elapsed start time today is disabled in WIB.');
    expect_booking_error(fn() => lb_slots($db, 1, '2026-02-30'), 'An impossible calendar date must be rejected.');
    $db->exec("UPDATE categories SET status = 'nonaktif' WHERE id = 1");
    expect_booking_error(fn() => lb_slots($db, 3, $date), 'Services in an inactive category must not expose bookable slots.');
    $db->exec("UPDATE categories SET status = 'aktif' WHERE id = 1");
    $db->exec("UPDATE users SET status = 'nonaktif' WHERE id = 4");
    expect_booking_error(fn() => lb_slots($db, 3, $date), 'An inactive provider must not expose bookable slots.');
    $db->exec("UPDATE users SET status = 'aktif' WHERE id = 4");
    $db->exec("UPDATE stores SET status = 'menunggu' WHERE id = 2");
    expect_booking_error(fn() => lb_slots($db, 3, $date), 'An unverified store must not expose bookable slots.');
}

function booking_test_input(string $date, array $changes = []): array
{
    return $changes + [
        'service_id' => '1',
        'tanggal_booking' => $date,
        'jam_mulai' => '08:30',
        'nama_pemesan' => 'Nadia Putri',
        'no_telepon' => '081234567890',
        'alamat_layanan' => 'Jl. Kenanga No. 12, Purwokerto Utara',
        'catatan' => 'Hubungi sebelum tiba.',
    ];
}

function test_booking_creation(): void
{
    [$db, $monday] = booking_test_fixture();
    $date = $monday->format('Y-m-d');
    $input = booking_test_input($date, [
        'request_key' => str_repeat('a', 32),
        'store_id' => 2,
        'user_id' => 2,
        'harga_booking' => 1,
        'jam_selesai' => '08:31',
        'nama_jasa' => 'Teks dari browser',
    ]);

    $id = lb_create_booking($db, BUYER, $input);
    check_booking_test(lb_create_booking($db, BUYER, $input) === $id, 'Submitting the same request key returns the original booking.');
    check_booking_test((int) $db->query('SELECT COUNT(*) FROM bookings')->fetchColumn() === 1, 'A retry must not create another booking.');
    $row = lb_row($db, 'SELECT * FROM bookings WHERE id = ?', [$id]);
    check_booking_test($row !== null && $row['user_id'] === 1 && $row['store_id'] === 1, 'Booking uses the authenticated buyer and the actual store.');
    check_booking_test($row['harga_booking'] === 125000 && $row['jam_selesai'] === '10:00', 'Price and end time come from the service.');
    check_booking_test($row['nama_jasa'] === 'Bersih Rumah' && $row['nama_toko'] === 'Toko Bae', 'Reservation snapshots service and store names.');
    $event = lb_row($db, 'SELECT status FROM booking_events WHERE booking_id = ?', [$id]);
    check_booking_test($row['status'] === 'menunggu_konfirmasi' && $event['status'] === $row['status'], 'A new booking has an initial pending event.');

    $slots = lb_slots($db, 2, $date)['slots'];
    check_booking_test(array_column($slots, 'available', 'time') === [
        '08:30' => false,
        '09:30' => false,
        '10:30' => true,
    ], 'Pending reservations block overlaps for other services in the same store.');
    expect_booking_error(fn() => lb_create_booking($db, OTHER_BUYER, booking_test_input($date, ['service_id' => '2', 'jam_mulai' => '09:30'])), 'A stale slot selection may not create an overlapping booking.');
    expect_booking_error(fn() => lb_create_booking($db, OTHER_BUYER, booking_test_input($date, ['jam_mulai' => '10:00'])), 'A start outside the schedule cadence may not be booked.');
    expect_booking_error(fn() => lb_create_booking($db, OWNER, booking_test_input($date, ['service_id' => '3'])), 'Only buyers may make bookings.');
    expect_booking_error(fn() => lb_create_booking($db, BUYER, booking_test_input($date, ['service_id' => '3', 'alamat_layanan' => ' '])), 'A booking must have a service address.');
    expect_booking_error(fn() => lb_create_booking($db, BUYER, booking_test_input($date, ['service_id' => '3', 'no_telepon' => 'abc'])), 'A booking must have a valid contact number.');
    expect_booking_error(fn() => lb_create_booking($db, BUYER, booking_test_input($date, ['service_id' => '3', 'request_key' => 'x'])), 'A submitted request key must be well formed.');
    $otherStore = lb_create_booking($db, OTHER_BUYER, booking_test_input($date, ['service_id' => '3', 'request_key' => $input['request_key']]));
    check_booking_test($otherStore !== $id, 'Two buyers can use the same request key in separate bookings at different stores.');
    check_booking_test(lb_slots($db, 3, $date)['slots'][1] === ['time' => '09:30', 'available' => true], 'A slot may start exactly when a previous booking ends.');
}

function test_booking_transitions(): void
{
    [$db, $monday] = booking_test_fixture();
    $date = $monday->format('Y-m-d');
    $input = booking_test_input($date);
    $id = lb_create_booking($db, BUYER, $input);

    expect_booking_error(fn() => lb_transition_booking($db, OWNER, $id, 'selesai'), 'A provider cannot skip required states.');
    expect_booking_error(fn() => lb_transition_booking($db, BUYER, $id, 'dikonfirmasi'), 'A buyer cannot confirm a booking.');
    expect_booking_error(fn() => lb_transition_booking($db, OTHER_OWNER, $id, 'dikonfirmasi'), 'A provider cannot confirm another store’s bookings.');
    expect_booking_error(fn() => lb_transition_booking($db, ADMIN, $id, 'dikonfirmasi'), 'Admins cannot advance the booking workflow.');
    expect_booking_error(fn() => lb_transition_booking($db, OTHER_BUYER, $id, 'dibatalkan'), 'A buyer cannot cancel someone else’s booking.');
    lb_transition_booking($db, OWNER, $id, 'dikonfirmasi');
    expect_booking_error(fn() => lb_transition_booking($db, OWNER, $id, 'dibatalkan'), 'Cancellation is only available to the buyer.');
    check_booking_test(lb_slots($db, 1, $date)['slots'][0]['available'] === false, 'Confirmed bookings continue to reserve their slot.');
    lb_transition_booking($db, OWNER, $id, 'sedang_dikerjakan');
    expect_booking_error(fn() => lb_transition_booking($db, BUYER, $id, 'dibatalkan'), 'A buyer cannot cancel after work starts.');
    check_booking_test(lb_slots($db, 1, $date)['slots'][0]['available'] === false, 'An in-progress booking continues to reserve its slot.');
    lb_transition_booking($db, OWNER, $id, 'selesai');
    $events = lb_rows($db, 'SELECT status FROM booking_events WHERE booking_id = ? ORDER BY id', [$id]);
    check_booking_test(array_column($events, 'status') === [
        'menunggu_konfirmasi', 'dikonfirmasi', 'sedang_dikerjakan', 'selesai',
    ], 'Only successful transitions appear in the booking timeline.');
    expect_booking_error(fn() => lb_transition_booking($db, OWNER, $id, 'dikonfirmasi'), 'A completed booking cannot be reopened.');

    $pendingCancellation = lb_create_booking($db, BUYER, $input);
    lb_transition_booking($db, BUYER, $pendingCancellation, 'dibatalkan');
    check_booking_test(lb_slots($db, 1, $date)['slots'][0]['available'], 'Canceling a pending booking releases its slot.');
    $confirmedCancellation = lb_create_booking($db, BUYER, $input);
    lb_transition_booking($db, OWNER, $confirmedCancellation, 'dikonfirmasi');
    lb_transition_booking($db, BUYER, $confirmedCancellation, 'dibatalkan');
    check_booking_test(lb_slots($db, 1, $date)['slots'][0]['available'], 'Canceling a confirmed booking releases its slot.');
    $rejected = lb_create_booking($db, BUYER, $input);
    lb_transition_booking($db, OWNER, $rejected, 'ditolak');
    check_booking_test(lb_slots($db, 1, $date)['slots'][0]['available'], 'Rejecting a pending booking releases its slot.');
}

function test_booking_review(): void
{
    [$db, $monday] = booking_test_fixture();
    $id = lb_create_booking($db, BUYER, booking_test_input($monday->format('Y-m-d')));
    $review = ['booking_id' => $id, 'rating' => '5', 'komentar' => 'Pengerjaan selesai dengan rapi.'];
    expect_booking_error(fn() => lb_create_review($db, BUYER, $review), 'An incomplete booking cannot be reviewed.');

    foreach (['dikonfirmasi', 'sedang_dikerjakan', 'selesai'] as $status) {
        lb_transition_booking($db, OWNER, $id, $status);
    }
    expect_booking_error(fn() => lb_create_review($db, OTHER_BUYER, $review), 'Another buyer cannot review this booking.');
    expect_booking_error(fn() => lb_create_review($db, OWNER, $review), 'A provider cannot review their own work.');
    foreach (['0', '6', '3.5', true] as $invalidRating) {
        expect_booking_error(fn() => lb_create_review($db, BUYER, ['rating' => $invalidRating] + $review), 'Ratings must be whole numbers between one and five.');
    }
    expect_booking_error(fn() => lb_create_review($db, BUYER, ['komentar' => ' '] + $review), 'Review text is required.');
    lb_create_review($db, BUYER, $review);
    $saved = lb_row($db, 'SELECT rating, komentar, status FROM reviews WHERE booking_id = ?', [$id]);
    check_booking_test($saved === ['rating' => 5, 'komentar' => $review['komentar'], 'status' => 'aktif'], 'A completed booking can publish a review with the chosen rating.');
    expect_booking_error(fn() => lb_create_review($db, BUYER, $review), 'A booking accepts only one review.');
    lb_stmt($db, "UPDATE reviews SET status = 'nonaktif' WHERE booking_id = ?", [$id]);
    expect_booking_error(fn() => lb_create_review($db, BUYER, $review), 'Hiding a review does not make the booking eligible for a second one.');
}

function test_booking_event_atomicity(): void
{
    [$db, $monday] = booking_test_fixture();
    $id = lb_create_booking($db, BUYER, booking_test_input($monday->format('Y-m-d')));
    $db->exec(<<<'SQL'
        CREATE TEMP TRIGGER fail_confirmed_event BEFORE INSERT ON booking_events
        WHEN NEW.status = 'dikonfirmasi'
        BEGIN SELECT RAISE(ABORT, 'simulated event write failure'); END;
        SQL);
    try {
        lb_transition_booking($db, OWNER, $id, 'dikonfirmasi');
        throw new RuntimeException('The simulated event failure should be propagated.');
    } catch (PDOException $error) {
        check_booking_test(str_contains($error->getMessage(), 'simulated event write failure'), 'The event write must be the failing step.');
    }

    $db->exec('DROP TRIGGER fail_confirmed_event');
    lb_transition_booking($db, OWNER, $id, 'dikonfirmasi');
    $events = lb_rows($db, 'SELECT status FROM booking_events WHERE booking_id = ? ORDER BY id', [$id]);
    check_booking_test(array_column($events, 'status') === ['menunggu_konfirmasi', 'dikonfirmasi'], 'A failed event write rolls back the status so confirmation can be retried.');
}

$tests = [
    'slots' => 'test_slots',
    'bookings' => 'test_booking_creation',
    'transitions' => 'test_booking_transitions',
    'reviews' => 'test_booking_review',
    'atomicity' => 'test_booking_event_atomicity',
];
$selection = $argv[1] ?? null;
if ($selection !== null && !isset($tests[$selection])) {
    throw new InvalidArgumentException('Unknown booking test: ' . $selection);
}
foreach ($tests as $name => $test) {
    if ($selection !== null && $name !== $selection) {
        continue;
    }
    $test();
    echo "PASS $name\n";
}
