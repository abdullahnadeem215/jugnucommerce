<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $staticPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $requested), DIRECTORY_SEPARATOR));
    if ($staticPath !== false && str_starts_with($staticPath, realpath(__DIR__) . DIRECTORY_SEPARATOR) && is_file($staticPath)) {
        return false;
    }
}

require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'bootstrap.php';
