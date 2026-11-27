<?php

declare(strict_types=1);

namespace AdminControl;

/** Katalog deny-by-default. Command custom harus didaftarkan eksplisit di config.php. */
final class Commands
{
    /** @return array<string,array<string,mixed>> */
    public static function catalog(array $config): array
    {
        $base = [
            'migrate:status' => ['category' => 'Migration', 'risk' => 'read', 'flags' => []],
            'migrate' => ['category' => 'Migration', 'risk' => 'destructive', 'flags' => ['--pretend' => 'bool', '--force' => 'bool']],
            'migrate:rollback' => ['category' => 'Migration', 'risk' => 'destructive', 'flags' => ['--step' => 'uint', '--force' => 'bool']],
            'migrate:refresh' => ['category' => 'Migration', 'risk' => 'destructive', 'flags' => ['--force' => 'bool']],
            'migrate:fresh' => ['category' => 'Migration', 'risk' => 'destructive', 'flags' => ['--force' => 'bool', '--seed' => 'bool']],
            'db:show' => ['category' => 'Database', 'risk' => 'read', 'flags' => []],
            'db:table' => ['category' => 'Database', 'risk' => 'read', 'flags' => []],
            'db:seed' => ['category' => 'Database', 'risk' => 'destructive', 'flags' => ['--class' => 'class', '--force' => 'bool']],
            'cache:clear' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'config:clear' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'config:cache' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'route:clear' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'route:cache' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'view:clear' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'optimize:clear' => ['category' => 'Cache', 'risk' => 'write', 'flags' => []],
            'queue:failed' => ['category' => 'Queue', 'risk' => 'read', 'flags' => []],
            'queue:restart' => ['category' => 'Queue', 'risk' => 'write', 'flags' => []],
            'down' => ['category' => 'Maintenance', 'risk' => 'write', 'flags' => ['--message' => 'text']],
            'up' => ['category' => 'Maintenance', 'risk' => 'write', 'flags' => []],
            'list' => ['category' => 'System', 'risk' => 'read', 'flags' => []],
            'about' => ['category' => 'System', 'risk' => 'read', 'flags' => []],
        ];

        foreach ($config['custom_commands'] ?? [] as $name => $meta) {
            if (!is_string($name) || !preg_match('/^[a-z0-9:_-]+$/', $name)) {
                continue;
            }
            if (isset($base[$name]) || !is_array($meta)) {
                continue;
            }
            $risk = $meta['risk'] ?? 'read';
            $base[$name] = [
                'category' => 'Custom',
                'risk' => in_array($risk, ['read', 'write', 'destructive'], true) ? $risk : 'destructive',
                'flags' => [],
            ];
        }

        return $base;
    }

    /** Parser ketat: hanya nama + flag yang terdaftar. Tidak ada shell. */
    public static function parse(string $input, array $catalog): ?array
    {
        $input = trim(preg_replace('/\s+/', ' ', $input) ?? '');
        if ($input === '') {
            return null;
        }

        $tokens = explode(' ', $input);
        $name = array_shift($tokens);
        if (!isset($catalog[$name])) {
            return null;
        }

        $allowed = $catalog[$name]['flags'] ?? [];
        $flags = [];

        foreach ($tokens as $token) {
            $matched = false;
            foreach ($allowed as $flag => $type) {
                if ($token === $flag && $type === 'bool') {
                    $flags[$flag] = true;
                    $matched = true;
                    break;
                }
                if (str_starts_with($token, $flag.'=')) {
                    $value = substr($token, strlen($flag) + 1);
                    if (self::validValue($value, $type)) {
                        $flags[$flag] = $value;
                        $matched = true;
                    }
                    break;
                }
            }
            if (!$matched) {
                return null;
            }
        }

        $risk = $catalog[$name]['risk'];
        if (($flags['--pretend'] ?? false) === true && $name === 'migrate') {
            $risk = 'read';
        }

        return ['command' => $name, 'flags' => $flags, 'risk' => $risk];
    }

    /** @param array<string,mixed> $parsed */
    public static function authorize(array $parsed, bool $stepUp, string $confirm, bool $backup): ?string
    {
        if (($parsed['risk'] ?? '') !== 'destructive') {
            return null;
        }
        if (!$stepUp) {
            return 'Autentikasi ulang passkey diperlukan untuk operasi ini.';
        }
        if ($confirm !== $parsed['command']) {
            return 'Konfirmasi eksplisit belum diberikan.';
        }

        $needsBackup = ['migrate', 'migrate:rollback', 'migrate:refresh', 'migrate:fresh', 'db:seed'];
        if (in_array($parsed['command'], $needsBackup, true) && !$backup) {
            return 'Konfirmasi backup wajib untuk operasi database.';
        }

        return null;
    }

    private static function validValue(string $value, string $type): bool
    {
        return match ($type) {
            'uint' => (bool) preg_match('/^[0-9]{1,4}$/', $value),
            'class' => (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*$/', $value),
            'text' => mb_strlen($value) <= 120 && !preg_match('/[\x00-\x1f]/', $value),
            default => false,
        };
    }
}
