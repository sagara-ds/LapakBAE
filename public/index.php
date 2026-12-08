<?php
declare(strict_types=1);

require __DIR__ . '/../app/backend/database.php';
require __DIR__ . '/../app/backend/http.php';
require __DIR__ . '/../app/backend/queries.php';
require __DIR__ . '/../app/backend/manage.php';
require __DIR__ . '/../app/backend/bookings.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$incoming = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($incoming) ? $incoming : '/';

if (preg_match('~^/media/([a-f0-9]{32}\.(jpg|png|webp))$~D', $path, $media)) {
    $file = dirname(__DIR__) . '/storage/uploads/' . $media[1];
    if (!is_file($file) || !in_array($method, ['GET', 'HEAD'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$media[2]]);
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . filesize($file));
    if ($method === 'GET') {
        readfile($file);
    }
    exit;
}

header('Cache-Control: no-store');
$db = lb_db();
if ($path === '/api/slots') {
    header('Content-Type: application/json; charset=utf-8');
    if ($method !== 'GET') {
        header('Allow: GET', true, 405);
        echo json_encode(['message' => 'Gunakan permintaan GET.']);
        exit;
    }
    try {
        echo json_encode(lb_slots($db, lb_integer($_GET, 'service_id'), lb_input($_GET, 'date')), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (DomainException $error) {
        http_response_code(422);
        echo json_encode(['slots' => [], 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

lb_session_start();
$viewer = lb_find_actor($db);
$role = $viewer['role'] ?? 'guest';
$base = '/app/views';
$asset = '/assets';
$viewRoot = dirname(__DIR__) . '/app/views';
$home = $base . '/home/index.php';
if ($path === '/' || $path === '/index.php') {
    $path = $home;
}

$routes = [
    'home' => ['index', 'tentang'],
    'auth' => ['login', 'register', 'logout'],
    'layanan' => ['index', 'detail'],
    'toko' => ['index', 'detail'],
    'pembeli' => ['dashboard', 'booking', 'detail_booking', 'riwayat', 'profil'],
    'pemilik_toko' => ['dashboard', 'booking', 'detail_booking', 'riwayat', 'layanan', 'tambah_layanan', 'edit_layanan', 'jadwal', 'profil_toko', 'ulasan'],
    'admin' => ['dashboard', 'booking', 'detail_booking', 'pengguna', 'toko', 'layanan', 'kategori', 'edit', 'ulasan', 'laporan'],
];
$protected = ['pembeli', 'pemilik_toko', 'admin'];
$action = in_array($path, ['/actions/booking-status', '/actions/record-status'], true);
$matched = preg_match('~^/app/views/([a-z_]+)/([a-z_]+)\.php$~D', $path, $m) && in_array($m[2], $routes[$m[1]] ?? [], true);
$viewArea = $matched ? $m[1] : 'home';
$viewFile = $matched ? $m[2] : 'index';
$query = lb_return_path($path . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')) ?? $home;
$errorStatus = 0;
$errorText = '';

if (!$matched && !$action) {
    $errorStatus = 404;
    $errorText = 'Halaman yang kamu cari tidak ditemukan.';
} elseif (!in_array($method, ['GET', 'HEAD', 'POST'], true) || (($action || $viewFile === 'logout') && $method !== 'POST')) {
    $errorStatus = 405;
    $errorText = 'Halaman ini tidak menerima cara akses tersebut.';
} elseif (($action || in_array($viewArea, $protected, true)) && !$viewer) {
    lb_redirect($base . '/auth/login.php?' . http_build_query(['next' => $query]));
} elseif (in_array($viewArea, $protected, true) && $role !== $viewArea) {
    $errorStatus = 403;
    $errorText = 'Halaman ini tersedia untuk jenis akun yang berbeda.';
}

if (!$errorStatus && $method !== 'POST' && $viewFile === 'detail_booking') {
    $bookingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $condition = ['pembeli' => ' AND b.user_id = ?', 'pemilik_toko' => ' AND s.user_id = ?', 'admin' => ''][$role];
    $params = $role === 'admin' ? [$bookingId] : [$bookingId, $viewer['id']];
    if (!$bookingId || !lb_row($db, 'SELECT b.id FROM bookings b JOIN stores s ON s.id = b.store_id WHERE b.id = ?' . $condition, $params)) {
        $errorStatus = 404;
        $errorText = 'Pesanan tidak ditemukan dalam riwayat akunmu.';
    }
}

if (!$errorStatus && $method === 'POST') {
    $target = $action ? (lb_return_path(lb_input($_POST, 'return_to')) ?? $home) : $query;
    try {
        lb_check_csrf($_POST);
        if ($action) {
            if ($path === '/actions/booking-status') {
                lb_transition_booking($db, $viewer, lb_integer($_POST, 'id'), lb_input($_POST, 'status'));
                lb_flash('Status pesanan sudah diperbarui.');
            } else {
                lb_change_record($db, $viewer, lb_input($_POST, 'type'), lb_integer($_POST, 'id'), lb_input($_POST, 'status'));
                lb_flash('Status data sudah diperbarui.');
            }
            lb_redirect($target);
        }
        if ($viewArea === 'auth') {
            if ($viewFile === 'logout') {
                $_SESSION = [];
                session_regenerate_id(true);
                lb_redirect($home);
            }
            $input = array_replace($_GET, $_POST);
            $account = $viewFile === 'login' ? lb_login($db, $input) : lb_register($db, $input);
            $room = $account['role'];
            $next = lb_return_path(lb_input($input, 'next'));
            $resume = $room === 'pembeli' ? lb_booking_return($input) : null;
            if ($resume) {
                lb_redirect($resume);
            }
            if ($next && str_starts_with($next, $base . '/' . $room . '/')) {
                lb_redirect($next);
            }
            lb_redirect($base . '/' . $room . '/dashboard.php');
        }
        switch ($viewArea . '/' . $viewFile) {
            case 'pembeli/booking':
                $id = lb_create_booking($db, $viewer, $_POST);
                lb_flash('Pesanan dikirim. Tunggu konfirmasi dari penyedia.');
                lb_redirect($base . '/pembeli/detail_booking.php?id=' . $id);
            case 'pembeli/detail_booking':
                lb_create_review($db, $viewer, $_POST);
                lb_flash('Ulasanmu sudah dikirim.');
                lb_redirect($base . '/pembeli/detail_booking.php?id=' . lb_integer($_POST, 'booking_id'));
            case 'pembeli/profil':
                lb_save_profile($db, $viewer, $_POST);
                break;
            case 'pemilik_toko/profil_toko':
                lb_save_store($db, $viewer, 0, $_POST);
                break;
            case 'pemilik_toko/jadwal':
                if (isset($_POST['tanggal'])) {
                    lb_save_closure($db, $viewer, $_POST, lb_input($_POST, 'operation') === 'remove_closure');
                } else {
                    lb_save_schedule($db, $viewer, $_POST);
                }
                break;
            case 'pemilik_toko/tambah_layanan':
            case 'pemilik_toko/edit_layanan':
                lb_save_service($db, $viewer, $viewFile === 'edit_layanan' ? lb_integer($_GET, 'id') : null, $_POST);
                $target = $base . '/pemilik_toko/layanan.php';
                break;
            case 'admin/edit':
                $type = lb_input($_GET, 'type');
                lb_admin_save($db, $viewer, $type, isset($_GET['id']) ? lb_integer($_GET, 'id') : null, $_POST);
                $target = $base . '/admin/' . $type . '.php';
                break;
            default:
                throw new DomainException('Halaman ini tidak menerima pengiriman formulir.');
        }
        lb_flash('Perubahan sudah disimpan.');
    } catch (DomainException $error) {
        lb_flash($error->getMessage(), 'danger', $_POST);
    } catch (PDOException $error) {
        $message = str_contains($error->getMessage(), 'UNIQUE constraint failed')
            ? 'Email, slug, atau data tersebut sudah digunakan.'
            : 'Data belum tersimpan. Coba lagi dalam beberapa saat.';
        lb_flash($message, 'danger', $_POST);
        if ($error->getCode() !== '23000') {
            error_log('LapakBae database: ' . $error->getMessage());
        }
    } catch (RuntimeException $error) {
        error_log('LapakBae: ' . $error->getMessage());
        lb_flash('Data belum tersimpan. Coba lagi dalam beberapa saat.', 'danger', $_POST);
    }
    lb_redirect($target);
}

if ($errorStatus) {
    http_response_code($errorStatus);
    $viewArea = 'home';
    $pageTitle = $errorStatus === 404 ? 'Halaman tidak ditemukan' : 'Halaman tidak tersedia';
    require $viewRoot . '/layouts/header.php';
    echo '<main id="main" class="container page-head"><h1>' . htmlspecialchars($pageTitle) . '</h1><p>'
        . htmlspecialchars($errorText) . '</p><a class="text-link" href="' . $home . '">Kembali ke beranda</a></main>';
    require $viewRoot . '/layouts/footer.php';
    exit;
}
require $viewRoot . '/' . $viewArea . '/' . $viewFile . '.php';
