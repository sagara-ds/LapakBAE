<?php
declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (is_string($path) && preg_match('~^/assets/[a-zA-Z0-9_./-]+\.(?:css|js|svg|jpe?g|png|webp|woff2?|txt)$~D', $path)) {
    $file = realpath(__DIR__ . $path);
    $assets = realpath(__DIR__ . '/assets');
    if ($file && $assets && str_starts_with($file, $assets . DIRECTORY_SEPARATOR) && is_file($file)) {
        return false;
    }
}
require __DIR__ . '/index.php';
