<?php

declare(strict_types=1);

/**
 * Engine standalone. TIDAK memuat bootstrap/app.php Laravel di sini.
 * Laravel hanya disentuh oleh Engine.php saat mode normal diminta.
 */
$root = dirname(__DIR__);
$configFile = $root.'/config.php';

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'AdminControl\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = $root.'/lib/'.str_replace('\\', '/', $relative).'.php';
    if (is_file($file)) {
        require $file;
    }
});

if (!is_file($configFile)) {
    \AdminControl\Security::session([
        'state_path' => $root.'/state',
        'session_name' => 'SARPRAS_INSTALL',
        'cookie_path' => '/admin-console',
        'allow_http' => false,
    ]);
    \AdminControl\Installer::run($root);
}

/** @var array<string,mixed> $config */
$config = require $configFile;
if (!is_array($config)) {
    http_response_code(500);
    exit('Konfigurasi engine tidak valid.');
}

if (is_file($root.'/DISABLED')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Control Panel sedang dinonaktifkan.');
}

$config['state_path'] = $root.'/state';
if (!is_dir($config['state_path'])) {
    mkdir($config['state_path'], 0700, true);
}

$autoload = rtrim((string) $config['app_path'], '/').'/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

\AdminControl\App::run($config, $root);
