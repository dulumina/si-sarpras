<?php

/**
 * Contoh konfigurasi. Jangan pernah diletakkan di public_html.
 * Installer akan membuat config.php dengan nilai nyata.
 */
return [
    'app_path' => '/home/sarpras/si-sarpras',
    'rp_id' => 'sarpras.ilmujaringan.com',
    'rp_name' => 'Sarpras Admin Console',
    'origin' => 'https://sarpras.ilmujaringan.com',
    'session_name' => 'SARPRAS_CTRL',
    'cookie_path' => '/admin-console',
    'session_ttl' => 1800,
    'absolute_ttl' => 28800,
    'stepup_ttl' => 180,
    'challenge_ttl' => 180,
    'max_credentials' => 10,
    'allow_http' => false,
    'custom_commands' => [],
    'installed_at' => null,
];
