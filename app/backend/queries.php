<?php
declare(strict_types=1);

function lb_view_data(PDO $db, ?array $viewer, string $area): array
{
    $isAdmin = $area === 'admin';
    $isOwner = $area === 'pemilik_toko';
    $viewerId = $viewer['id'] ?? null;
    $categoryFilter = $isAdmin ? '' : " WHERE status = 'aktif'";
    $categories = lb_rows($db, 'SELECT * FROM categories' . $categoryFilter . ' ORDER BY id');

    $storeFilter = $isAdmin ? '' : ($isOwner ? ' WHERE s.user_id = ?' : " WHERE s.status = 'aktif' AND u.status = 'aktif'");
    $stores = lb_rows($db, 'SELECT s.*, u.nama AS pemilik, c.nama AS kategori FROM stores s
        JOIN users u ON u.id = s.user_id LEFT JOIN categories c ON c.id = s.category_id'
        . $storeFilter . ' ORDER BY s.id', $isOwner ? [$viewerId] : []);
    $ownerStore = $isOwner ? ($stores[0] ?? null) : null;
    foreach ($stores as &$store) {
        $store['inisial'] = lb_initials($store['nama_toko']);
        $store['kategori'] ??= 'Jasa lokal';
    }
    unset($store);

    $active = "s.status = 'aktif' AND t.status = 'aktif' AND c.status = 'aktif' AND owner.status = 'aktif'";
    $serviceFilter = $isAdmin ? '' : ($isOwner ? ' WHERE t.user_id = ?' : ' WHERE ' . $active);
    $services = lb_rows($db, "SELECT s.*, t.nama_toko AS toko, t.status AS store_status, c.slug AS category_slug,
        COUNT(r.id) AS ulasan, ROUND(AVG(r.rating), 1) AS rating FROM services s
        JOIN stores t ON t.id = s.store_id JOIN users owner ON owner.id = t.user_id JOIN categories c ON c.id = s.category_id
        LEFT JOIN bookings b ON b.service_id = s.id
        LEFT JOIN reviews r ON r.booking_id = b.id AND r.status = 'aktif'"
        . $serviceFilter . ' GROUP BY s.id ORDER BY s.id', $isOwner ? [$viewerId] : []);
    foreach ($services as &$service) {
        $service['inisial'] = lb_initials($service['toko']);
        $service['rating'] = $service['rating'] === null ? null : number_format((float) $service['rating'], 1, ',', '');
    }
    unset($service);

    $bookings = [];
    if ($viewer && in_array($area, ['admin', 'pembeli', 'pemilik_toko'], true)) {
        $where = $isAdmin ? '' : ($isOwner ? ' WHERE t.user_id = ?' : ' WHERE b.user_id = ?');
        $bookings = lb_rows($db, 'SELECT b.*, b.nama_toko AS toko, r.id AS review_id FROM bookings b
            JOIN stores t ON t.id = b.store_id LEFT JOIN reviews r ON r.booking_id = b.id'
            . $where . ' ORDER BY b.id DESC', $isAdmin ? [] : [$viewerId]);
        foreach ($bookings as &$booking) {
            $booking['tanggal_label'] = lb_date_label($booking['tanggal_booking']);
        }
        unset($booking);
    }

    $reviewSql = 'SELECT r.*, u.nama AS author, b.nama_jasa, b.store_id, b.service_id, b.kode_booking
        FROM reviews r JOIN bookings b ON b.id = r.booking_id JOIN users u ON u.id = b.user_id
        JOIN services s ON s.id = b.service_id JOIN stores t ON t.id = s.store_id
        JOIN users owner ON owner.id = t.user_id JOIN categories c ON c.id = s.category_id';
    $publicReviews = lb_rows($db, $reviewSql . " WHERE r.status = 'aktif' AND " . $active . ' ORDER BY r.id DESC');
    $reviews = $isAdmin || $isOwner
        ? lb_rows($db, $reviewSql . ($isOwner ? ' WHERE t.user_id = ?' : '') . ' ORDER BY r.id DESC', $isOwner ? [$viewerId] : [])
        : [];

    return [
        'categories' => $categories,
        'stores' => $stores,
        'services' => $services,
        'ownerStore' => $ownerStore,
        'allBookings' => $bookings,
        'bookings' => $isOwner || $isAdmin ? [] : $bookings,
        'ownerBookings' => $isOwner ? $bookings : [],
        'users' => $isAdmin ? lb_rows($db, 'SELECT id, nama, email, role, no_telepon, alamat, status FROM users ORDER BY id') : [],
        'reviews' => $reviews,
        'publicReviews' => $publicReviews,
        'weeklySchedule' => $ownerStore ? array_column(lb_rows($db, 'SELECT * FROM schedules WHERE store_id = ?', [$ownerStore['id']]), null, 'hari') : [],
        'storeClosures' => $ownerStore ? lb_rows($db, 'SELECT tanggal, keterangan FROM store_closures WHERE store_id = ? ORDER BY tanggal', [$ownerStore['id']]) : [],
    ];
}
