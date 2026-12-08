<?php
if (!isset($db, $viewArea)) {
    http_response_code(404);
    exit;
}
extract(lb_view_data($db, $viewer, $viewArea), EXTR_SKIP);
$csrf_token = $_SESSION['csrf'];
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$old = $flash['old'] ?? [];
$errors = [];
$statuses = [
    'menunggu_konfirmasi' => 'Menunggu konfirmasi',
    'dikonfirmasi' => 'Dikonfirmasi',
    'ditolak' => 'Ditolak',
    'sedang_dikerjakan' => 'Sedang dikerjakan',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];
$statusIcons = [
    'menunggu_konfirmasi' => 'clock', 'dikonfirmasi' => 'check', 'ditolak' => 'close',
    'sedang_dikerjakan' => 'tool', 'selesai' => 'flag', 'dibatalkan' => 'cancel',
];
$recordStatuses = ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'menunggu' => 'Menunggu verifikasi', 'ditolak' => 'Ditolak'];
