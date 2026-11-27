<?php

declare(strict_types=1);

namespace AdminControl;

/** Installer sekali pakai. Dikunci oleh setup.secret yang dibuat via File Manager. */
final class Installer
{
    public static function run(string $root): never
    {
        $store = new Store($root.'/state');
        $secretFile = $root.'/setup.secret';
        $checks = self::checks($root);

        if (Http::isPost()) {
            Security::checkCsrf();
            $secret = trim(Http::string('secret'));
            $expected = is_file($secretFile) ? trim((string) file_get_contents($secretFile)) : '';

            if (strlen($expected) < 32 || !hash_equals($expected, $secret)) {
                Http::json(['error' => 'Setup secret tidak valid.'], 403);
            }
            if (($checks['ready'] ?? false) !== true) {
                Http::json(['error' => 'Prasyarat belum terpenuhi.', 'checks' => $checks], 422);
            }
            if (Http::string('confirm') !== 'INSTALL') {
                Http::json(['error' => 'Konfirmasi INSTALL wajib.'], 422);
            }

            $host = (string) ($_SERVER['HTTP_HOST'] ?? $checks['suggested_host']);
            if (!preg_match('/^[a-z0-9.-]+$/i', $host)) {
                Http::json(['error' => 'Host tidak valid.'], 422);
            }

            $enrollCode = bin2hex(random_bytes(24));
            $recoveryCode = bin2hex(random_bytes(24));
            $config = [
                'app_path' => $checks['app_path'],
                'rp_id' => $host,
                'rp_name' => 'Sarpras Admin Console',
                'origin' => 'https://'.$host,
                'session_name' => 'SARPRAS_CTRL_'.substr(md5($host), 0, 6),
                'cookie_path' => '/admin-console',
                'session_ttl' => 1800,
                'absolute_ttl' => 28800,
                'stepup_ttl' => 180,
                'challenge_ttl' => 180,
                'max_credentials' => 10,
                'allow_http' => false,
                'custom_commands' => [],
                'installed_at' => gmdate('c'),
            ];

            $configPath = $root.'/config.php';
            $handle = fopen($configPath, 'xb');
            if ($handle === false) {
                Http::json(['error' => 'config.php sudah ada atau tidak dapat dibuat.'], 409);
            }
            fwrite($handle, "<?php\n\nreturn ".var_export($config, true).";\n");
            fflush($handle);
            fclose($handle);
            @chmod($configPath, 0600);

            $store->write('enroll.json', [
                'hash' => hash('sha256', $enrollCode),
                'expires_at' => time() + 1800,
                'used' => false,
            ]);
            $store->write('recovery.json', ['hash' => hash('sha256', $recoveryCode)]);
            @unlink($secretFile);

            Http::html(self::successPage($enrollCode, $recoveryCode, $config));
        }

        Http::html(self::page($checks));
    }

    /** @return array<string,mixed> */
    private static function checks(string $root): array
    {
        $appPath = dirname($root);
        $autoload = $appPath.'/vendor/autoload.php';
        $required = ['openssl', 'curl', 'mbstring', 'json', 'sodium', 'pdo'];

        $missing = [];
        foreach ($required as $extension) {
            if (!extension_loaded($extension)) {
                $missing[] = $extension;
            }
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

        $db = null;
        if (is_file($autoload) && is_file($appPath.'/.env')) {
            require_once $autoload;
            try {
                $env = \Dotenv\Dotenv::createArrayBacked($appPath, '.env')->safeLoad();
                $driver = $env['DB_CONNECTION'] ?? 'sqlite';
                if ($driver === 'sqlite') {
                    $db = (new \PDO('sqlite:'.$appPath.'/'.$env['DB_DATABASE']))->query('SELECT 1')->fetchColumn() === '1';
                } else {
                    $pdo = new \PDO(
                        "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_DATABASE']}",
                        (string) $env['DB_USERNAME'],
                        (string) $env['DB_PASSWORD'],
                        [\PDO::ATTR_TIMEOUT => 3]
                    );
                    $db = $pdo->query('SELECT 1')->fetchColumn() === '1';
                }
            } catch (\Throwable) {
                $db = false;
            }
        }

        $checks = [
            'php' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '8.4.0', '>='),
            'extensions' => $missing === [],
            'missing_extensions' => $missing,
            'autoload' => is_file($autoload),
            'composer_json' => is_file($appPath.'/composer.json'),
            'composer_lock' => is_file($appPath.'/composer.lock'),
            'env' => is_file($appPath.'/.env'),
            'webauthn' => is_file($autoload) && is_dir($appPath.'/vendor/web-auth/webauthn-lib'),
            'state_writable' => is_dir($root.'/state') ? is_writable($root.'/state') : is_writable($root),
            'https' => $https,
            'database' => $db,
            'setup_secret' => is_file($root.'/setup.secret'),
            'app_path' => $appPath,
            'suggested_host' => preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?: 'localhost',
        ];

        $checks['ready'] = $checks['php_ok'] && $checks['extensions'] && $checks['autoload']
            && $checks['composer_json'] && $checks['webauthn'] && $checks['state_writable']
            && $checks['https'] && $checks['setup_secret'];

        return $checks;
    }

    private static function page(array $checks): string
    {
        $rows = '';
        foreach ($checks as $key => $value) {
            if (in_array($key, ['app_path', 'suggested_host', 'missing_extensions', 'ready'], true)) {
                continue;
            }
            $ok = is_bool($value) ? $value : null;
            $label = is_bool($value) ? ($ok ? 'OK' : 'GAGAL') : (is_string($value) ? htmlspecialchars($value) : json_encode($value));
            $color = $ok === true ? '#34d399' : ($ok === false ? '#fb7185' : '#94a3b8');
            $rows .= '<li><span>'.htmlspecialchars($key).'</span><b style="color:'.$color.'">'.$label.'</b></li>';
        }

        $csrf = Security::csrf();

        return '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Installer — Artisan Control Panel</title><link rel="stylesheet" href="assets/style.css"></head>'
            .'<body class="auth"><main class="auth-card"><h1>Installer Control Panel</h1>'
            .'<p class="muted">Installer hanya berjalan sekali. Buat file <code>setup.secret</code> di folder engine berisi string acak minimal 32 karakter sebelum melanjutkan.</p>'
            .'<ul class="checks">'.$rows.'</ul>'
            .'<form method="post" id="installForm"><input type="hidden" name="csrf" value="'.htmlspecialchars($csrf).'">'
            .'<label>Setup secret<input name="secret" required minlength="32" autocomplete="off"></label>'
            .'<label class="check"><input type="checkbox" name="confirm" value="INSTALL" required> Saya konfirmasi instalasi</label>'
            .'<button type="submit">Pasang Control Panel</button></form>'
            .'<p class="muted">Instalasi TIDAK menjalankan migrasi apa pun.</p></main>'
            .'<script>document.getElementById("installForm").addEventListener("submit",function(e){e.preventDefault();fetch(location.href,{method:"POST",body:new FormData(e.target),headers:{"X-CSRF-Token":e.target.csrf.value}}).then(r=>r.text()).then(t=>{document.open();document.write(t);document.close();});});</script>'
            .'</body></html>';
    }

    private static function successPage(string $enroll, string $recovery, array $config): string
    {
        return '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Terpasang — Artisan Control Panel</title><link rel="stylesheet" href="assets/style.css"></head>'
            .'<body class="auth"><main class="auth-card"><h1>Instalasi berhasil</h1>'
            .'<p class="muted">Simpan kedua kode ini sekarang. Kode tidak akan ditampilkan lagi.</p>'
            .'<label>Kode enrolment perangkat pertama<input readonly value="'.htmlspecialchars($enroll).'"></label>'
            .'<label>Kode recovery diagnostics<input readonly value="'.htmlspecialchars($recovery).'"></label>'
            .'<p class="muted">RP ID: '.htmlspecialchars((string) $config['rp_id']).' · Origin: '.htmlspecialchars((string) $config['origin']).'</p>'
            .'<a class="button" href="./">Buka Control Panel</a></main></body></html>';
    }
}
