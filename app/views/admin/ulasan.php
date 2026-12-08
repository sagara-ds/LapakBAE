<?php
require_once dirname(__DIR__) . '/partials/view-context.php';
$pageTitle = 'Pengelolaan ulasan';
$current = 'ulasan';
$intro = 'Tinjau komentar pelanggan dan atur apakah ulasan ditampilkan atau disembunyikan di halaman jasa.';
$columns = ['Komentar', 'Layanan', 'Pelanggan', 'Rating'];
$records = array_map(static fn(array $review): array => [
    'id' => $review['id'],
    'label' => $review['author'],
    'status' => $review['status'],
    'cells' => [$review['komentar'], $review['nama_jasa'], $review['author'], $review['rating'] . ' / 5'],
], $reviews);
require __DIR__ . '/table.php';
