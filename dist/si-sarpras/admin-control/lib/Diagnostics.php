<?php

declare(strict_types=1);

namespace AdminControl;

/** Pemeriksaan mandiri: tidak bergantung pada bootstrap Laravel. */
final class Diagnostics
{
    /** @return array<string,mixed> */
    public static function run(array $config): array
    {
        $appPath = rtrim((string) $config['app_path'], '/');
        $env = self::env($appPath);

        return [
            'php' => [
                'version' => PHP_VERSION,
                'sapi' => PHP_SAPI,
                'extensions' => self::extensions(),
            ],
            'files' => [
                'autoload' => is_file($appPath.'/vendor/autoload.php'),
                'composer_json' => is_file($appPath.'/composer.json'),
                'composer_lock' => is_file($appPath.'/composer.lock'),
                'bootstrap_app' => is_file($appPath.'/bootstrap/app.php'),
                'env' => is_file($appPath.'/.env'),
                'env_size' => is_file($appPath.'/.env') ? (int) filesize($appPath.'/.env') : 0,
            ],
            'framework' => self::frameworkVersion($appPath),
            'permissions' => self::permissions($appPath),
            'maintenance' => self::maintenance($appPath),
            'database' => self::database($appPath, $env),
            'logs' => self::logs($appPath),
            'checked_at' => gmdate('c'),
        ];
    }

    /** @return array<string,mixed> */
    private static function env(string $appPath): array
    {
        if (!is_file($appPath.'/.env') || !class_exists(\Dotenv\Dotenv::class)) {
            return [];
        }

        try {
            /** @var array<string,string> $values */
            $values = \Dotenv\Dotenv::createArrayBacked($appPath, '.env')->safeLoad();
            return $values;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string,bool> */
    private static function extensions(): array
    {
        $result = [];
        foreach (['openssl', 'curl', 'mbstring', 'json', 'sodium', 'pdo', 'pdo_mysql', 'pdo_sqlite'] as $extension) {
            $result[$extension] = extension_loaded($extension);
        }
        return $result;
    }

    /** @return array<string,mixed> */
    private static function frameworkVersion(string $appPath): array
    {
        $lock = $appPath.'/composer.lock';
        if (!is_file($lock)) {
            return ['version' => null, 'source' => 'composer.lock tidak ada'];
        }

        try {
            $data = json_decode((string) file_get_contents($lock), true);
            foreach ($data['packages'] ?? [] as $package) {
                if (($package['name'] ?? '') === 'laravel/framework') {
                    return ['version' => $package['version'] ?? null, 'source' => 'composer.lock'];
                }
            }
        } catch (\Throwable) {
            // dibelow
        }

        return ['version' => null, 'source' => 'versi tidak dapat dibaca'];
    }

    /** @return array<string,bool> */
    private static function permissions(string $appPath): array
    {
        $paths = [
            'bootstrap/cache' => $appPath.'/bootstrap/cache',
            'storage' => $appPath.'/storage',
            'storage/logs' => $appPath.'/storage/logs',
            'storage/framework/cache' => $appPath.'/storage/framework/cache',
            'storage/framework/sessions' => $appPath.'/storage/framework/sessions',
            'storage/framework/views' => $appPath.'/storage/framework/views',
        ];

        $result = [];
        foreach ($paths as $label => $path) {
            $result[$label] = is_dir($path) && is_writable($path);
        }
        return $result;
    }

    /** @return array<string,mixed> */
    private static function maintenance(string $appPath): array
    {
        $file = $appPath.'/storage/framework/maintenance.php';
        return [
            'active' => is_file($file),
            'driver' => is_file($file) ? 'file' : 'none',
            'note' => 'Console commands tetap dapat dijalankan saat maintenance mode aktif.',
        ];
    }

    /** @param array<string,string> $env */
    private static function database(string $appPath, array $env): array
    {
        $driver = $env['DB_CONNECTION'] ?? 'sqlite';
        $result = [
            'connection' => $driver,
            'database' => $env['DB_DATABASE'] ?? null,
            'environment' => $env['APP_ENV'] ?? null,
            'connected' => false,
            'error' => null,
            'migrations_table' => false,
            'migration_rows' => [],
        ];

        try {
            if ($driver === 'sqlite') {
                $db = (string) ($env['DB_DATABASE'] ?? $appPath.'/database/database.sqlite');
                if (!str_starts_with($db, '/')) {
                    $db = $appPath.'/'.$db;
                }
                $pdo = new \PDO('sqlite:'.$db, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                $host = (string) ($env['DB_HOST'] ?? '127.0.0.1');
                $port = (string) ($env['DB_PORT'] ?? '3306');
                $name = (string) ($env['DB_DATABASE'] ?? '');
                $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
                $pdo = new \PDO($dsn, (string) ($env['DB_USERNAME'] ?? ''), (string) ($env['DB_PASSWORD'] ?? ''), [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_TIMEOUT => 3,
                ]);
            } else {
                $result['error'] = 'Driver database tidak didukung diagnostics.';
                return $result;
            }

            $result['connected'] = true;
            if ($driver === 'sqlite') {
                $statement = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='migrations'");
            } else {
                $statement = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
                $statement->execute(['migrations']);
            }
            $result['migrations_table'] = (bool) $statement->fetchColumn();

            if ($result['migrations_table']) {
                $rows = $pdo->query('SELECT batch, migration FROM migrations ORDER BY id DESC LIMIT 8')->fetchAll(\PDO::FETCH_ASSOC);
                foreach (is_array($rows) ? $rows : [] as $row) {
                    $result['migration_rows'][] = [
                        'batch' => $row['batch'] ?? null,
                        'migration' => Audit::safe((string) ($row['migration'] ?? ''), 140),
                    ];
                }
            }
        } catch (\Throwable $exception) {
            $result['error'] = Audit::safe($exception->getMessage(), 300);
        }

        return $result;
    }

    /** @return array<int,string> */
    private static function logs(string $appPath): array
    {
        $file = $appPath.'/storage/logs/laravel.log';
        if (!is_file($file)) {
            return [];
        }

        try {
            $size = (int) filesize($file);
            $handle = fopen($file, 'rb');
            if ($handle === false) {
                return [];
            }
            fseek($handle, max(0, $size - 131072));
            $lines = explode("\n", (string) stream_get_contents($handle));
            fclose($handle);
        } catch (\Throwable) {
            return [];
        }

        $errors = [];
        foreach ($lines as $line) {
            if (preg_match('/\.(ERROR|CRITICAL|ALERT|EMERGENCY):/i', $line)) {
                $errors[] = Audit::safe($line, 320);
            }
        }

        return array_slice($errors, -12);
    }

    /** @return array<int,array<string,string>> */
    public static function tables(string $appPath, array $config): array
    {
        $env = self::env($appPath);
        $driver = $env['DB_CONNECTION'] ?? 'sqlite';

        try {
            if ($driver === 'sqlite') {
                $db = (string) ($env['DB_DATABASE'] ?? $appPath.'/database/database.sqlite');
                $pdo = new \PDO('sqlite:'.(str_starts_with($db, '/') ? $db : $appPath.'/'.$db));
                $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name LIMIT 200")->fetchAll(\PDO::FETCH_COLUMN);
            } else {
                $host = (string) ($env['DB_HOST'] ?? '127.0.0.1');
                $port = (string) ($env['DB_PORT'] ?? '3306');
                $name = (string) ($env['DB_DATABASE'] ?? '');
                $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
                $pdo = new \PDO(
                    $dsn,
                    (string) ($env['DB_USERNAME'] ?? ''),
                    (string) ($env['DB_PASSWORD'] ?? ''),
                    [\PDO::ATTR_TIMEOUT => 3]
                );
                $rows = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            }
        } catch (\Throwable) {
            return [];
        }

        $tables = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $name = Audit::safe((string) $row, 120);
            if ($name !== '') {
                $tables[] = ['name' => $name];
            }
        }
        return $tables;
    }
}
