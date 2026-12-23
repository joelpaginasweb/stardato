<?php

declare(strict_types=1);

// Tests-only router for PHP's built-in server: serve existing static
// files directly and hand clean URLs to the front controller.

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDir = dirname(__DIR__, 2) . '/public';

if ($path !== '/' && is_file($publicDir . $path)) {
    return false;
}

require $publicDir . '/index.php';
