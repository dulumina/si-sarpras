<?php

declare(strict_types=1);

/**
 * Standalone entry point. TIDAK memuat aplikasi Laravel, route, middleware,
 * controller, Blade, maupun autentikasi aplikasi utama.
 *
 * Satu-satunya informasi di document root adalah lokasi engine. Semua
 * konfigurasi, kredensial, state, dan log berada di luar public_html.
 */
$engine = dirname(__DIR__, 2).'/si-sarpras/admin-control/bootstrap.php';

if (!is_file($engine)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Control Panel engine tidak ditemukan. Periksa path engine pada index.php.';
    exit;
}

require $engine;
